<?php

namespace Tests\Feature;

use App\Models\Correction;
use App\Models\Etudiant;
use App\Models\Formation;
use App\Models\Groupe;
use App\Models\Rendu;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SupprimerEtudiantsEssaiCommandTest extends TestCase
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
            $table->string('email')->unique();
        });
    }

    protected function tearDown(): void
    {
        DB::purge('komptech_source');
        @unlink($this->fichierSource);

        parent::tearDown();
    }

    private function creerEtudiant(int $id, string $email): Etudiant
    {
        return Etudiant::forceCreate(['id' => $id, 'nom' => "Essai {$id}", 'prenom' => 'Test', 'email' => $email, 'password' => 'x']);
    }

    private function creerDonneesLiees(Etudiant $etudiant, Groupe $groupe): void
    {
        $rendu = Rendu::create(['FichierRendu' => 'rendus/a.pdf', 'MatEtud' => $etudiant->id, 'CodeEval' => 1]);
        Correction::create(['Note' => 12, 'CodeRendu' => $rendu->CodeRendu]);
        $groupe->etudiants()->attach($etudiant->id, ['DateDebut' => '2026-12-01']);
    }

    public function test_dry_run_writes_nothing_and_real_run_deletes_only_ids_1_to_34_with_their_data(): void
    {
        $formation = Formation::create(['NomForm' => 'PNC']);
        $groupe = Groupe::create(['NomGroupe' => 'G', 'IdForm' => $formation->IdForm]);
        $essai = $this->creerEtudiant(5, 'essai@example.test');
        $reel = $this->creerEtudiant(35, 'reel@example.test');
        $this->creerDonneesLiees($essai, $groupe);
        $this->creerDonneesLiees($reel, $groupe);

        $this->artisan('cimat:supprimer-etudiants-essai', ['--dry-run' => true])->expectsOutputToContain('Simulation')->assertSuccessful();

        $this->assertSame(2, Etudiant::count());
        $this->assertSame(2, Rendu::count());

        $this->artisan('cimat:supprimer-etudiants-essai')->assertSuccessful();

        $this->assertSame([35], Etudiant::pluck('id')->all());
        $this->assertSame(1, Rendu::count());
        $this->assertSame(1, Correction::count());
        $this->assertSame(1, DB::table('etudiant_groupe')->count());
        $this->assertSame(1, Groupe::count());
    }

    public function test_it_stops_when_an_email_exists_in_the_source(): void
    {
        $this->creerEtudiant(5, 'Commun@Example.test');
        DB::connection('komptech_source')->table('etudiants')->insert(['email' => 'commun@example.test']);

        $this->artisan('cimat:supprimer-etudiants-essai')->expectsOutputToContain('komptech_source')->assertFailed();

        $this->assertSame(1, Etudiant::count());
    }
}
