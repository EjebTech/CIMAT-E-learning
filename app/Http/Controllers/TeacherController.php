<?php

namespace App\Http\Controllers;

use App\Http\Requests\FormCorrectionRequest;
use App\Http\Requests\FormCoursRequest;
use App\Http\Requests\FormEvaluationRequest;
use App\Http\Requests\FormProfilProfesseurRequest;
use App\Models\Correction;
use App\Models\Cours;
use App\Models\Evaluation;
use App\Models\Module;
use App\Models\Professeur;
use App\Models\Rendu;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class TeacherController extends Controller
{
    // Dashboard
    public function DashboardTeacher(Professeur $professeur): View
    {
        $groupes = $professeur->groupes()->withCount('etudiantsActuels as etudiants_count')->orderBy('NomGroupe')->get();

        $submissions = $this->submissionsOf($professeur)
            ->with(['etudiant.groupesActuels', 'evaluation', 'correction'])
            ->latest()
            ->get();

        $totalPending = $submissions->filter(fn (Rendu $submission) => $submission->correction === null
            && $professeur->peutModifierEvaluation($submission->evaluation))->count();
        $recentSubmissions = $submissions->take(4);

        $statsByGroup = $groupes->mapWithKeys(function ($groupe) use ($submissions) {
            $groupSubmissions = $submissions->filter(
                fn (Rendu $submission) => $submission->evaluation->IdGroupe === $groupe->IdGroupe
            );

            return [$groupe->IdGroupe => [
                'pending' => $groupSubmissions->filter(fn (Rendu $submission) => $submission->correction === null)->count(),
                'average' => $groupSubmissions->pluck('correction.Note')->filter(fn ($note) => $note !== null)->avg(),
            ]];
        });

        $effectif = DB::table('etudiant_groupe')
            ->whereIn('IdGroupe', $groupes->pluck('IdGroupe'))
            ->whereNull('DateFin')
            ->distinct()
            ->count('MatEtud');

        $recentCourses = $professeur->cours()->latest()->limit(2)->get();
        $totalCourses = $professeur->cours()->count();
        $totalEvaluations = $professeur->evaluations()->count();

        return view('Espace Formateur.Dashboard.Dashboard', compact(
            'groupes',
            'effectif',
            'totalPending',
            'recentSubmissions',
            'statsByGroup',
            'recentCourses',
            'totalCourses',
            'totalEvaluations'
        ));
    }

    // Evaluations
    public function ListExercise(Request $request, Professeur $professeur): View
    {
        $groupes = $professeur->groupes()->orderBy('NomGroupe')->get();
        $activeGroupId = $this->activeGroupId($request, $groupes->pluck('IdGroupe')->all());

        $evaluations = $professeur->evaluations()
            ->with(['module', 'groupe'])
            ->withCount('rendus')
            ->when($activeGroupId, fn (Builder $query) => $query->where('IdGroupe', $activeGroupId))
            ->latest()
            ->get();

        $submissions = $this->submissionsOf($professeur)
            ->with(['etudiant.groupesActuels', 'evaluation', 'correction'])
            ->when($activeGroupId, fn (Builder $query) => $query->whereHas(
                'evaluation',
                fn (Builder $evaluationQuery) => $evaluationQuery->where('IdGroupe', $activeGroupId)
            ))
            ->latest()
            ->get();

        $evaluationChoices = DB::table('groupe_professeur')
            ->join('modules', 'modules.IdMod', '=', 'groupe_professeur.IdMod')
            ->where('groupe_professeur.MatProf', $professeur->MatProf)
            ->get(['groupe_professeur.IdGroupe', 'modules.IdMod as id', 'modules.NomMod as name'])
            ->groupBy('IdGroupe');

        return view('Espace Formateur.Evaluation.Exercice', compact(
            'groupes',
            'activeGroupId',
            'evaluations',
            'submissions',
            'evaluationChoices'
        ));
    }

    public function storeEvaluation(FormEvaluationRequest $request, Professeur $professeur): RedirectResponse
    {
        $data = $this->withCorrectionFile($request, $request->validated());

        if ($request->hasFile('FichierEval')) {
            $data['FichierEval'] = $this->storePublicUpload($request->file('FichierEval'), 'evaluations');
        }

        $evaluation = Evaluation::create($data);

        return to_route('Professeur.evaluations', $professeur)
            ->with('success', "« {$evaluation->TitreEval} » a été créé.");
    }

    public function updateEvaluation(FormEvaluationRequest $request, Professeur $professeur, Evaluation $evaluation): RedirectResponse
    {
        abort_unless($evaluation->MatProf === $professeur->MatProf, 404);
        abort_unless($professeur->peutModifierEvaluation($evaluation), 403);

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

        return to_route('Professeur.evaluations', $professeur)
            ->with('success', "« {$evaluation->TitreEval} » a été modifié.");
    }

    public function destroyEvaluation(Professeur $professeur, Evaluation $evaluation): RedirectResponse
    {
        abort_unless($evaluation->MatProf === $professeur->MatProf, 404);
        abort_unless($professeur->peutModifierEvaluation($evaluation), 403);

        if ($evaluation->rendus()->exists()) {
            return to_route('Professeur.evaluations', $professeur)
                ->with('error', 'Impossible de supprimer ce devoir : des rendus y sont associés.');
        }

        if ($evaluation->FichierEval && Storage::disk('public')->exists($evaluation->FichierEval)) {
            Storage::disk('public')->delete($evaluation->FichierEval);
        }

        $this->deletePublicFile($evaluation->FichierCorrection);

        $title = $evaluation->TitreEval;
        $evaluation->delete();

        return to_route('Professeur.evaluations', $professeur)->with('success', "« {$title} » a été supprimé.");
    }

    public function storeCorrection(FormCorrectionRequest $request, Professeur $professeur, Rendu $rendu): RedirectResponse
    {
        abort_unless($rendu->evaluation?->MatProf === $professeur->MatProf, 404);
        abort_unless($professeur->peutModifierEvaluation($rendu->evaluation), 403);

        Correction::updateOrCreate(
            ['CodeRendu' => $rendu->CodeRendu],
            [...$request->validated(), 'MatProf' => $professeur->MatProf, 'MatAdmin' => null]
        );

        return to_route('Professeur.evaluations', $professeur)->with('success', 'La correction a été enregistrée.');
    }

    // Cours et formations
    public function Courses(Professeur $professeur): View
    {
        $courses = $professeur->cours()->with(['module', 'groupes'])->latest()->get();
        $modules = Module::query()->orderBy('NomMod')->get();
        $groupes = $professeur->groupes()->orderBy('NomGroupe')->get();

        return view('Espace Formateur.Formations et Cours.cours', compact('courses', 'modules', 'groupes'));
    }

    public function storeCourse(FormCoursRequest $request, Professeur $professeur): RedirectResponse
    {
        $data = $request->validated();
        $groupIds = Arr::pull($data, 'Groupes');

        if ($request->hasFile('FichierCours')) {
            $directory = $data['TypeCours'] === 'pdf' ? 'courses/pdf' : 'courses/video';
            $data['FichierCours'] = $this->storePublicUpload($request->file('FichierCours'), $directory);
        }

        $course = Cours::create($data);
        $course->envoyerAuxGroupes($groupIds);

        return to_route('Professeur.cours-et-ressources', $professeur)
            ->with('success', "Le cours « {$course->TitreCours} » a été ajouté.");
    }

    public function updateCourse(FormCoursRequest $request, Professeur $professeur, Cours $course): RedirectResponse
    {
        abort_unless($course->MatProf === $professeur->MatProf, 404);
        abort_unless($professeur->peutModifierCours($course), 403);

        $data = $request->validated();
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

        return to_route('Professeur.cours-et-ressources', $professeur)
            ->with('success', "Le cours « {$course->TitreCours} » a été modifié.");
    }

    public function destroyCourse(Professeur $professeur, Cours $course): RedirectResponse
    {
        abort_unless($course->MatProf === $professeur->MatProf, 404);
        abort_unless($professeur->peutSupprimerCours($course), 403);

        if ($course->FichierCours && Storage::disk('public')->exists($course->FichierCours)) {
            Storage::disk('public')->delete($course->FichierCours);
        }

        $title = $course->TitreCours;
        $course->groupes()->detach();
        $course->delete();

        return to_route('Professeur.cours-et-ressources', $professeur)->with('success', "Le cours « {$title} » a été supprimé.");
    }

    // Groupes
    public function Groups(Request $request, Professeur $professeur): View
    {
        $groupes = $professeur->groupes()->with('formation')->orderBy('NomGroupe')->get();
        $activeGroup = $groupes->firstWhere('IdGroupe', (int) $request->query('groupe')) ?? $groupes->first();

        $students = collect();
        $groupAverage = null;
        $evaluations = collect();

        if ($activeGroup) {
            $evaluations = $professeur->evaluations()->where('IdGroupe', $activeGroup->IdGroupe)->latest()->get();
            $evaluationIds = $evaluations->pluck('CodeEval');

            $students = $activeGroup->etudiantsActuels()->orderBy('NomEtud')->get()->map(function ($student) use ($evaluationIds) {
                $submissions = Rendu::query()
                    ->where('MatEtud', $student->MatEtud)
                    ->whereIn('CodeEval', $evaluationIds)
                    ->with('correction')
                    ->get();

                $student->devoirs_rendus = $submissions->count();
                $student->moyenne = $submissions->pluck('correction.Note')->filter(fn ($note) => $note !== null)->avg();

                return $student;
            });

            $groupAverage = $students->pluck('moyenne')->filter(fn ($note) => $note !== null)->avg();
        }

        return view('Espace Formateur.Groupes.groupes', [
            'groupes' => $groupes,
            'activeGroup' => $activeGroup,
            'students' => $students,
            'groupAverage' => $groupAverage,
            'evaluations' => $evaluations,
        ]);
    }

    // Visioconférence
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

        $professeur->update($data);

        return to_route('Professeur.profil', $professeur)->with('success', 'Votre profil a été mis à jour.');
    }

    /**
     * Rendus des devoirs créés par le professeur.
     *
     * @return Builder<Rendu>
     */
    private function submissionsOf(Professeur $professeur): Builder
    {
        return Rendu::query()->whereHas('evaluation', fn (Builder $query) => $query->where('MatProf', $professeur->MatProf));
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
