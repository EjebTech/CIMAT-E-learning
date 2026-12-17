<?php

namespace App\Http\Controllers;

use App\Http\Requests\FormProfilEtudiantRequest;
use App\Http\Requests\FormRenduRequest;
use App\Models\Cours;
use App\Models\Etudiant;
use App\Models\Evaluation;
use App\Models\Groupe;
use App\Models\Rendu;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class StudentController extends Controller
{
    // Dashboard
    public function Dashboard(Etudiant $etudiant): View
    {
        $evaluations = $this->evaluationsOf($etudiant)->with(['module', 'groupe'])->latest()->get();
        $submissions = $this->submissionsOf($etudiant)->with(['evaluation', 'correction'])->get();
        $submittedIds = $submissions->pluck('CodeEval');

        $pendingEvaluations = $evaluations->reject(fn (Evaluation $evaluation) => $submittedIds->contains($evaluation->CodeEval));
        $courses = $this->coursesOf($etudiant)->with(['module', 'professeur'])->latest()->get();

        return view('Espace Apprenant.Dashboard.index', [
            'recentCourses' => $courses->take(2),
            'totalCourses' => $courses->count(),
            'pendingEvaluations' => $pendingEvaluations->take(2),
            'totalPending' => $pendingEvaluations->count(),
            'totalSubmitted' => $submissions->count(),
            'average' => $this->averageOf($submissions),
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
    public function Homeworks(Etudiant $etudiant): View
    {
        // Évaluations des groupes actuels, plus celles déjà rendues dans un ancien groupe.
        $evaluations = Evaluation::query()
            ->where(fn (Builder $query) => $query
                ->whereIn('IdGroupe', $this->currentGroupIds($etudiant))
                ->orWhereIn('CodeEval', $this->submissionsOf($etudiant)->select('CodeEval')))
            ->with(['module', 'professeur', 'groupe'])
            ->latest()
            ->get();
        $currentGroupIds = $this->currentGroupIds($etudiant);

        $submissions = $this->submissionsOf($etudiant)->with('correction')->get()->keyBy('CodeEval');
        $modules = $evaluations->pluck('module')->filter()->unique('IdMod')->sortBy('NomMod')->values();

        return view('Espace Apprenant.Evaluation.Exercices', compact('evaluations', 'submissions', 'modules', 'currentGroupIds'));
    }

    public function storeSubmission(FormRenduRequest $request, Etudiant $etudiant, Evaluation $evaluation): RedirectResponse
    {
        abort_unless($this->evaluationsOf($etudiant)->whereKey($evaluation->getKey())->exists(), 404);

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
                'MatEtud' => $etudiant->MatEtud,
                'CodeEval' => $evaluation->CodeEval,
            ]);
        } catch (UniqueConstraintViolationException) {
            // Un envoi simultané a été enregistré entre la vérification et l'insertion.
            Storage::disk('public')->delete($path);

            return $this->refuseSecondSubmission($etudiant);
        }

        return to_route('Etudiant.evaluations-et-corrections', $etudiant)
            ->with('success', "Votre travail « {$evaluation->TitreEval} » a été envoyé.");
    }

    public function updateSubmission(FormRenduRequest $request, Etudiant $etudiant, Rendu $rendu): RedirectResponse
    {
        abort_unless($this->submissionsOf($etudiant)->whereKey($rendu->getKey())->exists(), 404);

        if (! $this->belongsToCurrentGroup($etudiant, $rendu)) {
            return to_route('Etudiant.evaluations-et-corrections', $etudiant)
                ->with('error', 'Ce travail appartient à un ancien groupe : il ne peut plus être modifié.');
        }

        if ($rendu->evaluation->estEchue()) {
            return $this->refuseLateSubmission($etudiant);
        }

        if ($rendu->correction()->exists()) {
            return to_route('Etudiant.evaluations-et-corrections', $etudiant)
                ->with('error', 'Ce travail est déjà corrigé : il ne peut plus être modifié.');
        }

        $previousFile = $rendu->FichierRendu;
        $rendu->update(['FichierRendu' => $this->storePublicUpload($request->file('FichierRendu'), 'rendus')]);

        if (Storage::disk('public')->exists($previousFile)) {
            Storage::disk('public')->delete($previousFile);
        }

        return to_route('Etudiant.evaluations-et-corrections', $etudiant)->with('success', 'Votre rendu a été remplacé.');
    }

    public function destroySubmission(Etudiant $etudiant, Rendu $rendu): RedirectResponse
    {
        abort_unless($this->submissionsOf($etudiant)->whereKey($rendu->getKey())->exists(), 404);

        if (! $this->belongsToCurrentGroup($etudiant, $rendu)) {
            return to_route('Etudiant.evaluations-et-corrections', $etudiant)
                ->with('error', 'Ce travail appartient à un ancien groupe : il ne peut plus être supprimé.');
        }

        if ($rendu->evaluation->estEchue()) {
            return $this->refuseLateSubmission($etudiant);
        }

        if ($rendu->correction()->exists()) {
            return to_route('Etudiant.evaluations-et-corrections', $etudiant)
                ->with('error', 'Ce travail est déjà corrigé : il ne peut plus être supprimé.');
        }

        if (Storage::disk('public')->exists($rendu->FichierRendu)) {
            Storage::disk('public')->delete($rendu->FichierRendu);
        }

        $rendu->delete();

        return to_route('Etudiant.evaluations-et-corrections', $etudiant)->with('success', 'Votre rendu a été supprimé.');
    }

    public function Corrections(Etudiant $etudiant): View
    {
        $corrected = $this->submissionsOf($etudiant)
            ->has('correction')
            ->with(['evaluation.module', 'correction.professeur'])
            ->latest()
            ->get();

        $corriges = $this->evaluationsOf($etudiant)->whereNotNull('FichierCorrection')->with('module')->latest()->get();
        // Les rendus corrigés disent déjà, sans requête de plus, quelles évaluations sont notées.
        $gradedEvaluationIds = $corrected->pluck('CodeEval');
        $modules = $corrected->pluck('evaluation.module')->merge($corriges->pluck('module'))
            ->filter()->unique('IdMod')->sortBy('NomMod')->values();

        return view('Espace Apprenant.Evaluation.Corrections', compact('corrected', 'corriges', 'gradedEvaluationIds', 'modules'));
    }

    // Visioconférence
    public function Videoconference(Etudiant $etudiant)
    {
        return view('Espace Apprenant.Visioconférence.visio');
    }

    // Résultats
    public function Results(Etudiant $etudiant): View
    {
        $allCorrected = $this->submissionsOf($etudiant)
            ->has('correction')
            ->with(['evaluation.module', 'correction'])
            ->latest()
            ->get();
        // Les indicateurs ne portent que sur les groupes actuels.
        $currentEvaluationIds = $this->evaluationsOf($etudiant)->pluck('CodeEval');
        $corrected = $allCorrected->whereIn('CodeEval', $currentEvaluationIds)->values();

        $formerGroups = $etudiant->groupes()->wherePivotNotNull('DateFin')->with('formation')->orderByPivot('DateFin', 'desc')->get();
        $formerResults = $formerGroups->map(function (Groupe $group) use ($allCorrected): array {
            $submissions = $allCorrected->where('evaluation.IdGroupe', $group->IdGroupe)->values();

            return [
                'group' => $group,
                'submissions' => $submissions,
                'average' => $this->averageOf($submissions),
            ];
        });

        $average = $this->averageOf($corrected);
        $best = $corrected->sortByDesc(fn (Rendu $rendu) => (float) $rendu->correction->Note)->first();

        $averageByModule = $corrected
            ->groupBy(fn (Rendu $rendu) => $rendu->evaluation->module?->NomMod ?? 'Autre')
            ->map(fn (Collection|\Illuminate\Support\Collection $group) => $this->averageOf($group))
            ->sortDesc();

        [$rank, $classSize] = $this->rankOf($etudiant);

        $trend = $corrected->sortBy('created_at')->values();
        $firstScore = $trend->isNotEmpty() ? (float) $trend->first()->correction->Note : null;

        return view('Espace Apprenant.Résultats.index', [
            'corrected' => $corrected,
            'hasCurrentGroup' => $etudiant->groupesActuels()->exists(),
            'formerResults' => $formerResults,
            'average' => $average,
            'best' => $best,
            'averageByModule' => $averageByModule,
            'rank' => $rank,
            'classSize' => $classSize,
            'firstScore' => $firstScore,
            'totalExercises' => $corrected->filter(fn (Rendu $rendu) => mb_strtolower($rendu->evaluation->TypeEval) === 'exercice')->count(),
            'totalHomeworks' => $corrected->filter(fn (Rendu $rendu) => mb_strtolower($rendu->evaluation->TypeEval) !== 'exercice')->count(),
        ]);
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

        if (empty($data['MdpEtud'])) {
            unset($data['MdpEtud']);
        } else {
            $data['MdpEtud'] = Hash::make($data['MdpEtud']);
        }

        $etudiant->update($data);

        return to_route('Etudiant.profil', $etudiant)->with('success', 'Votre profil a été mis à jour.');
    }

    private function refuseLateSubmission(Etudiant $etudiant): RedirectResponse
    {
        return to_route('Etudiant.evaluations-et-corrections', $etudiant)
            ->with('error', 'Le délai de rendu est dépassé pour cette évaluation.');
    }

    private function refuseSecondSubmission(Etudiant $etudiant): RedirectResponse
    {
        return to_route('Etudiant.evaluations-et-corrections', $etudiant)
            ->with('error', 'Vous avez déjà rendu ce travail. Modifiez ou supprimez votre rendu existant.');
    }

    /**
     * @return \Illuminate\Support\Collection<int, int>
     */
    private function currentGroupIds(Etudiant $etudiant): \Illuminate\Support\Collection
    {
        return $etudiant->groupesActuels()->pluck('groupes.IdGroupe');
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
     * Cours envoyés à au moins un des groupes actuels de l'étudiant.
     *
     * @return Builder<Cours>
     */
    private function coursesOf(Etudiant $etudiant): Builder
    {
        return Cours::query()->whereHas('groupes', fn (Builder $query) => $query->whereIn('groupes.IdGroupe', $this->currentGroupIds($etudiant)));
    }

    /**
     * Tous les rendus de l'étudiant, y compris ceux d'anciens groupes.
     *
     * @return Builder<Rendu>
     */
    private function submissionsOf(Etudiant $etudiant): Builder
    {
        return Rendu::query()->where('MatEtud', $etudiant->MatEtud);
    }

    private function belongsToCurrentGroup(Etudiant $etudiant, Rendu $rendu): bool
    {
        return $this->evaluationsOf($etudiant)->whereKey($rendu->CodeEval)->exists();
    }

    /**
     * Moyenne des notes des rendus corrigés.
     *
     * @param  iterable<Rendu>  $submissions
     */
    private function averageOf(iterable $submissions): ?float
    {
        $scores = collect($submissions)
            ->filter(fn (Rendu $rendu) => $rendu->correction !== null)
            ->map(fn (Rendu $rendu) => (float) $rendu->correction->Note);

        return $scores->isEmpty() ? null : $scores->avg();
    }

    /**
     * Rang de l'étudiant parmi les membres actuels de ses groupes, sur les évaluations de ces groupes.
     *
     * @return array{?int, int}
     */
    private function rankOf(Etudiant $etudiant): array
    {
        $classmateIds = Etudiant::query()
            ->whereHas('groupesActuels', fn (Builder $query) => $query->whereIn('groupes.IdGroupe', $this->currentGroupIds($etudiant)))
            ->pluck('MatEtud');

        $averages = Rendu::query()
            ->whereIn('MatEtud', $classmateIds)
            ->whereIn('CodeEval', $this->evaluationsOf($etudiant)->select('CodeEval'))
            ->has('correction')
            ->with(['evaluation', 'correction'])
            ->get()
            ->groupBy('MatEtud')
            ->map(fn ($group) => $this->averageOf($group));

        $average = $averages->get($etudiant->MatEtud);

        if ($average === null) {
            return [null, $classmateIds->count()];
        }

        return [1 + $averages->filter(fn ($other) => $other > $average)->count(), $classmateIds->count()];
    }
}
