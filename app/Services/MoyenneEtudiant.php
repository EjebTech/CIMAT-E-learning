<?php

namespace App\Services;

use App\Models\Etudiant;
use App\Models\Evaluation;
use App\Models\Groupe;
use App\Models\Rendu;
use Illuminate\Support\Collection;

/**
 * Seule règle de moyenne de la plateforme : un travail non envoyé compte 0.
 *
 * Une évaluation est comptée si l'étudiant y a une note, si son échéance est dépassée
 * ou si son groupe est terminé. Une évaluation comptée sans note vaut 0 ; les autres
 * ne comptent pas encore. Sans aucune évaluation comptée, la moyenne est nulle.
 */
class MoyenneEtudiant
{
    /**
     * @param  Collection<int, Evaluation>  $evaluations  avec leur groupe chargé
     * @param  Collection<int, mixed>  $notes  note de l'étudiant par code d'évaluation
     */
    public function calculer(Collection $evaluations, Collection $notes, bool $toutCompte = false): ?float
    {
        $values = $evaluations
            ->filter(fn (Evaluation $evaluation): bool => $toutCompte
                || $notes->has($evaluation->CodeEval)
                || $evaluation->estEchue()
                || $evaluation->groupe?->estTermine())
            ->map(fn (Evaluation $evaluation): float => (float) ($notes->get($evaluation->CodeEval) ?? 0));

        return $values->isEmpty() ? null : round($values->sum() / $values->count(), 2);
    }

    /**
     * Notes des étudiants, chargées en une requête : [matricule => [code d'évaluation => note]].
     *
     * @param  iterable<int, int>  $studentIds
     * @param  Collection<int, int>  $evaluationIds
     * @return Collection<int, Collection<int, mixed>>
     */
    public function notesDesEtudiants(iterable $studentIds, Collection $evaluationIds): Collection
    {
        return Rendu::query()
            ->join('corrections', 'corrections.CodeRendu', '=', 'rendus.CodeRendu')
            ->whereIn('rendus.MatEtud', collect($studentIds)->values())
            ->whereIn('rendus.CodeEval', $evaluationIds->values())
            ->get(['rendus.MatEtud', 'rendus.CodeEval', 'corrections.Note'])
            ->groupBy('MatEtud')
            ->map(fn (Collection $rows): Collection => $rows->pluck('Note', 'CodeEval'));
    }

    /**
     * Notes d'un seul étudiant sur ces évaluations.
     *
     * @param  Collection<int, Evaluation>  $evaluations
     * @return Collection<int, mixed>
     */
    public function notesDe(Etudiant $student, Collection $evaluations): Collection
    {
        return $this->notesDesEtudiants([$student->MatEtud], $evaluations->pluck('CodeEval'))->get($student->MatEtud, collect());
    }

    /**
     * Affichage unique des moyennes : deux décimales, virgule, « — » quand il n'y a rien à afficher.
     */
    public static function formater(int|float|string|null $valeur): string
    {
        if ($valeur === null || $valeur === '') {
            return '—';
        }

        return number_format((float) $valeur, 2, ',', '');
    }

    /**
     * @param  Collection<int, Evaluation>  $evaluations
     */
    public function generale(Etudiant $student, Collection $evaluations): ?float
    {
        return $this->calculer($evaluations, $this->notesDe($student, $evaluations));
    }

    /**
     * @param  Collection<int, Evaluation>  $evaluations  avec leur groupe chargé
     * @return Collection<int, float|null> moyenne par identifiant de module
     */
    public function parModule(Etudiant $student, Collection $evaluations): Collection
    {
        $notes = $this->notesDe($student, $evaluations);

        return $evaluations->groupBy('IdMod')->map(fn (Collection $moduleEvaluations): ?float => $this->calculer($moduleEvaluations, $notes));
    }

    /**
     * Moyenne de l'étudiant dans chacun des groupes donnés, sur toutes les évaluations de chaque groupe.
     *
     * @param  Collection<int, Groupe>  $groups
     * @return Collection<int, float|null> moyenne par identifiant de groupe
     */
    public function parGroupe(Etudiant $student, Collection $groups): Collection
    {
        $groups = $groups->keyBy('IdGroupe');
        $evaluations = Evaluation::query()->whereIn('IdGroupe', $groups->keys())->get()
            ->each(fn (Evaluation $evaluation) => $evaluation->setRelation('groupe', $groups->get($evaluation->IdGroupe)));
        $notes = $this->notesDe($student, $evaluations);

        return $groups->map(fn (Groupe $group): ?float => $this->calculer($evaluations->where('IdGroupe', $group->IdGroupe), $notes));
    }

    public function dansGroupe(Etudiant $student, Groupe $group): ?float
    {
        return $this->parGroupe($student, collect([$group]))->get($group->IdGroupe);
    }

    /**
     * Moyenne de chaque membre actuel d'un groupe, éventuellement limitée à un module.
     * Avec $toutCompte, toutes les évaluations comptent (clôture du groupe).
     *
     * @return Collection<int, float|null> moyenne par matricule
     */
    public function desMembres(Groupe $group, ?int $moduleId = null, bool $toutCompte = false): Collection
    {
        $memberIds = $group->etudiantsActuels()->pluck('etudiants.MatEtud');
        $evaluations = $group->evaluations()
            ->when($moduleId !== null, fn ($query) => $query->where('IdMod', $moduleId))
            ->get()
            ->each(fn (Evaluation $evaluation) => $evaluation->setRelation('groupe', $group));
        $notes = $this->notesDesEtudiants($memberIds, $evaluations->pluck('CodeEval'));

        return $memberIds->mapWithKeys(fn (int $id): array => [
            $id => $this->calculer($evaluations, $notes->get($id, collect()), $toutCompte),
        ]);
    }
}
