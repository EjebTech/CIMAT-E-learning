<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ImporterAdministrateursCommandTest extends TestCase
{
    use RefreshDatabase;

    private string $fichierSource;

    private string $hash;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fichierSource = tempnam(sys_get_temp_dir(), 'source');
        config(['database.connections.komptech_source' => ['driver' => 'sqlite', 'database' => $this->fichierSource, 'prefix' => '', 'foreign_key_constraints' => false]]);

        Schema::connection('komptech_source')->create('admins', function (Blueprint $table): void {
            $table->id();
            $table->string('nom');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('numero')->default('');
            $table->string('password')->nullable();
            $table->string('role')->default('admin');
            $table->boolean('actif')->default(false);
            $table->string('token_invitation')->nullable();
            $table->timestamps();
        });

        $this->hash = Hash::make('un-secret-de-test');

        $source = DB::connection('komptech_source')->table('admins');
        $source->insert([
            ['id' => 7, 'nom' => 'DURAND MARIE CLAIRE', 'email' => 'marie@example.test', 'numero' => '', 'password' => $this->hash, 'role' => 'super_admin', 'actif' => 1, 'token_invitation' => 'abc', 'email_verified_at' => now()],
            ['id' => 8, 'nom' => 'INACTIF PAUL', 'email' => 'paul@example.test', 'numero' => '', 'password' => $this->hash, 'role' => 'admin', 'actif' => 0, 'token_invitation' => null, 'email_verified_at' => null],
            ['id' => 9, 'nom' => 'EXISTANT JEAN', 'email' => 'JEAN@example.test', 'numero' => '0100000000', 'password' => $this->hash, 'role' => 'admin', 'actif' => 1, 'token_invitation' => null, 'email_verified_at' => null],
        ]);

        DB::table('admins')->insert(['nom' => 'Garde', 'prenom' => 'Jean', 'email' => 'jean@example.test', 'password' => 'conserve', 'role' => 'admin']);
    }

    protected function tearDown(): void
    {
        DB::purge('komptech_source');
        @unlink($this->fichierSource);

        parent::tearDown();
    }

    public function test_dry_run_writes_nothing(): void
    {
        $this->artisan('cimat:importer-admins', ['--dry-run' => true])
            ->expectsOutputToContain('Simulation')
            ->assertSuccessful();

        $this->assertSame(1, DB::table('admins')->count());
    }

    public function test_it_imports_active_new_accounts_with_the_confirmed_split_and_the_hash_untouched(): void
    {
        $this->artisan('cimat:importer-admins')
            ->expectsConfirmation('« DURAND MARIE CLAIRE » : nom « Durand », prénom « Marie Claire ». Valider cette séparation ?', 'no')
            ->expectsQuestion('Nom de famille pour « DURAND MARIE CLAIRE »', 'Durand Dupont')
            ->expectsQuestion('Prénom pour « DURAND MARIE CLAIRE »', 'Claire')
            ->assertSuccessful();

        $this->assertSame(2, DB::table('admins')->count());

        $compte = DB::table('admins')->where('email', 'marie@example.test')->first();
        $this->assertSame('Durand Dupont', $compte->nom);
        $this->assertSame('Claire', $compte->prenom);
        $this->assertSame('super_admin', $compte->role);
        $this->assertNull($compte->numero);
        $this->assertSame('administrateur', $compte->user_type);
        $this->assertSame($this->hash, $compte->password);
        $this->assertNotEquals(7, $compte->id);
        $this->assertDatabaseMissing('admins', ['email' => 'paul@example.test']);
        $this->assertDatabaseHas('admins', ['email' => 'jean@example.test', 'nom' => 'Garde', 'password' => 'conserve']);
    }

    public function test_running_it_again_creates_no_duplicate(): void
    {
        $this->artisan('cimat:importer-admins')->expectsConfirmation('« DURAND MARIE CLAIRE » : nom « Durand », prénom « Marie Claire ». Valider cette séparation ?', 'yes')->assertSuccessful();
        $this->artisan('cimat:importer-admins')->assertSuccessful();

        $this->assertSame(2, DB::table('admins')->count());
    }
}
