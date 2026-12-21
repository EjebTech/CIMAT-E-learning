<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Signature('cimat:importer-admins {--dry-run : Afficher ce qui serait fait sans rien écrire}')]
#[Description('Importe les administrateurs actifs de la base source komptech_source (lecture seule) dans la table admins')]
class ImporterAdministrateurs extends Command
{
    private const CONNEXION_SOURCE = 'komptech_source';

    public function handle(): int
    {
        $simulation = (bool) $this->option('dry-run');

        $comptesSource = DB::connection(self::CONNEXION_SOURCE)->table('admins')->orderBy('id')->get();
        $emailsPresents = DB::table('admins')->pluck('email')->map(fn (string $email): string => mb_strtolower($email))->flip();

        $lignes = [];
        $aImporter = [];

        foreach ($comptesSource as $compte) {
            $email = mb_strtolower((string) $compte->email);
            [$nom, $prenom] = $this->separerNomComplet((string) $compte->nom);

            if (! $compte->actif) {
                $lignes[] = [$compte->id, $compte->nom, 'Ignoré : compte inactif', '—'];

                continue;
            }

            if ($emailsPresents->has($email)) {
                $lignes[] = [$compte->id, $compte->nom, 'Conservé tel quel : e-mail déjà présent dans CIMAT', '—'];

                continue;
            }

            if (blank($compte->password)) {
                $lignes[] = [$compte->id, $compte->nom, 'Ignoré : mot de passe absent dans la source', '—'];

                continue;
            }

            if (! $simulation) {
                [$nom, $prenom] = $this->confirmerSeparation((string) $compte->nom, $nom, $prenom);
            }

            $emailsPresents->put($email, true);
            $aImporter[] = ['compte' => $compte, 'nom' => $nom, 'prenom' => $prenom];
            $lignes[] = [$compte->id, $compte->nom, $simulation ? 'À importer' : 'Importé', "nom « {$nom} », prénom « {$prenom} »"];
        }

        if (! $simulation) {
            DB::transaction(function () use ($aImporter): void {
                foreach ($aImporter as $ligne) {
                    DB::table('admins')->insert($this->ligneAInserer($ligne['compte'], $ligne['nom'], $ligne['prenom']));
                }
            });
        }

        $this->table(['Id source', 'Nom source', 'Action', 'Séparation nom / prénom'], $lignes);
        $this->components->info(
            ($simulation ? 'Simulation (rien n\'a été écrit) : ' : 'Import terminé : ').count($aImporter).' compte(s) '.($simulation ? 'à importer' : 'importé(s)').' sur '.$comptesSource->count().' dans la source.'
        );

        return self::SUCCESS;
    }

    /**
     * Propose une séparation : le premier mot est le nom, le reste est le prénom, en casse « Titre ».
     *
     * @return array{string, string}
     */
    private function separerNomComplet(string $nomComplet): array
    {
        $mots = preg_split('/\s+/', trim($nomComplet), 2, PREG_SPLIT_NO_EMPTY) ?: [''];

        return [
            mb_convert_case($mots[0], MB_CASE_TITLE),
            mb_convert_case($mots[1] ?? '', MB_CASE_TITLE),
        ];
    }

    /**
     * Demande de valider ou de corriger la séparation proposée.
     *
     * @return array{string, string}
     */
    private function confirmerSeparation(string $nomComplet, string $nom, string $prenom): array
    {
        if ($this->confirm("« {$nomComplet} » : nom « {$nom} », prénom « {$prenom} ». Valider cette séparation ?", true)) {
            return [$nom, $prenom];
        }

        return [
            trim((string) $this->ask("Nom de famille pour « {$nomComplet} »", $nom)),
            trim((string) $this->ask("Prénom pour « {$nomComplet} »", $prenom)),
        ];
    }

    /**
     * Le mot de passe déjà haché est repris tel quel : l'insertion passe par le query builder, sans cast ni second hachage.
     *
     * @return array<string, mixed>
     */
    private function ligneAInserer(object $compte, string $nom, string $prenom): array
    {
        return [
            'nom' => $nom,
            'prenom' => $prenom,
            'email' => $compte->email,
            'numero' => Str::of((string) $compte->numero)->trim()->isEmpty() ? null : $compte->numero,
            'password' => $compte->password,
            'role' => $compte->role,
            'user_type' => 'administrateur',
            'created_at' => $compte->created_at,
            'updated_at' => $compte->updated_at,
        ];
    }
}
