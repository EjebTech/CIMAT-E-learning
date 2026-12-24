<?php

namespace App\Console\Commands;

use App\Models\Formation;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

#[Signature('cimat:importer-etudiants {--dry-run : Afficher ce qui serait fait sans rien écrire}')]
#[Description('Importe les étudiants de la base source komptech_source (lecture seule) dans la table etudiants')]
class ImporterEtudiants extends Command
{
    private const CONNEXION_SOURCE = 'komptech_source';

    /**
     * @var array<string, string>
     */
    private const MOIS = [
        'JANVIER' => '01', 'FEVRIER' => '02', 'MARS' => '03', 'AVRIL' => '04', 'MAI' => '05', 'JUIN' => '06',
        'JUILLET' => '07', 'AOUT' => '08', 'SEPTEMBRE' => '09', 'OCTOBRE' => '10', 'NOVEMBRE' => '11', 'DECEMBRE' => '12',
    ];

    public function handle(): int
    {
        $simulation = (bool) $this->option('dry-run');

        $formationsCimat = $this->formationsCimat();

        if ($formationsCimat === null) {
            return self::FAILURE;
        }

        $source = DB::connection(self::CONNEXION_SOURCE);
        $inscriptions = $source->table('inscriptions')->orderByDesc('created_at')->orderByDesc('id')->get()->unique('etudiant_id')->keyBy('etudiant_id');
        $emailsPresents = DB::table('etudiants')->pluck('email')->map(fn (string $email): string => mb_strtolower($email))->flip();

        $aImporter = [];
        $dejaPresents = 0;
        $anomalies = [];

        foreach ($source->table('etudiants')->orderBy('id')->get() as $etudiant) {
            $email = mb_strtolower((string) $etudiant->email);

            if ($emailsPresents->has($email)) {
                $dejaPresents++;

                continue;
            }

            $inscription = $inscriptions->get($etudiant->id);

            if ($inscription === null) {
                $anomalies[] = [$etudiant->id, 'Aucune inscription dans la source'];

                continue;
            }

            $formationId = $formationsCimat[(int) $inscription->formation_id] ?? null;

            if ($formationId === null) {
                $anomalies[] = [$etudiant->id, 'Formation source absente de CIMAT : '.($inscription->formation_id ?? 'aucune')];

                continue;
            }

            $session = $this->session($inscription->month, $inscription->year);

            if ($session === null && (filled($inscription->month) || filled($inscription->year))) {
                $anomalies[] = [$etudiant->id, "Session illisible : « {$inscription->month} {$inscription->year} »"];

                continue;
            }

            $emailsPresents->put($email, true);
            $aImporter[] = ['etudiant' => $etudiant, 'formation_id' => $formationId, 'session' => $session];
        }

        if (! $simulation) {
            DB::transaction(function () use ($aImporter): void {
                foreach ($aImporter as $ligne) {
                    DB::table('etudiants')->insert($this->ligneAInserer($ligne['etudiant'], $ligne['formation_id'], $ligne['session']));
                }
            });
        }

        $this->afficherLeBilan(collect($aImporter), $formationsCimat, $dejaPresents, $anomalies, $simulation);

        return self::SUCCESS;
    }

    /**
     * Formations CIMAT disponibles, par identifiant : les identifiants sont ceux de la source (voir cimat:aligner-formations).
     * Retourne null si une formation CIMAT porte l'identifiant d'une formation source sous un autre nom.
     *
     * @return array<int, int>|null
     */
    private function formationsCimat(): ?array
    {
        $libellesSource = DB::connection(self::CONNEXION_SOURCE)->table('formations')->pluck('libelle', 'id');
        $disponibles = [];

        foreach (Formation::query()->get(['IdForm', 'NomForm']) as $formation) {
            $libelle = $libellesSource->get($formation->IdForm);

            if ($libelle === null || mb_strtolower(trim($libelle)) !== mb_strtolower(trim($formation->NomForm))) {
                $this->components->error("La formation CIMAT {$formation->IdForm} « {$formation->NomForm} » ne correspond pas à la source : lancez d'abord cimat:aligner-formations. Rien n'a été importé.");

                return null;
            }

            $disponibles[$formation->IdForm] = $formation->IdForm;
        }

        return $disponibles;
    }

    /**
     * Session au format AAAA-MM à partir du mois en français (majuscules, accents ou non, casse indifférente) et de l'année.
     */
    private function session(?string $mois, ?string $annee): ?string
    {
        $numero = self::MOIS[Str::upper(Str::ascii(trim((string) $mois)))] ?? null;

        if ($numero === null || preg_match('/^\d{4}$/', trim((string) $annee)) !== 1) {
            return null;
        }

        return trim((string) $annee).'-'.$numero;
    }

    /**
     * Le mot de passe est aléatoire, propre à chaque compte, haché à l'insertion et jamais affiché.
     *
     * @return array<string, mixed>
     */
    private function ligneAInserer(object $etudiant, int $formationId, ?string $session): array
    {
        return [
            'nom' => $etudiant->nom,
            'prenom' => $etudiant->prenom,
            'email' => $etudiant->email,
            'tel' => blank($etudiant->tel) ? null : $etudiant->tel,
            'password' => Hash::make(Str::random(40)),
            'formation_id' => $formationId,
            'SessionInscription' => $session,
            'user_type' => 'administrateur',
            'created_at' => $etudiant->created_at,
            'updated_at' => $etudiant->updated_at,
        ];
    }

    /**
     * @param  Collection<int, array{etudiant: object, formation_id: int, session: ?string}>  $aImporter
     * @param  array<int, int>  $formationsCimat
     * @param  list<array{int, string}>  $anomalies
     */
    private function afficherLeBilan(Collection $aImporter, array $formationsCimat, int $dejaPresents, array $anomalies, bool $simulation): void
    {
        $noms = Formation::query()->pluck('NomForm', 'IdForm');

        $this->table(
            ['Formation', 'Session', $simulation ? 'À importer' : 'Importés'],
            $aImporter
                ->groupBy(fn (array $ligne): string => $noms[$ligne['formation_id']].'|'.($ligne['session'] ?? 'sans session'))
                ->sortKeys()
                ->map(fn (Collection $lignes, string $cle): array => [...explode('|', $cle), $lignes->count()])
                ->values()
                ->all()
        );

        $this->table(
            ['Formation', $simulation ? 'À importer' : 'Importés'],
            $aImporter->groupBy(fn (array $ligne): string => $noms[$ligne['formation_id']])->sortKeys()->map(fn (Collection $lignes, string $nom): array => [$nom, $lignes->count()])->values()->all()
        );

        if ($anomalies !== []) {
            $this->components->warn(count($anomalies).' compte(s) non importé(s) :');
            $this->table(['Id source', 'Raison'], $anomalies);
        }

        $this->components->info(
            ($simulation ? 'Simulation (rien n\'a été écrit) : ' : 'Import terminé : ')
            .$aImporter->count().' compte(s) '.($simulation ? 'à importer' : 'importé(s)')
            .", {$dejaPresents} déjà présent(s) dans CIMAT (conservés tels quels), ".count($anomalies).' non importé(s).'
        );
    }
}
