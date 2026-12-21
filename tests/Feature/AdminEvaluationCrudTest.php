<?php

namespace Tests\Feature;

use App\Models\Evaluation;
use App\Models\Formation;
use App\Models\Groupe;
use App\Models\Module;
use App\Models\Professeur;
use App\Models\Rendu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\ConnecteAdministrateur;
use Tests\TestCase;

class AdminEvaluationCrudTest extends TestCase
{
    use ConnecteAdministrateur;
    use RefreshDatabase;

    public function test_admin_can_list_evaluations(): void
    {
        Evaluation::factory()->create(['TitreEval' => 'Évaluation de sécurité']);

        $response = $this->get(route('Administrateur.liste-evaluations'));

        $response->assertOk()
            ->assertSee('Évaluation de sécurité')
            ->assertSee('Gestion des évaluations');
    }

    public function test_admin_can_create_an_evaluation_with_an_attachment(): void
    {
        Storage::fake('public');
        [$module, $professeur] = $this->createModuleAndProfessor();

        $response = $this->post(route('Administrateur.creer-evaluation'), [
            'TitreEval' => 'Évaluation de sécurité',
            'TypeEval' => 'devoir',
            'Instructions' => 'Répondre aux questions.',
            'DateEcheance' => now()->addWeek()->format('Y-m-d\TH:i'),
            'IdMod' => $module->IdMod,
            'MatProf' => $professeur->MatProf,
            'IdGroupe' => $this->createGroup($module, $professeur)->IdGroupe,
            'FichierEval' => UploadedFile::fake()->create('sujet.pdf', 100, 'application/pdf'),
        ]);

        $response->assertRedirect(route('Administrateur.liste-evaluations'));
        $evaluation = Evaluation::where('TitreEval', 'Évaluation de sécurité')->firstOrFail();
        $this->assertDatabaseHas('evaluations', [
            'CodeEval' => $evaluation->CodeEval,
            'TypeEval' => 'devoir',
            'IdMod' => $module->IdMod,
            'MatProf' => $professeur->MatProf,
        ]);
        Storage::disk('public')->assertExists($evaluation->FichierEval);
    }

    public function test_admin_can_update_and_delete_an_evaluation_file(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('evaluations/old.pdf', 'old file');
        [$module, $professeur] = $this->createModuleAndProfessor();
        $evaluation = Evaluation::create([
            'TitreEval' => 'Ancien titre',
            'TypeEval' => 'exercice',
            'FichierEval' => 'evaluations/old.pdf',
            'IdMod' => $module->IdMod,
            'MatProf' => $professeur->MatProf,
        ]);

        $response = $this->put(route('Administrateur.modifier-evaluation', $evaluation), [
            'TitreEval' => 'Nouveau titre',
            'TypeEval' => 'devoir',
            'IdMod' => $module->IdMod,
            'MatProf' => $professeur->MatProf,
            'IdGroupe' => $this->createGroup($module, $professeur)->IdGroupe,
            'FichierEval' => UploadedFile::fake()->create('nouveau-sujet.pdf', 100, 'application/pdf'),
        ]);

        $response->assertRedirect(route('Administrateur.liste-evaluations'));
        $evaluation->refresh();
        $this->assertSame('Nouveau titre', $evaluation->TitreEval);
        Storage::disk('public')->assertMissing('evaluations/old.pdf');
        Storage::disk('public')->assertExists($evaluation->FichierEval);

        $deleteResponse = $this->delete(route('Administrateur.supprimer-evaluation', $evaluation));

        $deleteResponse->assertRedirect(route('Administrateur.liste-evaluations'));
        $this->assertModelMissing($evaluation);
        Storage::disk('public')->assertMissing($evaluation->FichierEval);
    }

    public function test_evaluation_cannot_be_deleted_while_it_has_rendus(): void
    {
        [$module, $professeur] = $this->createModuleAndProfessor();
        $evaluation = Evaluation::create([
            'TitreEval' => 'Évaluation avec rendu',
            'TypeEval' => 'devoir',
            'IdMod' => $module->IdMod,
            'MatProf' => $professeur->MatProf,
        ]);
        Rendu::create([
            'FichierRendu' => 'rendus/copied.pdf',
            'MatEtud' => 100,
            'CodeEval' => $evaluation->CodeEval,
        ]);

        $response = $this->delete(route('Administrateur.supprimer-evaluation', $evaluation));

        $response->assertRedirect(route('Administrateur.liste-evaluations'))
            ->assertSessionHas('error');
        $this->assertModelExists($evaluation);
    }

    public function test_admin_cannot_assign_a_professor_who_does_not_teach_in_the_group(): void
    {
        [$module, $professeur] = $this->createModuleAndProfessor();
        $group = $this->createGroup($module, $professeur);
        $group->professeurs()->detach();

        $response = $this->post(route('Administrateur.creer-evaluation'), [
            'TitreEval' => 'Évaluation refusée',
            'TypeEval' => 'devoir',
            'IdGroupe' => $group->IdGroupe,
            'MatProf' => $professeur->MatProf,
        ]);

        $response->assertSessionHasErrors(['MatProf' => 'Ce professeur n’est affecté à aucun module dans ce groupe.']);
        $this->assertDatabaseCount('evaluations', 0);
    }

    public function test_the_module_is_the_one_the_professor_teaches_in_the_group(): void
    {
        [$module, $professeur] = $this->createModuleAndProfessor();
        $group = $this->createGroup($module, $professeur);
        $page = $this->get(route('Administrateur.liste-evaluations'))->assertDontSee('name="IdMod"', false);

        $this->post(route('Administrateur.creer-evaluation'), [
            'TitreEval' => 'Sans choisir le module',
            'TypeEval' => 'devoir',
            'DateEcheance' => now()->addWeek()->format('Y-m-d\TH:i'),
            'IdGroupe' => $group->IdGroupe,
            'MatProf' => $professeur->MatProf,
            'IdMod' => Module::create(['NomMod' => 'Service'])->IdMod,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('evaluations', ['TitreEval' => 'Sans choisir le module', 'IdMod' => $module->IdMod]);
    }

    public function test_evaluation_form_offers_the_formation_modules_and_their_professor(): void
    {
        [$module, $professeur] = $this->createModuleAndProfessor();
        $group = $this->createGroup($module, $professeur);
        $group->formation->modules()->attach($module->IdMod);

        $response = $this->get(route('Administrateur.liste-evaluations'));

        $response->assertOk()
            ->assertViewHas('evaluationChoices', [
                $group->IdGroupe => [[
                    'id' => $module->IdMod,
                    'name' => 'Sécurité',
                    'professors' => [['id' => $professeur->MatProf, 'name' => 'Awa Diallo']],
                ]],
            ]);
    }

    /**
     * @return array{0: Module, 1: Professeur}
     */
    private function createModuleAndProfessor(): array
    {
        $module = Module::create(['NomMod' => 'Sécurité']);
        $professeur = Professeur::create([
            'NomProf' => 'Diallo',
            'PrenomProf' => 'Awa',
            'EmailProf' => 'awa@example.test',
            'MdpProf' => 'password',
        ]);

        return [$module, $professeur];
    }

    private function createGroup(Module $module, Professeur $professeur): Groupe
    {
        $formation = Formation::create(['NomForm' => 'PNC']);
        $group = Groupe::create(['NomGroupe' => 'Groupe '.Groupe::count(), 'IdForm' => $formation->IdForm]);
        $group->professeurs()->attach($professeur->MatProf, ['IdMod' => $module->IdMod]);

        return $group;
    }
}
