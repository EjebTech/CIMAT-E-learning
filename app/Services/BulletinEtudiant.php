<?php

namespace App\Services;

use App\Models\Etudiant;
use App\Models\Evaluation;
use App\Models\Groupe;
use App\Models\Module;
use App\Models\Rendu;
use Illuminate\Support\Collection;

/**
 * Bulletin d'un étudiant pour un groupe terminé : notes par module, moyennes et résultat enregistrés à la clôture.
 */
class BulletinEtudiant
{
    public const LOGO = 'Elements/images/logo.png';

    public function __construct(private readonly MoyenneEtudiant $moyennes) {}

    /**
     * Données du bulletin, ou null si le groupe n'est pas terminé ou si l'étudiant n'en était pas membre à la clôture
     * (date de fin nulle, ou résultat enregistré).
     *
     * @return array<string, mixed>|null
     */
    public function pour(Etudiant $etudiant, Groupe $groupe): ?array
    {
        if (! $groupe->estTermine()) {
            return null;
        }

        $appartenance = $groupe->etudiants()->whereKey($etudiant->id)->first()?->pivot;

        if ($appartenance === null || ($appartenance->DateFin !== null && $appartenance->Resultat === null)) {
            return null;
        }

        $evaluations = $groupe->evaluations()->orderBy('CodeEval')->get()
            ->each(fn (Evaluation $evaluation) => $evaluation->setRelation('groupe', $groupe));
        $rendus = Rendu::query()->with('correction')->where('MatEtud', $etudiant->id)->whereIn('CodeEval', $evaluations->pluck('CodeEval'))->get()->keyBy('CodeEval');
        $notes = $this->moyennes->notesDe($etudiant, $evaluations);
        $formateurs = $groupe->professeurs()->get()->keyBy(fn ($professeur): int => (int) $professeur->pivot->IdMod);

        $idsModules = $formateurs->keys()->merge($evaluations->pluck('IdMod'))->filter()->unique()->values();
        $modules = Module::query()->whereIn('IdMod', $idsModules)->orderBy('NomMod')->get();

        return [
            'etudiant' => $etudiant,
            'groupe' => $groupe,
            'formation' => $groupe->formation?->NomForm,
            'periode' => $groupe->periodeLibelle(),
            'dateCloture' => $groupe->TermineLe,
            'modules' => $modules->map(fn (Module $module): array => $this->ligneDeModule($module, $evaluations->where('IdMod', $module->IdMod)->values(), $rendus, $notes, $formateurs->get($module->IdMod)?->nom_complet))->all(),
            'moyenne' => $appartenance->Moyenne,
            'resultat' => $appartenance->Resultat,
            'logo' => file_exists(public_path(self::LOGO)) ? self::LOGO : null,
        ];
    }

    /**
     * @param  Collection<int, Evaluation>  $evaluations
     * @param  Collection<int, Rendu>  $rendus
     * @param  Collection<int, mixed>  $notes
     * @return array{nom: string, formateur: ?string, evaluations: list<array{titre: string, type: string, note: float, mention: ?string}>, moyenne: ?float}
     */
    private function ligneDeModule(Module $module, Collection $evaluations, Collection $rendus, Collection $notes, ?string $formateur): array
    {
        return [
            'nom' => $module->NomMod,
            'formateur' => $formateur,
            'evaluations' => $evaluations->map(function (Evaluation $evaluation) use ($rendus, $notes): array {
                $rendu = $rendus->get($evaluation->CodeEval);
                $note = $notes->get($evaluation->CodeEval);

                return [
                    'titre' => $evaluation->TitreEval,
                    'type' => ucfirst(mb_strtolower($evaluation->TypeEval)),
                    'note' => (float) ($note ?? 0),
                    'mention' => $note !== null ? null : ($rendu === null ? 'Non rendu' : 'Non corrigé'),
                ];
            })->all(),
            'moyenne' => $this->moyennes->calculer($evaluations, $notes, toutCompte: true),
        ];
    }
}
