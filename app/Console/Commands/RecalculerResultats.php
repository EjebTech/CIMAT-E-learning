<?php

namespace App\Console\Commands;

use App\Models\Groupe;
use App\Services\MoyenneEtudiant;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('cimat:recalculer-resultats {--dry-run : Afficher les changements sans rien écrire}')]
#[Description('Recalcule Moyenne et Resultat (réussi à partir de 10) des membres des groupes déjà terminés avec la règle de moyenne en vigueur')]
class RecalculerResultats extends Command
{
    public function handle(MoyenneEtudiant $moyennes): int
    {
        $simulation = (bool) $this->option('dry-run');

        $changements = [];
        $inchanges = 0;

        foreach (Groupe::query()->whereNotNull('TermineLe')->orderBy('IdGroupe')->get() as $groupe) {
            $membres = DB::table('etudiant_groupe')
                ->join('etudiants', 'etudiants.id', '=', 'etudiant_groupe.MatEtud')
                ->where('etudiant_groupe.IdGroupe', $groupe->IdGroupe)
                ->where(fn ($query) => $query->whereNull('etudiant_groupe.DateFin')->orWhereNotNull('etudiant_groupe.Resultat'))
                ->orderBy('etudiants.nom')
                ->orderBy('etudiants.id')
                ->get(['etudiants.id', 'etudiants.nom', 'etudiants.prenom', 'etudiant_groupe.Moyenne', 'etudiant_groupe.Resultat']);

            $nouvelles = $moyennes->desEtudiants($groupe, $membres->pluck('id')->map(fn (mixed $id): int => (int) $id), toutCompte: true);

            foreach ($membres as $membre) {
                $moyenne = $nouvelles->get((int) $membre->id);
                $resultat = Groupe::resultatPour($moyenne);

                if ($this->identique($membre->Moyenne, $moyenne) && $membre->Resultat === $resultat) {
                    $inchanges++;

                    continue;
                }

                $changements[] = ['groupe' => $groupe, 'membre' => $membre, 'moyenne' => $moyenne, 'resultat' => $resultat];
            }
        }

        if (! $simulation) {
            DB::transaction(function () use ($changements): void {
                foreach ($changements as $changement) {
                    DB::table('etudiant_groupe')
                        ->where('IdGroupe', $changement['groupe']->IdGroupe)
                        ->where('MatEtud', $changement['membre']->id)
                        ->update(['Moyenne' => $changement['moyenne'], 'Resultat' => $changement['resultat']]);
                }
            });
        }

        if ($changements !== []) {
            $this->table(
                ['Groupe', 'Étudiant', 'Moyenne avant', 'Moyenne après', 'Résultat avant', 'Résultat après'],
                array_map(fn (array $changement): array => [
                    $changement['groupe']->NomGroupe,
                    trim("{$changement['membre']->prenom} {$changement['membre']->nom}"),
                    MoyenneEtudiant::formater($changement['membre']->Moyenne),
                    MoyenneEtudiant::formater($changement['moyenne']),
                    $changement['membre']->Resultat ?? '—',
                    $changement['resultat'] ?? '—',
                ], $changements)
            );
        }

        $this->components->info(
            ($simulation ? 'Simulation (rien n\'a été écrit) : ' : 'Recalcul terminé : ')
            .count($changements).' ligne(s) '.($simulation ? 'à modifier' : 'modifiée(s)').", {$inchanges} inchangée(s)."
        );

        return self::SUCCESS;
    }

    private function identique(mixed $ancienne, ?float $nouvelle): bool
    {
        if ($ancienne === null || $nouvelle === null) {
            return $ancienne === null && $nouvelle === null;
        }

        return abs((float) $ancienne - $nouvelle) < 0.005;
    }
}
