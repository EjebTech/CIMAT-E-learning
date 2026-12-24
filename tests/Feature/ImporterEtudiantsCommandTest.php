<?php

namespace Tests\Feature;

use App\Models\Etudiant;
use App\Models\Formation;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ImporterEtudiantsCommandTest extends TestCase
{
    use RefreshDatabase;

    private string $fichierSource;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fichierSource = tempnam(sys_get_temp_dir(), 'source');
        config(['database.connections.komptech_source' => ['driver' => 'sqlite', 'database' => $this->fichierSource, 'prefix' => '', 'foreign_key_constraints' => false]]);

        Schema::connection('komptech_source')->create('etudiants', function (Blueprint $table): void {
            $table->id();
            $table->string('nom');
            $table->string('prenom');
            $table->string('tel')->default('');
            $table->string('email')->unique();
            $table->timestamps();
        });
        Schema::connection('komptech_source')->create('inscriptions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('etudiant_id');
            $table->unsignedBigInteger('formation_id')->nullable();
            $table->string('month')->nullable();
            $table->string('year')->nullable();
            $table->timestamps();
        });

        Schema::connection('komptech_source')->create('formations', function (Blueprint $table): void {
            $table->id();
            $table->string('libelle');
        });

        $libelles = [2 => 'IATA/FUAAV Billetterie', 3 => 'IATA/FUAAV Billetterie (Niveau II)', 4 => 'IATA/FIATA Fret Aérien', 6 => 'Personnel Navigant commercial', 8 => 'Tarification Et Billetterie'];

        foreach ($libelles as $id => $libelle) {
            DB::connection('komptech_source')->table('formations')->insert(['id' => $id, 'libelle' => $libelle]);

            if ($id !== 4) {
                Formation::forceCreate(['IdForm' => $id, 'NomForm' => $libelle]);
            }
        }

        $source = DB::connection('komptech_source');
        $dates = ['created_at' => '2025-03-01 10:00:00', 'updated_at' => '2025-03-02 10:00:00'];
        $source->table('etudiants')->insert([
            ['id' => 1, 'nom' => 'Alpha', 'prenom' => 'Un', 'tel' => '', 'email' => 'alpha@example.test', ...$dates],
            ['id' => 2, 'nom' => 'Beta', 'prenom' => 'Deux', 'tel' => '0100000000', 'email' => 'beta@example.test', ...$dates],
            ['id' => 3, 'nom' => 'Gamma', 'prenom' => 'Trois', 'tel' => '', 'email' => 'GAMMA@example.test', ...$dates],
            ['id' => 4, 'nom' => 'Delta', 'prenom' => 'Quatre', 'tel' => '', 'email' => 'delta@example.test', ...$dates],
        ]);
        $source->table('inscriptions')->insert([
            ['etudiant_id' => 1, 'formation_id' => 6, 'month' => 'Décembre', 'year' => '2025', 'created_at' => '2025-01-01 00:00:00'],
            ['etudiant_id' => 1, 'formation_id' => 3, 'month' => 'AOÛT', 'year' => '2026', 'created_at' => '2026-06-01 00:00:00'],
            ['etudiant_id' => 2, 'formation_id' => 8, 'month' => 'FEVRIER', 'year' => '2025', 'created_at' => '2025-01-01 00:00:00'],
            ['etudiant_id' => 3, 'formation_id' => 2, 'month' => 'MARS', 'year' => '2026', 'created_at' => '2025-01-01 00:00:00'],
            ['etudiant_id' => 4, 'formation_id' => 4, 'month' => 'MARS', 'year' => '2026', 'created_at' => '2025-01-01 00:00:00'],
        ]);

        Etudiant::forceCreate(['nom' => 'Garde', 'prenom' => 'Moi', 'email' => 'gamma@example.test', 'password' => 'conserve']);
    }

    protected function tearDown(): void
    {
        DB::purge('komptech_source');
        @unlink($this->fichierSource);

        parent::tearDown();
    }

    public function test_dry_run_writes_nothing(): void
    {
        $this->artisan('cimat:importer-etudiants', ['--dry-run' => true])->expectsOutputToContain('Simulation')->assertSuccessful();

        $this->assertSame(1, Etudiant::count());
    }

    public function test_it_imports_with_the_latest_enrolment_mapped_formation_session_and_random_hashed_passwords(): void
    {
        $this->artisan('cimat:importer-etudiants')->assertSuccessful();

        $this->assertSame(3, Etudiant::count());

        $alpha = Etudiant::where('email', 'alpha@example.test')->sole();
        $this->assertSame(3, $alpha->formation_id);
        $this->assertSame('2026-08', $alpha->SessionInscription);
        $this->assertNull($alpha->tel);
        $this->assertSame('2025-03-01 10:00:00', $alpha->created_at->format('Y-m-d H:i:s'));
        $this->assertSame('administrateur', $alpha->user_type);

        $beta = Etudiant::where('email', 'beta@example.test')->sole();
        $this->assertSame(8, $beta->formation_id);
        $this->assertSame('2025-02', $beta->SessionInscription);
        $this->assertSame('0100000000', $beta->tel);

        $this->assertNotSame($alpha->password, $beta->password);
        $this->assertTrue(Hash::isHashed($alpha->password));
        $this->assertSame('conserve', Etudiant::where('email', 'gamma@example.test')->value('password'));
        $this->assertDatabaseMissing('etudiants', ['email' => 'delta@example.test']);
    }

    public function test_it_stops_when_a_cimat_formation_is_not_aligned_with_the_source(): void
    {
        Formation::where('IdForm', 3)->update(['NomForm' => 'Ancien nom']);

        $this->artisan('cimat:importer-etudiants')->expectsOutputToContain('cimat:aligner-formations')->assertFailed();

        $this->assertSame(1, Etudiant::count());
    }

    public function test_running_it_again_creates_no_duplicate(): void
    {
        $this->artisan('cimat:importer-etudiants')->assertSuccessful();
        $this->artisan('cimat:importer-etudiants')->assertSuccessful();

        $this->assertSame(3, Etudiant::count());
    }
}
