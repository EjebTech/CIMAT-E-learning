<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

#[Signature('cimat:aligner-formations {--dry-run : Afficher ce qui serait fait sans rien écrire}')]
#[Description('Aligne la table formations sur celle de komptech_source (lecture seule) : IdForm = id, NomForm = libelle, références converties')]
class AlignerFormations extends Command
{
    private const CONNEXION_SOURCE = 'komptech_source';

    /**
     * Formations CIMAT d'origine (nom en minuscules) => identifiant dans la source.
     *
     * @var array<string, int>
     */
    private const FORMATIONS_ACTUELLES = [
        'personnel naviguant commercial' => 6,
        'billetterie' => 2,
        'tarification' => 8,
    ];

    /**
     * Colonnes qui désignent une formation sans clé étrangère déclarée.
     *
     * @var list<string>
     */
    private const COLONNES_FORMATION = ['IdForm', 'formation_id'];

    public function handle(): int
    {
        $simulation = (bool) $this->option('dry-run');

        $source = DB::connection(self::CONNEXION_SOURCE);

        /** @var Collection<int, string> $formationsSource */
        $formationsSource = $source->table('formations')->pluck('libelle', 'id')->mapWithKeys(fn (string $libelle, int|string $id): array => [(int) $id => $libelle]);
        $formationsCimat = DB::table('formations')->orderBy('IdForm')->get()->keyBy(fn (object $formation): int => (int) $formation->IdForm);
        $references = $this->references();

        $correspondance = $this->correspondance($formationsCimat, $formationsSource);

        if ($correspondance === null || ! $this->referencesCoherentes($references, $formationsCimat, $correspondance)) {
            return self::FAILURE;
        }

        $surcharges = [];
        $anomalies = [];
        $etudiants = DB::table('etudiants')->orderBy('id')->get(['id', 'nom', 'prenom', 'email', 'formation_id']);
        $formationsFinales = $this->formationsFinalesDesEtudiants($etudiants, $correspondance, $formationsSource, $source, $surcharges, $anomalies);

        if (! $simulation) {
            try {
                DB::transaction(function () use ($formationsCimat, $formationsSource, $correspondance, $references, $surcharges): void {
                    $this->appliquer($formationsCimat, $formationsSource, $correspondance, $references, $surcharges);
                });
            } catch (RuntimeException $exception) {
                $this->components->error($exception->getMessage().' Tout a été annulé.');

                return self::FAILURE;
            }
        }

        $this->afficherLeBilan($formationsCimat, $formationsSource, $correspondance, $references, $surcharges, $anomalies, $etudiants, $formationsFinales, $simulation);

        return self::SUCCESS;
    }

    /**
     * Identifiant dans la source de chaque formation CIMAT : identique si la formation est déjà alignée, sinon retrouvé par son nom d'origine.
     * Retourne null, en signalant les formations concernées, si une formation CIMAT n'a pas de correspondance.
     *
     * @param  Collection<int, object>  $formationsCimat
     * @param  Collection<int, string>  $formationsSource
     * @return array<int, int>|null
     */
    private function correspondance(Collection $formationsCimat, Collection $formationsSource): ?array
    {
        $correspondance = [];
        $inconnues = [];

        foreach ($formationsCimat as $id => $formation) {
            $nom = mb_strtolower(trim($formation->NomForm));

            if ($formationsSource->has($id) && mb_strtolower(trim($formationsSource[$id])) === $nom) {
                $correspondance[$id] = $id;

                continue;
            }

            $cible = self::FORMATIONS_ACTUELLES[$nom] ?? null;

            if ($cible === null || ! $formationsSource->has($cible)) {
                $inconnues[] = [$id, $formation->NomForm];

                continue;
            }

            $correspondance[$id] = $cible;
        }

        if ($inconnues !== []) {
            $this->components->error('Arrêt : formation(s) CIMAT sans correspondance connue. Rien n\'a été modifié.');
            $this->table(['IdForm', 'NomForm'], $inconnues);

            return null;
        }

        $cibles = array_count_values($correspondance);
        $doublons = array_keys(array_filter($cibles, fn (int $nombre): bool => $nombre > 1));

        if ($doublons !== []) {
            $this->components->error('Arrêt : plusieurs formations CIMAT correspondent à la même formation source ('.implode(', ', $doublons).'). Rien n\'a été modifié.');

            return null;
        }

        $occupees = collect($correspondance)->filter(fn (int $cible, int $ancien): bool => $cible !== $ancien && $formationsCimat->has($cible))->all();

        if ($occupees !== []) {
            $this->components->error('Arrêt : une formation CIMAT doit prendre un identifiant déjà occupé par une autre formation CIMAT. Rien n\'a été modifié.');
            $this->table(['Ancien IdForm', 'IdForm visé'], collect($occupees)->map(fn (int $cible, int $ancien): array => [$ancien, $cible])->values()->all());

            return null;
        }

        return $correspondance;
    }

    /**
     * Colonnes de toutes les tables qui référencent une formation (clé étrangère déclarée ou colonne IdForm / formation_id).
     *
     * @return list<array{string, string}>
     */
    private function references(): array
    {
        $references = [];

        foreach (Schema::getTables(Schema::getCurrentSchemaListing()) as $table) {
            $nom = $table['name'];

            if ($nom === 'formations') {
                continue;
            }

            $colonnes = array_values(array_intersect(Schema::getColumnListing($nom), self::COLONNES_FORMATION));

            foreach (Schema::getForeignKeys($nom) as $cle) {
                if ($cle['foreign_table'] === 'formations' && $cle['foreign_schema'] === $table['schema']) {
                    $colonnes = [...$colonnes, ...$cle['columns']];
                }
            }

            foreach (array_unique($colonnes) as $colonne) {
                $references[] = [$nom, $colonne];
            }
        }

        return $references;
    }

    /**
     * @param  list<array{string, string}>  $references
     * @param  Collection<int, object>  $formationsCimat
     * @param  array<int, int>  $correspondance
     */
    private function referencesCoherentes(array $references, Collection $formationsCimat, array $correspondance): bool
    {
        $orphelines = [];

        foreach ($references as [$table, $colonne]) {
            $valeurs = DB::table($table)->whereNotNull($colonne)->distinct()->pluck($colonne)->map(fn (mixed $valeur): int => (int) $valeur);

            foreach ($valeurs->reject(fn (int $valeur): bool => isset($correspondance[$valeur]) && $formationsCimat->has($valeur)) as $valeur) {
                $orphelines[] = [$table, $colonne, $valeur];
            }
        }

        if ($orphelines !== []) {
            $this->components->error('Arrêt : des références à une formation inexistante existent déjà. Rien n\'a été modifié.');
            $this->table(['Table', 'Colonne', 'IdForm'], $orphelines);

            return false;
        }

        return true;
    }

    /**
     * Formation finale de chaque étudiant : celle de son inscription la plus récente dans la source (rapprochement par e-mail),
     * sinon celle qui suit la correspondance. Les écarts à la correspondance sont rangés dans $surcharges.
     *
     * @param  Collection<int, object>  $etudiants
     * @param  array<int, int>  $correspondance
     * @param  Collection<int, string>  $formationsSource
     * @param  array<int, int>  $surcharges
     * @param  list<array{int|string, string}>  $anomalies
     * @return array<int, int|null>
     */
    private function formationsFinalesDesEtudiants(Collection $etudiants, array $correspondance, Collection $formationsSource, ConnectionInterface $source, array &$surcharges, array &$anomalies): array
    {
        $inscriptions = $source->table('inscriptions')->orderByDesc('created_at')->orderByDesc('id')->get()->unique('etudiant_id')->keyBy('etudiant_id');

        $formationsParEmail = [];

        foreach ($source->table('etudiants')->orderBy('id')->get(['id', 'email']) as $etudiantSource) {
            $inscription = $inscriptions->get($etudiantSource->id);

            if ($inscription !== null) {
                $formationsParEmail[mb_strtolower((string) $etudiantSource->email)][] = $inscription->formation_id === null ? null : (int) $inscription->formation_id;
            }
        }

        $finales = [];

        foreach ($etudiants as $etudiant) {
            $actuelle = $etudiant->formation_id === null ? null : (int) $etudiant->formation_id;
            $suivie = $actuelle === null ? null : $correspondance[$actuelle];
            $finales[(int) $etudiant->id] = $suivie;

            $candidates = array_unique($formationsParEmail[mb_strtolower((string) $etudiant->email)] ?? [], SORT_REGULAR);

            if ($candidates === []) {
                continue;
            }

            if (count($candidates) > 1) {
                $anomalies[] = [$etudiant->id, 'Plusieurs comptes source avec cet e-mail et des formations différentes : correspondance conservée'];

                continue;
            }

            $retenue = reset($candidates);

            if ($retenue === null || ! $formationsSource->has($retenue)) {
                $anomalies[] = [$etudiant->id, 'Inscription la plus récente sans formation connue : correspondance conservée'];

                continue;
            }

            $finales[(int) $etudiant->id] = $retenue;

            if ($retenue !== $suivie) {
                $surcharges[(int) $etudiant->id] = $retenue;
            }
        }

        return $finales;
    }

    /**
     * @param  Collection<int, object>  $formationsCimat
     * @param  Collection<int, string>  $formationsSource
     * @param  array<int, int>  $correspondance
     * @param  list<array{string, string}>  $references
     * @param  array<int, int>  $surcharges
     */
    private function appliquer(Collection $formationsCimat, Collection $formationsSource, array $correspondance, array $references, array $surcharges): void
    {
        $deplacements = array_filter($correspondance, fn (int $cible, int $ancien): bool => $cible !== $ancien, ARRAY_FILTER_USE_BOTH);

        foreach ($deplacements as $ancien => $cible) {
            DB::table('formations')->insert([...(array) $formationsCimat[$ancien], 'IdForm' => $cible, 'NomForm' => $formationsSource[$cible]]);
        }

        foreach ($references as [$table, $colonne]) {
            foreach ($deplacements as $ancien => $cible) {
                DB::table($table)->where($colonne, $ancien)->update([$colonne => $cible]);
            }
        }

        DB::table('formations')->whereIn('IdForm', array_keys($deplacements))->delete();

        foreach ($formationsCimat as $id => $formation) {
            if ($correspondance[$id] === $id && $formation->NomForm !== $formationsSource[$id]) {
                DB::table('formations')->where('IdForm', $id)->update(['NomForm' => $formationsSource[$id], 'updated_at' => now()]);
            }
        }

        $presentes = DB::table('formations')->pluck('IdForm')->map(fn (mixed $id): int => (int) $id)->all();

        foreach ($formationsSource->except($presentes) as $id => $libelle) {
            DB::table('formations')->insert(['IdForm' => $id, 'NomForm' => $libelle, 'user_type' => 'administrateur', 'created_at' => now(), 'updated_at' => now()]);
        }

        foreach (collect($surcharges)->groupBy(fn (int $formation): int => $formation, preserveKeys: true) as $formation => $lignes) {
            DB::table('etudiants')->whereIn('id', $lignes->keys()->all())->update(['formation_id' => $formation]);
        }

        $this->verifier($formationsSource, $references);
    }

    /**
     * @param  Collection<int, string>  $formationsSource
     * @param  list<array{string, string}>  $references
     */
    private function verifier(Collection $formationsSource, array $references): void
    {
        $obtenues = DB::table('formations')->pluck('NomForm', 'IdForm')->mapWithKeys(fn (string $nom, int|string $id): array => [(int) $id => $nom])->sortKeys();

        if ($obtenues->all() !== $formationsSource->sortKeys()->all()) {
            throw new RuntimeException('Vérification échouée : la table formations ne correspond pas à la source.');
        }

        foreach ($references as [$table, $colonne]) {
            $orphelines = DB::table($table)->whereNotNull($colonne)->whereNotIn($colonne, DB::table('formations')->select('IdForm'))->count();

            if ($orphelines > 0) {
                throw new RuntimeException("Vérification échouée : {$orphelines} référence(s) orpheline(s) dans {$table}.{$colonne}.");
            }
        }
    }

    /**
     * @param  Collection<int, object>  $formationsCimat
     * @param  Collection<int, string>  $formationsSource
     * @param  array<int, int>  $correspondance
     * @param  list<array{string, string}>  $references
     * @param  array<int, int>  $surcharges
     * @param  list<array{int|string, string}>  $anomalies
     * @param  Collection<int, object>  $etudiants
     * @param  array<int, int|null>  $formationsFinales
     */
    private function afficherLeBilan(Collection $formationsCimat, Collection $formationsSource, array $correspondance, array $references, array $surcharges, array $anomalies, Collection $etudiants, array $formationsFinales, bool $simulation): void
    {
        $lignes = [];

        foreach ($formationsCimat as $id => $formation) {
            $cible = $correspondance[$id];
            $action = $cible !== $id ? 'IdForm modifié' : ($formation->NomForm !== $formationsSource[$cible] ? 'nom aligné' : 'déjà alignée');
            $lignes[] = [$id, $formation->NomForm, $cible, $formationsSource[$cible], $action];
        }

        $anciennesCibles = array_values($correspondance);

        foreach ($formationsSource->except($anciennesCibles) as $id => $libelle) {
            $lignes[] = ['—', '—', $id, $libelle, 'créée'];
        }

        usort($lignes, fn (array $a, array $b): int => $a[2] <=> $b[2]);
        $this->table(['IdForm CIMAT', 'NomForm actuel', 'IdForm final', 'NomForm final (libelle)', 'Action'], $lignes);

        $conversions = [];

        foreach ($references as [$table, $colonne]) {
            $nombre = 0;

            foreach ($correspondance as $ancien => $cible) {
                if ($cible !== $ancien) {
                    $nombre += DB::table($table)->where($colonne, $simulation ? $ancien : $cible)->count();
                }
            }

            $conversions[] = [$table, $colonne, $nombre];
        }

        $this->table(['Table', 'Colonne', $simulation ? 'Lignes à convertir' : 'Lignes converties'], $conversions);

        $this->components->info(count($surcharges).' étudiant(s) prennent la formation de leur inscription la plus récente dans la source (différente de la correspondance).');

        if ($surcharges !== []) {
            $this->table(
                ['Id étudiant', 'E-mail', 'Formation selon la correspondance', 'Formation retenue (source)'],
                $etudiants->filter(fn (object $etudiant): bool => isset($surcharges[(int) $etudiant->id]))->map(fn (object $etudiant): array => [
                    $etudiant->id,
                    $etudiant->email,
                    $etudiant->formation_id === null ? 'aucune' : $correspondance[(int) $etudiant->formation_id].' · '.$formationsSource[$correspondance[(int) $etudiant->formation_id]],
                    $surcharges[(int) $etudiant->id].' · '.$formationsSource[$surcharges[(int) $etudiant->id]],
                ])->values()->all()
            );
        }

        if ($anomalies !== []) {
            $this->components->warn(count($anomalies).' étudiant(s) pour lesquels la correspondance est conservée :');
            $this->table(['Id étudiant', 'Raison'], $anomalies);
        }

        $ecarts = $this->etudiantsDifferentDeLeurGroupe($etudiants, $correspondance, $formationsFinales, $formationsSource);

        if ($ecarts === []) {
            $this->components->info('Aucun étudiant dont la formation diffère de celle de son groupe.');
        } else {
            $this->components->warn(count($ecarts).' appartenance(s) où la formation de l\'étudiant diffère de celle du groupe (rien n\'est modifié) :');
            $this->table(['Id étudiant', 'Étudiant', 'Formation étudiant', 'Groupe', 'Formation du groupe'], $ecarts);
        }

        $this->components->info(
            ($simulation ? 'Simulation (rien n\'a été écrit) : ' : 'Alignement terminé : ')
            .$formationsSource->count().' formation(s) '.($simulation ? 'à obtenir' : 'dans CIMAT, identiques à la source').'.'
        );
    }

    /**
     * @param  Collection<int, object>  $etudiants
     * @param  array<int, int>  $correspondance
     * @param  array<int, int|null>  $formationsFinales
     * @param  Collection<int, string>  $formationsSource
     * @return list<array{int, string, string, string, string}>
     */
    private function etudiantsDifferentDeLeurGroupe(Collection $etudiants, array $correspondance, array $formationsFinales, Collection $formationsSource): array
    {
        $noms = $etudiants->keyBy('id');
        $ecarts = [];

        $appartenances = DB::table('etudiant_groupe')
            ->join('groupes', 'groupes.IdGroupe', '=', 'etudiant_groupe.IdGroupe')
            ->orderBy('etudiant_groupe.MatEtud')
            ->orderBy('groupes.IdGroupe')
            ->get(['etudiant_groupe.MatEtud', 'groupes.NomGroupe', 'groupes.IdForm']);

        foreach ($appartenances as $appartenance) {
            $formationEtudiant = $formationsFinales[(int) $appartenance->MatEtud] ?? null;
            $formationGroupe = $correspondance[(int) $appartenance->IdForm] ?? (int) $appartenance->IdForm;

            if ($formationEtudiant === $formationGroupe) {
                continue;
            }

            $etudiant = $noms->get($appartenance->MatEtud);
            $ecarts[] = [
                (int) $appartenance->MatEtud,
                $etudiant === null ? '?' : trim("{$etudiant->prenom} {$etudiant->nom}"),
                $formationEtudiant === null ? 'aucune' : "{$formationEtudiant} · {$formationsSource[$formationEtudiant]}",
                $appartenance->NomGroupe,
                "{$formationGroupe} · {$formationsSource[$formationGroupe]}",
            ];
        }

        return $ecarts;
    }
}
