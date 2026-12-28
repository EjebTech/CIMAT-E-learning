<?php

namespace App\Services;

use App\Models\Etudiant;
use App\Models\Evaluation;
use App\Models\Groupe;
use App\Models\Rendu;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Seule règle de moyenne de la plateforme : un travail non envoyé compte 0.
 *
 * Une évaluation est comptée si l'étudiant y a une note, si son échéance est dépassée
 * si son groupe est terminé ou si son module est clôturé dans ce groupe. Une évaluation comptée sans note vaut 0 ; les autres
 * ne comptent pas encore. Sans aucune évaluation comptée, la moyenne est nulle.
 *
 * La moyenne d'un module est la moyenne de ses évaluations comptées, arrondie à 2 décimales. La moyenne générale est la moyenne
 * des moyennes de modules (arrondies), arrondie à 2 décimales ; un module sans évaluation comptée est ignoré.
 */
class MoyenneEtudiant
{
    /**
     * @param  Collection<int, Evaluation>  $evaluations  avec leur groupe chargé
     * @param  Collection<int, mixed>  $notes  note de l'étudiant par code d'évaluation
     * @param  Collection<string, bool>|null  $clotures  résultat de clotures(), à fournir quand on boucle sur plusieurs étudiants
     */
    public function calculer(Collection $evaluations, Collection $notes, bool $toutCompte = false, ?Collection $clotures = null): ?float
    {
        $clotures ??= $this->clotures($evaluations);

        $moyennesDesModules = $evaluations
            ->filter(fn (Evaluation $evaluation): bool => $toutCompte
                || $notes->has($evaluation->CodeEval)
                || $evaluation->estEchue()
                || $evaluation->groupe?->estTermine()
                || $clotures->has("{$evaluation->IdGroupe}:{$evaluation->IdMod}"))
            ->groupBy('IdMod')
            ->map(fn (Collection $comptees): float => round($comptees->sum(fn (Evaluation $evaluation): float => (float) ($notes->get($evaluation->CodeEval) ?? 0)) / $comptees->count(), 2));

        return $moyennesDesModules->isEmpty() ? null : round($moyennesDesModules->sum() / $moyennesDesModules->count(), 2);
    }

    /**
     * Modules clôturés (le formateur a terminé) dans les groupes de ces évaluations, en une requête : « groupe:module » => true.
     *
     * @param  Collection<int, Evaluation>  $evaluations
     * @return Collection<string, bool>
     */
    public function clotures(Collection $evaluations): Collection
    {
        $groupIds = $evaluations->pluck('IdGroupe')->filter()->unique()->values();

        if ($groupIds->isEmpty()) {
            return collect();
        }

        return DB::table('groupe_professeur')
            ->whereIn('IdGroupe', $groupIds)
            ->whereNotNull('TermineLe')
            ->get(['IdGroupe', 'IdMod'])
            ->mapWithKeys(fn (object $row): array => ["{$row->IdGroupe}:{$row->IdMod}" => true]);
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
        return $this->notesDesEtudiants([$student->id], $evaluations->pluck('CodeEval'))->get($student->id, collect());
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
        $clotures = $this->clotures($evaluations);

        return $evaluations->groupBy('IdMod')->map(fn (Collection $moduleEvaluations): ?float => $this->calculer($moduleEvaluations, $notes, clotures: $clotures));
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
        $clotures = $this->clotures($evaluations);

        return $groups->map(fn (Groupe $group): ?float => $this->calculer($evaluations->where('IdGroupe', $group->IdGroupe), $notes, clotures: $clotures));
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
        return $this->desEtudiants($group, $group->etudiantsActuels()->pluck('etudiants.id'), $moduleId, $toutCompte);
    }

    /**
     * Moyenne des étudiants donnés dans un groupe, éventuellement limitée à un module.
     *
     * @param  Collection<int, int>  $memberIds
     * @return Collection<int, float|null> moyenne par identifiant d'étudiant
     */
    public function desEtudiants(Groupe $group, Collection $memberIds, ?int $moduleId = null, bool $toutCompte = false): Collection
    {
        $evaluations = $group->evaluations()
            ->when($moduleId !== null, fn ($query) => $query->where('IdMod', $moduleId))
            ->get()
            ->each(fn (Evaluation $evaluation) => $evaluation->setRelation('groupe', $group));
        $notes = $this->notesDesEtudiants($memberIds, $evaluations->pluck('CodeEval'));
        $clotures = $this->clotures($evaluations);

        return $memberIds->mapWithKeys(fn (int $id): array => [
            $id => $this->calculer($evaluations, $notes->get($id, collect()), $toutCompte, $clotures),
        ]);
    }
}
