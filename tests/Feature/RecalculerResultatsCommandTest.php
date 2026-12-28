<?php

namespace Tests\Feature;

use App\Models\Correction;
use App\Models\Etudiant;
use App\Models\Evaluation;
use App\Models\Formation;
use App\Models\Groupe;
use App\Models\Module;
use App\Models\Professeur;
use App\Models\Rendu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecalculerResultatsCommandTest extends TestCase
{
    use RefreshDatabase;

    private Groupe $termine;

    private Groupe $actif;

    private Etudiant $alice;

    protected function setUp(): void
    {
        parent::setUp();

        $english = Module::create(['NomMod' => 'Anglais']);
        $pnc = Module::create(['NomMod' => 'PNC']);
        $formation = Formation::create(['NomForm' => 'Personnel Navigant']);
        $teacher = Professeur::create(['NomProf' => 'Durand', 'PrenomProf' => 'Paul', 'EmailProf' => 'paul@example.test', 'MdpProf' => 'secret123', 'IdMod' => $english->IdMod]);
        $this->alice = Etudiant::forceCreate(['nom' => 'Koné', 'prenom' => 'Aïcha', 'email' => 'alice@example.test', 'password' => 'x', 'formation_id' => $formation->IdForm, 'SessionInscription' => '2026-12']);

        $this->termine = Groupe::create(['NomGroupe' => 'Fini', 'IdForm' => $formation->IdForm, 'SessionInscription' => '2026-12']);
        $this->termine->forceFill(['TermineLe' => now()])->save();
        $this->actif = Groupe::create(['NomGroupe' => 'Actif', 'IdForm' => $formation->IdForm, 'SessionInscription' => '2026-12']);

        foreach ([$this->termine, $this->actif] as $groupe) {
            $groupe->etudiants()->attach($this->alice->id, ['DateDebut' => '2026-09-01', 'Moyenne' => 5, 'Resultat' => 'echoue']);

            foreach ([[$english, 10], [$english, 10], [$english, 10], [$pnc, 18]] as [$module, $note]) {
                $evaluation = Evaluation::create(['TitreEval' => 'E', 'TypeEval' => 'devoir', 'IdMod' => $module->IdMod, 'MatProf' => $teacher->MatProf, 'IdGroupe' => $groupe->IdGroupe, 'DateEcheance' => now()->subDay()]);
                $rendu = Rendu::create(['FichierRendu' => 'rendus/a.pdf', 'MatEtud' => $this->alice->id, 'CodeEval' => $evaluation->CodeEval]);
                Correction::create(['Note' => $note, 'CodeRendu' => $rendu->CodeRendu, 'MatProf' => $teacher->MatProf]);
            }
        }
    }

    public function test_dry_run_lists_before_and_after_without_writing(): void
    {
        $this->artisan('cimat:recalculer-resultats', ['--dry-run' => true])
            ->expectsOutputToContain('Simulation')
            ->expectsOutputToContain('14,00')
            ->assertSuccessful();

        $pivot = $this->termine->etudiants()->first()->pivot;
        $this->assertEquals(5, $pivot->Moyenne);
        $this->assertSame('echoue', $pivot->Resultat);
    }

    public function test_it_recalculates_finished_groups_only(): void
    {
        $this->artisan('cimat:recalculer-resultats')->expectsOutputToContain('1 ligne(s) modifiée(s)')->assertSuccessful();

        $pivot = $this->termine->etudiants()->first()->pivot;
        $this->assertEquals(14, $pivot->Moyenne);
        $this->assertSame('reussi', $pivot->Resultat);
        $this->assertEquals(5, $this->actif->etudiants()->first()->pivot->Moyenne);

        $this->artisan('cimat:recalculer-resultats')->expectsOutputToContain('0 ligne(s) modifiée(s), 1 inchangée(s)')->assertSuccessful();
    }
}
