<?php

namespace App\Http\Controllers;

use App\Http\Requests\FormProfilEtudiantRequest;
use App\Http\Requests\FormRenduRequest;
use App\Models\Cours;
use App\Models\Etudiant;
use App\Models\Evaluation;
use App\Models\Groupe;
use App\Models\Module;
use App\Models\Rendu;
use App\Services\BulletinEtudiant;
use App\Services\MoyenneEtudiant;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StudentController extends Controller
{
    private const EVALUATIONS_PER_PAGE = 10;

    // Dashboard
    public function Dashboard(Etudiant $etudiant, MoyenneEtudiant $moyennes): View
    {
        $evaluations = $this->evaluationsOf($etudiant)->with(['module', 'groupe'])->latest()->get();
        $submissions = $this->submissionsOf($etudiant)->with(['evaluation', 'correction'])->get();
        $submittedIds = $submissions->pluck('CodeEval');

        $clotures = $moyennes->clotures($evaluations);
        $pendingEvaluations = $evaluations->reject(fn (Evaluation $evaluation) => $submittedIds->contains($evaluation->CodeEval)
            || $evaluation->groupe?->estTermine()
            || $clotures->has("{$evaluation->IdGroupe}:{$evaluation->IdMod}"));
        $courses = $this->coursesOf($etudiant)->with(['module', 'professeur'])->latest()->get();

        return view('Espace Apprenant.Dashboard.index', [
            'recentCourses' => $courses->take(2),
            'totalCourses' => $courses->count(),
            'pendingEvaluations' => $pendingEvaluations->take(2),
            'totalPending' => $pendingEvaluations->count(),
            'totalSubmitted' => $submissions->whereIn('CodeEval', $evaluations->pluck('CodeEval'))->count(),
            'groupCard' => $this->groupCardsOf($etudiant, $moyennes)->first(),
        ]);
    }

    // Cours
    public function Courses(Etudiant $etudiant): View
    {
        $courses = $this->coursesOf($etudiant)->with(['module', 'professeur'])->latest()->get();
        $modules = $courses->pluck('module')->filter()->unique('IdMod')->sortBy('NomMod')->values();

        return view('Espace Apprenant.Cours.index', compact('courses', 'modules'));
    }

    // Devoirs et exercices
    public function Homeworks(Request $request, Etudiant $etudiant): View
    {
        $currentGroupIds = $this->currentGroupIds($etudiant);
        // Évaluations des groupes actuels, plus celles déjà rendues dans un ancien groupe.
        $visibleEvaluations = fn (): Builder => Evaluation::query()
            ->where(fn (Builder $query) => $query
                ->whereIn('IdGroupe', $currentGroupIds)
                ->orWhereIn('CodeEval', $this->submissionsOf($etudiant)->select('CodeEval')));

        $filters = $this->evaluationFilters($request);
        $evaluations = $visibleEvaluations()
            ->filtrer($filters['q'], $filters['type'], $filters['matiere'])
            ->selonStatutApprenant($filters['statut'], $etudiant->id)
            ->with(['module', 'professeur', 'groupe'])
            ->latest()
            ->paginate(self::EVALUATIONS_PER_PAGE)
            ->withQueryString();

        $submissions = $this->submissionsOf($etudiant)
            ->whereIn('CodeEval', $evaluations->pluck('CodeEval'))
            ->with('correction.professeur')
            ->get()
            ->keyBy('CodeEval');
        $modules = $this->modulesOf($visibleEvaluations());

        // Seuls les groupes actifs permettent de rendre un travail : les autres évaluations sont en lecture seule.
        return view('Espace Apprenant.Evaluation.Exercices', [
            'evaluations' => $evaluations,
            'submissions' => $submissions,
            'modules' => $modules,
            'currentGroupIds' => $this->activeGroupIds($etudiant),
            'clotures' => app(MoyenneEtudiant::class)->clotures($evaluations->getCollection()),
        ]);
    }

    public function storeSubmission(FormRenduRequest $request, Etudiant $etudiant, Evaluation $evaluation): RedirectResponse
    {
        abort_unless($this->evaluationsOf($etudiant)->whereKey($evaluation->getKey())->exists(), 404);

        if ($message = $evaluation->messageDeBlocage()) {
            return $this->refuseFinishedGroup($etudiant, $message);
        }

        if ($evaluation->estEchue()) {
            return $this->refuseLateSubmission($etudiant);
        }

        if ($this->submissionsOf($etudiant)->where('CodeEval', $evaluation->CodeEval)->exists()) {
            return $this->refuseSecondSubmission($etudiant);
        }

        $path = $this->storePublicUpload($request->file('FichierRendu'), 'rendus');

        try {
            Rendu::create([
                'FichierRendu' => $path,
                'MatEtud' => $etudiant->id,
                'CodeEval' => $evaluation->CodeEval,
            ]);
        } catch (UniqueConstraintViolationException) {
            // Un envoi simultané a été enregistré entre la vérification et l'insertion.
            Storage::disk('public')->delete($path);

            return $this->refuseSecondSubmission($etudiant);
        }

        return to_route('Etudiant.evaluations-et-corrections')
            ->with('success', "Votre travail « {$evaluation->TitreEval} » a été envoyé.");
    }

    public function updateSubmission(FormRenduRequest $request, Etudiant $etudiant, Rendu $rendu): RedirectResponse
    {
        abort_unless($this->submissionsOf($etudiant)->whereKey($rendu->getKey())->exists(), 404);

        if ($message = $rendu->evaluation->messageDeBlocage()) {
            return $this->refuseFinishedGroup($etudiant, $message);
        }

        if (! $this->belongsToCurrentGroup($etudiant, $rendu)) {
            return to_route('Etudiant.evaluations-et-corrections')
                ->with('error', 'Ce travail appartient à un ancien groupe : il ne peut plus être modifié.');
        }

        if ($rendu->evaluation->estEchue()) {
            return $this->refuseLateSubmission($etudiant);
        }

        if ($rendu->correction()->exists()) {
            return to_route('Etudiant.evaluations-et-corrections')
                ->with('error', 'Ce travail est déjà corrigé : il ne peut plus être modifié.');
        }

        $previousFile = $rendu->FichierRendu;
        $rendu->update(['FichierRendu' => $this->storePublicUpload($request->file('FichierRendu'), 'rendus')]);

        if (Storage::disk('public')->exists($previousFile)) {
            Storage::disk('public')->delete($previousFile);
        }

        return to_route('Etudiant.evaluations-et-corrections')->with('success', 'Votre rendu a été remplacé.');
    }

    public function destroySubmission(Etudiant $etudiant, Rendu $rendu): RedirectResponse
    {
        abort_unless($this->submissionsOf($etudiant)->whereKey($rendu->getKey())->exists(), 404);

        if ($message = $rendu->evaluation->messageDeBlocage()) {
            return $this->refuseFinishedGroup($etudiant, $message);
        }

        if (! $this->belongsToCurrentGroup($etudiant, $rendu)) {
            return to_route('Etudiant.evaluations-et-corrections')
                ->with('error', 'Ce travail appartient à un ancien groupe : il ne peut plus être supprimé.');
        }

        if ($rendu->evaluation->estEchue()) {
            return $this->refuseLateSubmission($etudiant);
        }

        if ($rendu->correction()->exists()) {
            return to_route('Etudiant.evaluations-et-corrections')
                ->with('error', 'Ce travail est déjà corrigé : il ne peut plus être supprimé.');
        }

        if (Storage::disk('public')->exists($rendu->FichierRendu)) {
            Storage::disk('public')->delete($rendu->FichierRendu);
        }

        $rendu->delete();

        return to_route('Etudiant.evaluations-et-corrections')->with('success', 'Votre rendu a été supprimé.');
    }

    // Corrigés publiés
    public function Solutions(Request $request, Etudiant $etudiant): View
    {
        $filters = $this->evaluationFilters($request, ['note', 'pas-note']);
        $corriges = $this->evaluationsOf($etudiant)
            ->whereNotNull('FichierCorrection')
            ->filtrer($filters['q'], $filters['type'], $filters['matiere'])
            ->selonStatutApprenant($filters['statut'], $etudiant->id)
            ->with('module')
            ->latest()
            ->paginate(self::EVALUATIONS_PER_PAGE)
            ->withQueryString();

        $gradedEvaluationIds = $this->submissionsOf($etudiant)
            ->has('correction')
            ->whereIn('CodeEval', $corriges->pluck('CodeEval'))
            ->pluck('CodeEval');
        $modules = $this->modulesOf($this->evaluationsOf($etudiant)->whereNotNull('FichierCorrection'));

        return view('Espace Apprenant.Evaluation.Corriges', compact('corriges', 'gradedEvaluationIds', 'modules'));
    }

    // Visioconférence
    public function Videoconference(Etudiant $etudiant)
    {
        return view('Espace Apprenant.Visioconférence.visio');
    }

    // Résultats
    public function Results(Etudiant $etudiant, MoyenneEtudiant $moyennes): View
    {
        $allCorrected = $this->submissionsOf($etudiant)
            ->has('correction')
            ->with(['evaluation.module', 'correction'])
            ->latest()
            ->get();
        // Les indicateurs ne portent que sur les groupes actuels.
        $currentEvaluations = $this->evaluationsOf($etudiant)->with(['module', 'groupe'])->get();
        $corrected = $allCorrected->whereIn('CodeEval', $currentEvaluations->pluck('CodeEval'))->values();

        $formerGroups = $etudiant->groupes()->wherePivotNotNull('DateFin')->with('formation')->orderByPivot('DateFin', 'desc')->get();
        $formerAverages = $moyennes->parGroupe($etudiant, $formerGroups);
        $formerResults = $formerGroups->map(fn (Groupe $group): array => [
            'group' => $group,
            'submissions' => $allCorrected->where('evaluation.IdGroupe', $group->IdGroupe)->values(),
            'average' => $formerAverages->get($group->IdGroupe),
        ]);

        $notes = $moyennes->notesDe($etudiant, $currentEvaluations);
        $clotures = $moyennes->clotures($currentEvaluations);
        $best = $corrected->sortByDesc(fn (Rendu $rendu) => (float) $rendu->correction->Note)->first();

        $averageByModule = $currentEvaluations
            ->groupBy(fn (Evaluation $evaluation) => $evaluation->module?->NomMod ?? 'Autre')
            ->map(fn (Collection|\Illuminate\Support\Collection $evaluations) => $moyennes->calculer($evaluations, $notes, clotures: $clotures))
            ->filter(fn (?float $moduleAverage) => $moduleAverage !== null)
            ->sortDesc();

        [$rank, $classSize] = $this->rankOf($etudiant, $currentEvaluations, $moyennes);

        $trend = $corrected->sortBy('created_at')->values();
        $firstScore = $trend->isNotEmpty() ? (float) $trend->first()->correction->Note : null;
        $correctedAverage = $corrected->isNotEmpty() ? round($corrected->avg(fn (Rendu $rendu) => (float) $rendu->correction->Note), 2) : null;

        return view('Espace Apprenant.Résultats.index', [
            'corrected' => $corrected,
            'hasCurrentGroup' => $etudiant->groupesActuels()->exists(),
            'groupCards' => $this->groupCardsOf($etudiant, $moyennes),
            'formerResults' => $formerResults,
            'best' => $best,
            'averageByModule' => $averageByModule,
            'rank' => $rank,
            'classSize' => $classSize,
            'firstScore' => $firstScore,
            'correctedAverage' => $correctedAverage,
            'totalEvaluations' => $currentEvaluations->count(),
            'totalExercises' => $corrected->filter(fn (Rendu $rendu) => mb_strtolower($rendu->evaluation->TypeEval) === 'exercice')->count(),
            'totalHomeworks' => $corrected->filter(fn (Rendu $rendu) => mb_strtolower($rendu->evaluation->TypeEval) !== 'exercice')->count(),
        ]);
    }

    public function Bulletin(Etudiant $etudiant, Groupe $group, BulletinEtudiant $bulletins): View
    {
        return view('Espace Apprenant.Résultats.bulletin', $bulletins->pour($etudiant, $group) ?? abort(404));
    }

    public function BulletinPdf(Etudiant $etudiant, Groupe $group, BulletinEtudiant $bulletins): Response
    {
        $bulletin = $bulletins->pour($etudiant, $group) ?? abort(404);
        $fichier = 'bulletin-'.Str::slug($etudiant->nom).'-'.Str::slug($etudiant->prenom).'-'.Str::slug($group->NomGroupe).'.pdf';

        return Pdf::loadView('pdf.bulletin', $bulletin)->setPaper('a4')->setOption('defaultFont', 'DejaVu Sans')->download($fichier);
    }

    // Annonces et événements
    public function Announcements(Etudiant $etudiant)
    {
        return view('Espace Apprenant.Annonces & evenements.index');
    }

    // Profil
    public function Profile(Etudiant $etudiant): View
    {
        return view('Espace Apprenant.Apprenant.Profil_apprenant');
    }

    public function UpdateProfile(FormProfilEtudiantRequest $request, Etudiant $etudiant): RedirectResponse
    {
        $data = $request->validated();

        if (empty($data['password'])) {
            unset($data['password']);
        } else {
            $data['password'] = Hash::make($data['password']);
        }

        $passwordChanged = isset($data['password']);
        $etudiant->update($data);

        if ($passwordChanged) {
            $request->session()->regenerate();
            auth('etudiant')->login($etudiant);
        }

        return to_route('Etudiant.profil')->with('success', 'Votre profil a été mis à jour.');
    }

    private function refuseLateSubmission(Etudiant $etudiant): RedirectResponse
    {
        return to_route('Etudiant.evaluations-et-corrections')
            ->with('error', 'Le délai de rendu est dépassé pour cette évaluation.');
    }

    private function refuseFinishedGroup(Etudiant $etudiant, string $message): RedirectResponse
    {
        return to_route('Etudiant.evaluations-et-corrections')->with('error', $message);
    }

    private function refuseSecondSubmission(Etudiant $etudiant): RedirectResponse
    {
        return to_route('Etudiant.evaluations-et-corrections')
            ->with('error', 'Vous avez déjà rendu ce travail. Modifiez ou supprimez votre rendu existant.');
    }

    /**
     * @return \Illuminate\Support\Collection<int, int>
     */
    /**
     * Une carte par groupe actuel (le plus récent d'abord) : moyenne en direct tant que le groupe est actif, résultat enregistré une fois terminé.
     *
     * @return \Illuminate\Support\Collection<int, array{group: Groupe, finished: bool, average: ?float, finalAverage: mixed, result: ?string}>
     */
    private function groupCardsOf(Etudiant $etudiant, MoyenneEtudiant $moyennes): \Illuminate\Support\Collection
    {
        $groups = $etudiant->groupesActuels()->orderByPivot('DateDebut', 'desc')->get();
        $liveAverages = $moyennes->parGroupe($etudiant, $groups);

        return $groups->map(fn (Groupe $group): array => [
            'group' => $group,
            'finished' => $group->estTermine(),
            'average' => $liveAverages->get($group->IdGroupe),
            'finalAverage' => $group->pivot->Moyenne,
            'result' => $group->pivot->Resultat,
        ]);
    }

    private function currentGroupIds(Etudiant $etudiant): \Illuminate\Support\Collection
    {
        return $etudiant->groupesActuels()->pluck('groupes.IdGroupe');
    }

    /**
     * Groupes actuels non terminés : cours accessibles et dépôt de rendus.
     *
     * @return \Illuminate\Support\Collection<int, int>
     */
    private function activeGroupIds(Etudiant $etudiant): \Illuminate\Support\Collection
    {
        return $etudiant->groupesActifs()->pluck('groupes.IdGroupe');
    }

    /**
     * Filtres GET des pages d'évaluations, ramenés à des valeurs sûres.
     *
     * @param  array<int, string>  $statuses
     * @return array{q: ?string, type: ?string, matiere: ?int, statut: ?string}
     */
    private function evaluationFilters(Request $request, array $statuses = ['corrige', 'pas-corrige', 'note', 'pas-note']): array
    {
        $search = trim((string) $request->query('q'));
        $type = $request->query('type');
        $module = (int) $request->query('matiere');
        $status = $request->query('statut');

        return [
            'q' => $search !== '' ? $search : null,
            'type' => in_array($type, ['exercice', 'devoir'], true) ? $type : null,
            'matiere' => $module > 0 ? $module : null,
            'statut' => in_array($status, $statuses, true) ? $status : null,
        ];
    }

    /**
     * Matières présentes dans une sélection d'évaluations, pour le filtre.
     */
    private function modulesOf(Builder $evaluations): Collection
    {
        return Module::query()->whereIn('IdMod', $evaluations->select('IdMod'))->orderBy('NomMod')->get();
    }

    /**
     * Devoirs et exercices destinés aux groupes actuels de l'étudiant.
     *
     * @return Builder<Evaluation>
     */
    private function evaluationsOf(Etudiant $etudiant): Builder
    {
        return Evaluation::query()->whereIn('IdGroupe', $this->currentGroupIds($etudiant));
    }

    /**
     * Cours envoyés à au moins un des groupes actifs de l'étudiant : un groupe terminé n'a plus accès aux cours.
     *
     * @return Builder<Cours>
     */
    private function coursesOf(Etudiant $etudiant): Builder
    {
        return Cours::query()->whereHas('groupes', fn (Builder $query) => $query->whereIn('groupes.IdGroupe', $this->activeGroupIds($etudiant)));
    }

    /**
     * Tous les rendus de l'étudiant, y compris ceux d'anciens groupes.
     *
     * @return Builder<Rendu>
     */
    private function submissionsOf(Etudiant $etudiant): Builder
    {
        return Rendu::query()->where('MatEtud', $etudiant->id);
    }

    private function belongsToCurrentGroup(Etudiant $etudiant, Rendu $rendu): bool
    {
        return $this->evaluationsOf($etudiant)->whereKey($rendu->CodeEval)->exists();
    }

    /**
     * Rang de l'étudiant parmi les membres actuels de ses groupes, sur les évaluations de ces groupes.
     *
     * @return array{?int, int}
     */
    private function rankOf(Etudiant $etudiant, \Illuminate\Support\Collection $evaluations, MoyenneEtudiant $moyennes): array
    {
        $classmateIds = Etudiant::query()
            ->whereHas('groupesActuels', fn (Builder $query) => $query->whereIn('groupes.IdGroupe', $this->currentGroupIds($etudiant)))
            ->pluck('id');

        $notes = $moyennes->notesDesEtudiants($classmateIds, $evaluations->pluck('CodeEval'));
        $clotures = $moyennes->clotures($evaluations);
        $averages = $classmateIds->mapWithKeys(fn (int $id): array => [$id => $moyennes->calculer($evaluations, $notes->get($id, collect()), clotures: $clotures)]);
        $average = $averages->get($etudiant->id);

        if ($average === null) {
            return [null, $classmateIds->count()];
        }

        return [1 + $averages->filter(fn ($other) => $other > $average)->count(), $classmateIds->count()];
    }
}
