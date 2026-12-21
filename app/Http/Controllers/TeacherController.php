<?php

namespace App\Http\Controllers;

use App\Http\Requests\FormCorrectionRequest;
use App\Http\Requests\FormCoursRequest;
use App\Http\Requests\FormEvaluationRequest;
use App\Http\Requests\FormFichierCorrectionRequest;
use App\Http\Requests\FormProfilProfesseurRequest;
use App\Models\Correction;
use App\Models\Cours;
use App\Models\Etudiant;
use App\Models\Evaluation;
use App\Models\Groupe;
use App\Models\Module;
use App\Models\Professeur;
use App\Models\Rendu;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class TeacherController extends Controller
{
    private const ITEMS_PER_PAGE = 6;

    // Dashboard
    public function DashboardTeacher(Professeur $professeur): View
    {
        $groupes = $professeur->groupes()->enCours()->withCount('etudiantsActuels as etudiants_count')->orderBy('NomGroupe')->get();

        $submissions = $this->submissionsOf($professeur)->with(['evaluation', 'correction'])->get();

        $totalPending = $submissions->filter(fn (Rendu $submission) => $submission->correction === null)->count();

        $statsByGroup = $groupes->mapWithKeys(function ($groupe) use ($submissions) {
            $averages = $groupe->moyennesDesMembres($groupe->pivot->IdMod)->filter(fn (?float $average) => $average !== null);

            $groupSubmissions = $submissions->filter(
                fn (Rendu $submission) => $submission->evaluation->IdGroupe === $groupe->IdGroupe
            );

            return [$groupe->IdGroupe => [
                'pending' => $groupSubmissions->filter(fn (Rendu $submission) => $submission->correction === null)->count(),
                'average' => $averages->isEmpty() ? null : $averages->avg(),
            ]];
        });

        $effectif = DB::table('etudiant_groupe')
            ->whereIn('IdGroupe', $groupes->modelKeys())
            ->whereNull('DateFin')
            ->distinct()
            ->count('MatEtud');

        $totalCourses = $professeur->cours()
            ->whereHas('groupes', fn (Builder $query) => $query->enCours())
            ->count();
        $totalEvaluations = $professeur->evaluationsAccessibles()->count();

        $moduleNames = Module::query()->whereIn('IdMod', $groupes->pluck('pivot.IdMod'))->pluck('NomMod', 'IdMod');

        return view('Espace Formateur.Dashboard.Dashboard', compact(
            'moduleNames',
            'groupes',
            'effectif',
            'totalPending',
            'statsByGroup',
            'totalCourses',
            'totalEvaluations'
        ));
    }

    // Evaluations
    public function ListExercise(Request $request, Professeur $professeur): View
    {
        // Filtre : tous les groupes du professeur. Création : ceux de la session en cours.
        $groupes = $professeur->groupes()->orderBy('NomGroupe')->get();
        $createGroups = $professeur->groupes()->enCours()->actifs()->wherePivotNull('TermineLe')->orderBy('NomGroupe')->get();
        $finishedGroupIds = $this->finishedGroupIds($groupes);
        $activeGroupId = $this->activeGroupId($request, $groupes->pluck('IdGroupe')->all());

        $groupEvaluations = $professeur->evaluationsAccessibles()
            ->when($activeGroupId, fn (Builder $query) => $query->where('IdGroupe', $activeGroupId));
        $evaluationsCount = (clone $groupEvaluations)->count();

        $type = $request->query('type');
        $search = trim((string) $request->query('q'));
        $evaluations = $groupEvaluations
            ->with(['module', 'groupe', 'professeur'])
            ->withCount('rendus')
            ->filtrer($search !== '' ? $search : null, in_array($type, ['exercice', 'devoir'], true) ? $type : null, null)
            ->latest()
            ->paginate(self::ITEMS_PER_PAGE)
            ->withQueryString();
        $pendingCount = $this->submissionsOf($professeur, $activeGroupId)->doesntHave('correction')->count();

        $evaluationChoices = DB::table('groupe_professeur')
            ->join('modules', 'modules.IdMod', '=', 'groupe_professeur.IdMod')
            ->where('groupe_professeur.MatProf', $professeur->MatProf)
            ->get(['groupe_professeur.IdGroupe', 'modules.IdMod as id', 'modules.NomMod as name'])
            ->groupBy('IdGroupe');

        return view('Espace Formateur.Evaluation.Exercice', compact(
            'groupes',
            'createGroups',
            'activeGroupId',
            'evaluations',
            'evaluationsCount',
            'pendingCount',
            'evaluationChoices',
            'finishedGroupIds'
        ));
    }

    // Travaux rendus
    public function Submissions(Request $request, Professeur $professeur): View
    {
        $groupes = $professeur->groupes()->orderBy('NomGroupe')->get();
        $activeGroupId = $this->activeGroupId($request, $groupes->pluck('IdGroupe')->all());

        $type = $request->query('type');
        $status = $request->query('statut');
        $search = trim((string) $request->query('q'));
        $baseSubmissions = $this->submissionsOf($professeur, $activeGroupId);
        $pendingCount = (clone $baseSubmissions)->doesntHave('correction')->count();
        $correctedCount = (clone $baseSubmissions)->has('correction')->count();

        $submissions = $baseSubmissions
            ->with(['etudiant.groupesActuels', 'evaluation.groupe', 'correction'])
            ->when(in_array($type, ['exercice', 'devoir'], true), fn (Builder $query) => $query->whereHas(
                'evaluation',
                fn (Builder $evaluation) => $evaluation->whereRaw('LOWER(TypeEval) = ?', [$type])
            ))
            ->when($status === 'pending', fn (Builder $query) => $query->doesntHave('correction'))
            ->when($status === 'corrected', fn (Builder $query) => $query->has('correction'))
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereHas('etudiant', fn (Builder $student) => $student->recherche($search, ['NomEtud', 'PrenomEtud']))
                ->orWhereHas('evaluation', fn (Builder $evaluation) => $evaluation->recherche($search, ['TitreEval']))))
            ->latest()
            ->paginate(self::ITEMS_PER_PAGE)
            ->withQueryString();

        $finishedGroupIds = $this->finishedGroupIds($groupes);

        return view('Espace Formateur.Evaluation.Rendus', compact('groupes', 'activeGroupId', 'submissions', 'pendingCount', 'correctedCount', 'finishedGroupIds'));
    }

    public function storeEvaluation(FormEvaluationRequest $request, Professeur $professeur): RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('FichierEval')) {
            $data['FichierEval'] = $this->storePublicUpload($request->file('FichierEval'), 'evaluations');
        }

        $evaluation = Evaluation::create($data);

        return to_route('Professeur.evaluations')
            ->with('success', "« {$evaluation->TitreEval} » a été créé.");
    }

    public function updateEvaluation(FormEvaluationRequest $request, Professeur $professeur, Evaluation $evaluation): RedirectResponse
    {
        abort_unless($professeur->evaluationsAccessibles()->whereKey($evaluation->CodeEval)->exists(), 404);
        abort_unless($evaluation->MatProf === $professeur->MatProf, 403);
        $data = $this->withCorrectionFile($request, $request->validated());
        $previousFile = $evaluation->FichierEval;
        $previousCorrection = $evaluation->FichierCorrection;

        if ($request->hasFile('FichierEval')) {
            $data['FichierEval'] = $this->storePublicUpload($request->file('FichierEval'), 'evaluations');
        }

        $evaluation->update($data);

        if ($previousCorrection !== $evaluation->FichierCorrection) {
            $this->deletePublicFile($previousCorrection);
        }

        if ($request->hasFile('FichierEval') && $previousFile && Storage::disk('public')->exists($previousFile)) {
            Storage::disk('public')->delete($previousFile);
        }

        return to_route('Professeur.evaluations')
            ->with('success', "« {$evaluation->TitreEval} » a été modifié.");
    }

    public function destroyEvaluation(Professeur $professeur, Evaluation $evaluation): RedirectResponse
    {
        abort_unless($professeur->evaluationsAccessibles()->whereKey($evaluation->CodeEval)->exists(), 404);
        abort_unless($evaluation->MatProf === $professeur->MatProf, 403);
        if ($message = $evaluation->messageDeBlocage(espaceFormateur: true)) {
            return to_route('Professeur.evaluations')->with('error', $message);
        }

        if ($evaluation->rendus()->exists()) {
            return to_route('Professeur.evaluations')
                ->with('error', 'Impossible de supprimer ce devoir : des rendus y sont associés.');
        }

        if ($evaluation->FichierEval && Storage::disk('public')->exists($evaluation->FichierEval)) {
            Storage::disk('public')->delete($evaluation->FichierEval);
        }

        $this->deletePublicFile($evaluation->FichierCorrection);

        $title = $evaluation->TitreEval;
        $evaluation->delete();

        return to_route('Professeur.evaluations')->with('success', "« {$title} » a été supprimé.");
    }

    /**
     * Le corrigé peut être publié ou remplacé par tout professeur ayant accès à l'évaluation, même s'il ne l'a pas créée.
     */
    public function storeCorrectionFile(FormFichierCorrectionRequest $request, Professeur $professeur, Evaluation $evaluation): RedirectResponse
    {
        abort_unless($professeur->evaluationsAccessibles()->whereKey($evaluation->CodeEval)->exists(), 404);

        if ($message = $evaluation->messageDeBlocage(espaceFormateur: true)) {
            return to_route('Professeur.evaluations')->with('error', $message);
        }

        $previousCorrection = $evaluation->FichierCorrection;
        $evaluation->update($this->withCorrectionFile($request, $request->validated()));
        $this->deletePublicFile($previousCorrection);

        return to_route('Professeur.evaluations')
            ->with('success', "Le corrigé de « {$evaluation->TitreEval} » a été publié.");
    }

    public function storeCorrection(FormCorrectionRequest $request, Professeur $professeur, Rendu $rendu): RedirectResponse
    {
        if ($message = $rendu->evaluation->messageDeBlocage(espaceFormateur: true)) {
            return to_route('Professeur.rendus')->with('error', $message);
        }

        try {
            Correction::updateOrCreate(
                ['CodeRendu' => $rendu->CodeRendu],
                [...$request->validated(), 'MatProf' => $professeur->MatProf, 'MatAdmin' => null]
            );
        } catch (UniqueConstraintViolationException) {
            return to_route('Professeur.rendus')->with('error', 'Ce rendu vient d’être corrigé. Rechargez la page avant de modifier la correction.');
        }

        return to_route('Professeur.rendus')->with('success', 'La correction a été enregistrée.');
    }

    // Cours et formations
    public function Courses(Request $request, Professeur $professeur): View
    {
        $groupes = $professeur->groupes()->orderBy('NomGroupe')->get();
        $activeGroupId = $this->activeGroupId($request, $groupes->pluck('IdGroupe')->all());

        $groupCourses = $professeur->cours()
            ->when($activeGroupId, fn (Builder $query) => $query->whereHas(
                'groupes',
                fn (Builder $groupQuery) => $groupQuery->where('groupes.IdGroupe', $activeGroupId)
            ));
        $courseCounts = [
            'all' => (clone $groupCourses)->count(),
            'pdf' => (clone $groupCourses)->where('TypeCours', 'pdf')->count(),
            'video' => (clone $groupCourses)->where('TypeCours', 'video')->count(),
        ];

        $type = $request->query('type');
        $search = trim((string) $request->query('q'));
        $courses = $groupCourses
            ->with(['module', 'groupes'])
            ->when(in_array($type, ['pdf', 'video'], true), fn (Builder $query) => $query->where('TypeCours', $type))
            ->when($search !== '', fn (Builder $query) => $query->recherche($search, ['TitreCours', 'DescCours']))
            ->latest()
            ->paginate(self::ITEMS_PER_PAGE)
            ->withQueryString();
        $editGroups = $professeur->groupesDeSonModule()
            ->reject(fn (Groupe $group) => $group->estTermine() || $group->pivot->TermineLe !== null)
            ->sortBy('NomGroupe')
            ->values();
        $createGroups = $editGroups->filter(fn (Groupe $group) => $group->estEnCours())->values();

        return view('Espace Formateur.Formations et Cours.cours', compact('courses', 'courseCounts', 'groupes', 'activeGroupId', 'createGroups', 'editGroups'));
    }

    public function storeCourse(FormCoursRequest $request, Professeur $professeur): RedirectResponse
    {
        $data = $request->donneesDuCours();
        $groupIds = Arr::pull($data, 'Groupes');

        if ($request->hasFile('FichierCours')) {
            $directory = $data['TypeCours'] === 'pdf' ? 'courses/pdf' : 'courses/video';
            $data['FichierCours'] = $this->storePublicUpload($request->file('FichierCours'), $directory);
        }

        $course = Cours::create($data);
        $course->envoyerAuxGroupes($groupIds);

        return to_route('Professeur.cours-et-ressources')
            ->with('success', "Le cours « {$course->TitreCours} » a été ajouté.");
    }

    public function updateCourse(FormCoursRequest $request, Professeur $professeur, Cours $course): RedirectResponse
    {
        abort_unless($course->MatProf === $professeur->MatProf, 404);
        abort_unless($professeur->peutModifierCours($course), 403);

        if ($course->estLieAUnGroupeTermine(tousLesGroupes: true)) {
            return to_route('Professeur.cours-et-ressources')->with('error', $course->messageDeBlocage(espaceFormateur: true));
        }

        $data = $request->donneesDuCours();
        $groupIds = Arr::pull($data, 'Groupes');
        $previousFile = $course->FichierCours;
        $hasNewFile = $request->hasFile('FichierCours');

        if ($hasNewFile) {
            $directory = $data['TypeCours'] === 'pdf' ? 'courses/pdf' : 'courses/video';
            $data['FichierCours'] = $this->storePublicUpload($request->file('FichierCours'), $directory);
        } elseif ($data['TypeCours'] === 'video' && $request->filled('UrlCours')) {
            $data['FichierCours'] = null;
        }

        $course->update($data);
        $course->envoyerAuxGroupes($groupIds);

        if ($previousFile && ($hasNewFile || $course->FichierCours === null) && Storage::disk('public')->exists($previousFile)) {
            Storage::disk('public')->delete($previousFile);
        }

        return to_route('Professeur.cours-et-ressources')
            ->with('success', "Le cours « {$course->TitreCours} » a été modifié.");
    }

    public function destroyCourse(Professeur $professeur, Cours $course): RedirectResponse
    {
        abort_unless($course->MatProf === $professeur->MatProf, 404);
        abort_unless($professeur->peutSupprimerCours($course), 403);

        if ($course->estLieAUnGroupeTermine()) {
            return to_route('Professeur.cours-et-ressources')->with('error', $course->messageDeBlocage(espaceFormateur: true));
        }

        if ($course->FichierCours && Storage::disk('public')->exists($course->FichierCours)) {
            Storage::disk('public')->delete($course->FichierCours);
        }

        $title = $course->TitreCours;
        $course->groupes()->detach();
        $course->delete();

        return to_route('Professeur.cours-et-ressources')->with('success', "Le cours « {$title} » a été supprimé.");
    }

    /**
     * Groupes que ce formateur a terminés (même encore actifs) ou qui sont terminés : plus aucune action possible.
     *
     * @param  Collection<int, Groupe>  $groupes
     * @return array<int, int>
     */
    private function finishedGroupIds(Collection $groupes): array
    {
        return $groupes
            ->filter(fn (Groupe $group) => $group->estTermine() || $group->pivot->TermineLe !== null)
            ->pluck('IdGroupe')
            ->all();
    }

    // Groupes
    public function Groups(Request $request, Professeur $professeur): View
    {
        // Les groupes de la session en cours, plus ceux déjà terminés (par ce formateur ou par tous) qui restent consultables.
        $groupes = $professeur->groupes()
            ->where(fn (Builder $query) => $query
                ->where('groupes.SessionInscription', now()->format('Y-m'))
                ->orWhereNotNull('groupes.TermineLe')
                ->orWhereNotNull('groupe_professeur.TermineLe'))
            ->with('formation')
            ->orderBy('NomGroupe')
            ->get();
        $activeGroup = $groupes->firstWhere('IdGroupe', (int) $request->query('groupe')) ?? $groupes->first();

        $students = collect();
        $groupAverage = null;
        $evaluations = collect();

        if ($activeGroup) {
            $evaluations = $professeur->evaluationsAccessibles()->where('IdGroupe', $activeGroup->IdGroupe)->latest()->get();
            $evaluationIds = $evaluations->pluck('CodeEval');
            $averages = $activeGroup->moyennesDesMembres($activeGroup->pivot->IdMod);

            $students = $activeGroup->etudiantsActuels()->orderBy('NomEtud')->get()->map(function ($student) use ($evaluationIds, $averages) {
                $submissions = Rendu::query()
                    ->where('MatEtud', $student->MatEtud)
                    ->whereIn('CodeEval', $evaluationIds)
                    ->with('correction')
                    ->get();

                $student->devoirs_rendus = $submissions->count();
                $student->moyenne = $averages->get($student->MatEtud);

                return $student;
            });

            $groupAverage = $students->pluck('moyenne')->filter(fn ($note) => $note !== null)->avg();
        }

        return view('Espace Formateur.Groupes.groupes', [
            'progression' => $activeGroup?->progressionFormateurs(),
            'groupes' => $groupes,
            'activeGroup' => $activeGroup,
            'students' => $students,
            'groupAverage' => $groupAverage,
            'moduleName' => $activeGroup ? Module::query()->whereKey($activeGroup->pivot->IdMod)->value('NomMod') : null,
            'evaluations' => $evaluations,
        ]);
    }

    // Visioconférence
    /**
     * Le formateur déclare avoir terminé le groupe ; le groupe se clôt quand tous les formateurs l'ont fait.
     */
    public function finishGroup(Professeur $professeur, Groupe $group): RedirectResponse
    {
        $assignment = $this->assignmentOf($professeur, $group);
        $redirect = to_route('Professeur.groupes', ['groupe' => $group->IdGroupe]);

        if ($group->estTermine()) {
            return $redirect->with('error', Groupe::MESSAGE_TERMINE);
        }

        $pendingCount = Rendu::query()
            ->whereIn('CodeEval', Evaluation::query()->where('IdGroupe', $group->IdGroupe)->where('IdMod', $assignment->IdMod)->select('CodeEval'))
            ->doesntHave('correction')
            ->count();

        if ($pendingCount > 0) {
            return $redirect->with('error', "Il reste {$pendingCount} rendu(s) à corriger avant de terminer.");
        }

        if (! $group->terminerPar($professeur)) {
            return $redirect->with('error', Groupe::MESSAGE_TERMINE);
        }

        if ($group->cloturerSiTousOntTermine()) {
            return $redirect->with('success', "Le groupe {$group->NomGroupe} est maintenant terminé.");
        }

        return $redirect->with('success', 'Votre clôture est enregistrée : le groupe se terminera quand tous les formateurs auront terminé.');
    }

    /**
     * Annule le clic « Terminer » du formateur, tant que le groupe n'est pas terminé.
     */
    public function cancelFinishGroup(Professeur $professeur, Groupe $group): RedirectResponse
    {
        $this->assignmentOf($professeur, $group);
        $redirect = to_route('Professeur.groupes', ['groupe' => $group->IdGroupe]);

        if ($group->annulerClotureDe($professeur)) {
            return $redirect->with('success', "Votre clôture est annulée : votre module est de nouveau ouvert pour le groupe {$group->NomGroupe}.");
        }

        return $redirect->with('error', $group->fresh()->estTermine() ? Groupe::MESSAGE_TERMINE : 'Vous n\'avez pas terminé ce groupe.');
    }

    /**
     * Bilan des groupes que ce formateur a lui-même terminés : moyenne et résultat de son module, calculés en direct.
     */
    public function Bilan(Request $request, Professeur $professeur): View|RedirectResponse
    {
        $groupes = $professeur->groupes()->wherePivotNotNull('TermineLe')->with('formation')->orderBy('NomGroupe')->get();
        $group = $request->filled('groupe')
            ? $groupes->firstWhere('IdGroupe', $request->integer('groupe'))
            : $groupes->first();

        if ($group === null) {
            $isOwnGroup = $request->filled('groupe')
                ? $professeur->groupes()->whereKey($request->integer('groupe'))->exists()
                : $professeur->groupes()->exists();

            abort_unless($isOwnGroup, 404);

            return to_route('Professeur.groupes')->with('error', 'Le bilan n\'est disponible que pour les groupes que vous avez terminés.');
        }

        $moduleId = (int) $group->pivot->IdMod;
        $moduleAverages = $group->moyennesDesMembres($moduleId);
        $status = in_array($request->query('statut'), ['reussi', 'echoue'], true) ? $request->query('statut') : null;

        $rows = $group->etudiantsActuels()->get()->map(fn (Etudiant $student): array => [
            'student' => $student,
            'average' => $moduleAverages->get($student->MatEtud),
            'result' => Groupe::resultatPour($moduleAverages->get($student->MatEtud)),
            'finalAverage' => $student->pivot->Moyenne,
            'finalResult' => $student->pivot->Resultat,
        ]);

        $evaluated = $rows->whereNotNull('result');
        $summary = [
            'students' => $rows->count(),
            'passed' => $evaluated->where('result', 'reussi')->count(),
            'failed' => $evaluated->where('result', 'echoue')->count(),
            'rate' => $evaluated->isEmpty() ? null : round($evaluated->where('result', 'reussi')->count() / $evaluated->count() * 100),
            'average' => $evaluated->isEmpty() ? null : round($evaluated->avg('average'), 2),
            'hasEvaluations' => $evaluated->isNotEmpty(),
        ];

        $rows = $rows
            ->when($status !== null, fn ($rows) => $rows->where('result', $status))
            ->sortByDesc(fn (array $row): float => $row['average'] ?? -1)
            ->values();

        return view('Espace Formateur.Evaluation.Bilan', [
            'groupes' => $groupes,
            'group' => $group,
            'activeGroupId' => $group->IdGroupe,
            'module' => Module::find($moduleId),
            'progression' => $group->progressionFormateurs(),
            'rows' => $rows,
            'summary' => $summary,
            'status' => $status,
        ]);
    }

    /**
     * Ligne d'affectation du formateur dans ce groupe, sinon 404.
     */
    private function assignmentOf(Professeur $professeur, Groupe $group): object
    {
        $assignment = DB::table('groupe_professeur')->where('IdGroupe', $group->IdGroupe)->where('MatProf', $professeur->MatProf)->first();
        abort_if($assignment === null, 404);

        return $assignment;
    }

    public function Videoconference(Professeur $professeur)
    {
        return view('Espace Formateur.Visioconférence.visio');
    }

    public function InsertVideoconference(Professeur $professeur)
    {
        return view('Espace Formateur.Visioconférence.form_ajout_visio');
    }

    // Profil
    public function Profil(Professeur $professeur): View
    {
        return view('Espace Formateur.profil.mon_profil', [
            'groupes' => $professeur->groupes()->orderBy('NomGroupe')->get(),
        ]);
    }

    public function updateProfil(FormProfilProfesseurRequest $request, Professeur $professeur): RedirectResponse
    {
        $data = $request->validated();

        if (empty($data['MdpProf'])) {
            unset($data['MdpProf']);
        } else {
            $data['MdpProf'] = Hash::make($data['MdpProf']);
        }

        $passwordChanged = isset($data['MdpProf']);
        $professeur->update($data);

        if ($passwordChanged) {
            $request->session()->regenerate();
            auth('prof')->login($professeur);
        }

        return to_route('Professeur.profil')->with('success', 'Votre profil a été mis à jour.');
    }

    /**
     * Rendus des évaluations auxquelles le professeur a accès.
     *
     * @return Builder<Rendu>
     */
    private function submissionsOf(Professeur $professeur, ?int $groupId = null): Builder
    {
        return Rendu::query()->whereIn('CodeEval', $professeur->evaluationsAccessibles()
            ->when($groupId, fn (Builder $query) => $query->where('IdGroupe', $groupId))
            ->select('CodeEval'));
    }

    /**
     * Groupe sélectionné dans la bannière, limité aux groupes du professeur.
     *
     * @param  array<int, int>  $allowedGroupIds
     */
    private function activeGroupId(Request $request, array $allowedGroupIds): ?int
    {
        $groupId = (int) $request->query('groupe');

        return in_array($groupId, $allowedGroupIds, true) ? $groupId : null;
    }
}
