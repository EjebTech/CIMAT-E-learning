<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('cimat:supprimer-etudiants-essai {--dry-run : Afficher ce qui serait supprimé sans rien écrire}')]
#[Description('Supprime les étudiants d\'essai (id 1 à 34) avec leurs corrections, rendus et appartenances à des groupes')]
class SupprimerEtudiantsEssai extends Command
{
    private const ID_MINIMUM = 1;

    private const ID_MAXIMUM = 34;

    private const CONNEXION_SOURCE = 'komptech_source';

    public function handle(): int
    {
        $simulation = (bool) $this->option('dry-run');

        $etudiants = DB::table('etudiants')
            ->whereBetween('id', [self::ID_MINIMUM, self::ID_MAXIMUM])
            ->orderBy('id')
            ->get(['id', 'nom', 'email']);

        if ($etudiants->isEmpty()) {
            $this->components->info('Aucun étudiant d\'essai à supprimer.');

            return self::SUCCESS;
        }

        $emailsSource = DB::connection(self::CONNEXION_SOURCE)->table('etudiants')->pluck('email')
            ->map(fn (string $email): string => mb_strtolower($email))
            ->flip();

        $presentsDansLaSource = $etudiants->filter(fn (object $etudiant): bool => $emailsSource->has(mb_strtolower($etudiant->email)));

        if ($presentsDansLaSource->isNotEmpty()) {
            $this->components->error('Arrêt : des comptes à supprimer ont un e-mail présent dans komptech_source.etudiants. Rien n\'a été supprimé.');
            $this->table(['Id', 'Nom', 'E-mail'], $presentsDansLaSource->map(fn (object $etudiant): array => [$etudiant->id, $etudiant->nom, $etudiant->email])->all());

            return self::FAILURE;
        }

        $identifiants = $etudiants->pluck('id')->all();
        $identifiantsRendus = DB::table('rendus')->whereIn('MatEtud', $identifiants)->pluck('CodeRendu')->all();

        $concernees = [
            'corrections' => DB::table('corrections')->whereIn('CodeRendu', $identifiantsRendus)->count(),
            'rendus' => count($identifiantsRendus),
            'etudiant_groupe' => DB::table('etudiant_groupe')->whereIn('MatEtud', $identifiants)->count(),
            'etudiants' => count($identifiants),
        ];

        if (! $simulation) {
            DB::transaction(function () use ($identifiants, $identifiantsRendus): void {
                DB::table('corrections')->whereIn('CodeRendu', $identifiantsRendus)->delete();
                DB::table('rendus')->whereIn('MatEtud', $identifiants)->delete();
                DB::table('etudiant_groupe')->whereIn('MatEtud', $identifiants)->delete();
                DB::table('etudiants')->whereIn('id', $identifiants)->delete();
            });
        }

        $this->table(['Id', 'Nom', 'E-mail'], $etudiants->map(fn (object $etudiant): array => [$etudiant->id, $etudiant->nom, $etudiant->email])->all());
        $this->table(['Table', $simulation ? 'Lignes concernées' : 'Lignes supprimées'], collect($concernees)->map(fn (int $nombre, string $table): array => [$table, $nombre])->values()->all());
        $this->components->info($simulation ? 'Simulation : rien n\'a été supprimé.' : 'Suppression terminée.');

        return self::SUCCESS;
    }
}
