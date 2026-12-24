<?php

namespace Tests\Feature;

use App\Models\Etudiant;
use App\Models\Formation;
use App\Models\Groupe;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AlignerFormationsCommandTest extends TestCase
{
    use RefreshDatabase;

    private string $fichierSource;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fichierSource = tempnam(sys_get_temp_dir(), 'source');
        config(['database.connections.komptech_source' => ['driver' => 'sqlite', 'database' => $this->fichierSource, 'prefix' => '', 'foreign_key_constraints' => false]]);

        Schema::connection('komptech_source')->create('formations', function (Blueprint $table): void {
            $table->id();
            $table->string('libelle')->unique();
            $table->integer('inscript')->default(0);
            $table->timestamps();
        });
        Schema::connection('komptech_source')->create('etudiants', function (Blueprint $table): void {
            $table->id();
            $table->string('email');
        });
        Schema::connection('komptech_source')->create('inscriptions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('etudiant_id');
            $table->unsignedBigInteger('formation_id')->nullable();
            $table->timestamps();
        });

        DB::connection('komptech_source')->table('formations')->insert([
            ['id' => 2, 'libelle' => 'IATA/FUAAV Billetterie', 'inscript' => 1100000],
            ['id' => 3, 'libelle' => 'IATA/FUAAV Billetterie (Niveau II)', 'inscript' => 1400000],
            ['id' => 4, 'libelle' => 'IATA/FIATA Fret Aérien', 'inscript' => 1100000],
            ['id' => 6, 'libelle' => 'Personnel Navigant commercial Côte D\'ivoire', 'inscript' => 600000],
            ['id' => 8, 'libelle' => 'Tarification Et Billetterie Service Client Voyageur', 'inscript' => 400000],
        ]);

        foreach ([1 => 'Personnel Naviguant Commercial', 2 => 'BILLETTERIE', 3 => 'Tarification'] as $id => $nom) {
            Formation::forceCreate(['IdForm' => $id, 'NomForm' => $nom]);
        }
    }

    protected function tearDown(): void
    {
        DB::purge('komptech_source');
        @unlink($this->fichierSource);

        parent::tearDown();
    }

    public function test_dry_run_writes_nothing_and_does_not_import_other_columns(): void
    {
        $etudiant = $this->creerEtudiant('a@example.test', 3);

        $this->artisan('cimat:aligner-formations', ['--dry-run' => true])->expectsOutputToContain('Simulation')->assertSuccessful();

        $this->assertSame(['Personnel Naviguant Commercial', 'BILLETTERIE', 'Tarification'], Formation::orderBy('IdForm')->pluck('NomForm')->all());
        $this->assertSame(3, $etudiant->fresh()->formation_id);
    }

    public function test_formations_take_the_source_ids_and_names_and_every_reference_follows(): void
    {
        $groupePnc = $this->creerGroupe('PNC', 1);
        $groupeTarification = $this->creerGroupe('Tarif', 3);
        $etudiantPnc = $this->creerEtudiant('pnc@example.test', 1);
        $etudiantTarification = $this->creerEtudiant('tarif@example.test', 3);
        $etudiantBilletterie = $this->creerEtudiant('bill@example.test', 2);
        DB::table('formation_module')->insert([['IdForm' => 1, 'IdMod' => 10], ['IdForm' => 3, 'IdMod' => 11], ['IdForm' => 2, 'IdMod' => 12]]);

        $this->artisan('cimat:aligner-formations')->assertSuccessful();

        $attendues = DB::connection('komptech_source')->table('formations')->orderBy('id')->pluck('libelle', 'id')->all();
        $this->assertSame($attendues, Formation::orderBy('IdForm')->pluck('NomForm', 'IdForm')->all());
        $this->assertSame(6, $groupePnc->fresh()->IdForm);
        $this->assertSame(8, $groupeTarification->fresh()->IdForm);
        $this->assertSame(6, $etudiantPnc->fresh()->formation_id);
        $this->assertSame(8, $etudiantTarification->fresh()->formation_id);
        $this->assertSame(2, $etudiantBilletterie->fresh()->formation_id);
        $this->assertEqualsCanonicalizing([[6, 10], [8, 11], [2, 12]], DB::table('formation_module')->get()->map(fn (object $ligne): array => [(int) $ligne->IdForm, (int) $ligne->IdMod])->all());
        $this->assertSame(0, DB::table('groupes')->whereNotIn('IdForm', DB::table('formations')->select('IdForm'))->count());
        $this->assertSame(0, DB::table('formation_module')->whereNotIn('IdForm', DB::table('formations')->select('IdForm'))->count());
    }

    public function test_students_found_in_the_source_take_their_latest_enrolment_and_others_follow_the_mapping(): void
    {
        $this->inscrire('trouve@example.test', [[4, '2025-01-01 00:00:00'], [3, '2026-06-01 00:00:00']]);
        $trouve = $this->creerEtudiant('TROUVE@example.test', 1);
        $absent = $this->creerEtudiant('absent@example.test', 3);

        $this->artisan('cimat:aligner-formations')->assertSuccessful();

        $this->assertSame(3, $trouve->fresh()->formation_id);
        $this->assertSame(8, $absent->fresh()->formation_id);
    }

    public function test_sessions_and_group_members_are_untouched_and_formation_gaps_with_the_group_are_listed(): void
    {
        $this->inscrire('ecart@example.test', [[4, '2026-06-01 00:00:00']]);
        $groupe = $this->creerGroupe('PNC', 1);
        $ecart = $this->creerEtudiant('ecart@example.test', 1);
        $conforme = $this->creerEtudiant('conforme@example.test', 1);
        $groupe->etudiants()->attach([$ecart->id, $conforme->id], ['DateDebut' => '2026-01-01']);

        $this->artisan('cimat:aligner-formations')
            ->expectsOutputToContain('ecart@example.test')
            ->expectsOutputToContain('Fret Aérien')
            ->assertSuccessful();

        $this->assertSame('2026-01', $ecart->fresh()->SessionInscription);
        $this->assertEqualsCanonicalizing([$ecart->id, $conforme->id], DB::table('etudiant_groupe')->pluck('MatEtud')->map(fn (mixed $id): int => (int) $id)->all());
        $this->assertSame(4, $ecart->fresh()->formation_id);
        $this->assertSame(6, $groupe->fresh()->IdForm);
    }

    public function test_an_unknown_cimat_formation_stops_everything_even_in_dry_run(): void
    {
        Formation::forceCreate(['IdForm' => 4, 'NomForm' => 'Formation maison']);
        $etudiant = $this->creerEtudiant('a@example.test', 3);

        $this->artisan('cimat:aligner-formations', ['--dry-run' => true])->expectsOutputToContain('Formation maison')->assertFailed();
        $this->artisan('cimat:aligner-formations')->expectsOutputToContain('Formation maison')->assertFailed();

        $this->assertSame('Tarification', Formation::find(3)->NomForm);
        $this->assertSame(3, $etudiant->fresh()->formation_id);
    }

    public function test_an_existing_orphan_reference_stops_everything(): void
    {
        DB::table('formation_module')->insert(['IdForm' => 99, 'IdMod' => 1]);

        $this->artisan('cimat:aligner-formations')->expectsOutputToContain('formation inexistante')->assertFailed();

        $this->assertSame('Tarification', Formation::find(3)->NomForm);
    }

    public function test_running_it_again_changes_nothing(): void
    {
        $this->inscrire('trouve@example.test', [[3, '2026-06-01 00:00:00']]);
        $this->creerGroupe('Tarif', 3);
        $this->creerEtudiant('trouve@example.test', 1);
        $this->creerEtudiant('autre@example.test', 3);
        DB::table('formation_module')->insert(['IdForm' => 3, 'IdMod' => 11]);

        $this->artisan('cimat:aligner-formations')->assertSuccessful();
        $apres = $this->etat();
        $this->artisan('cimat:aligner-formations')->assertSuccessful();

        $this->assertEquals($apres, $this->etat());
    }

    /**
     * @return array<string, mixed>
     */
    private function etat(): array
    {
        return [
            'formations' => DB::table('formations')->orderBy('IdForm')->get(['IdForm', 'NomForm'])->all(),
            'etudiants' => DB::table('etudiants')->orderBy('id')->pluck('formation_id', 'id')->all(),
            'groupes' => DB::table('groupes')->orderBy('IdGroupe')->pluck('IdForm', 'IdGroupe')->all(),
            'modules' => DB::table('formation_module')->orderBy('IdForm')->get()->all(),
        ];
    }

    private function creerGroupe(string $nom, int $formationId): Groupe
    {
        return Groupe::create(['NomGroupe' => $nom, 'IdForm' => $formationId, 'SessionInscription' => '2026-01']);
    }

    private function creerEtudiant(string $email, int $formationId): Etudiant
    {
        return Etudiant::forceCreate(['nom' => 'Nom', 'prenom' => 'Prenom', 'email' => $email, 'password' => 'x', 'formation_id' => $formationId, 'SessionInscription' => '2026-01']);
    }

    /**
     * @param  list<array{int, string}>  $inscriptions
     */
    private function inscrire(string $email, array $inscriptions): void
    {
        $source = DB::connection('komptech_source');
        $id = $source->table('etudiants')->insertGetId(['email' => $email]);

        foreach ($inscriptions as [$formationId, $date]) {
            $source->table('inscriptions')->insert(['etudiant_id' => $id, 'formation_id' => $formationId, 'created_at' => $date]);
        }
    }
}
