<?php

namespace Tests\Feature;

use App\Models\Etudiant;
use App\Models\Formation;
use App\Models\Groupe;
use App\Models\Module;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ConnecteAdministrateur;
use Tests\TestCase;

class AdminFormationCrudTest extends TestCase
{
    use ConnecteAdministrateur;
    use RefreshDatabase;

    public function test_admin_can_create_update_and_delete_a_formation(): void
    {
        $safety = Module::create(['NomMod' => 'Sécurité cabine']);
        $service = Module::create(['NomMod' => 'Service à bord']);

        $createResponse = $this->post(route('Administrateur.creer-formation'), [
            'NomForm' => 'Formation PNC',
            'DescForm' => 'Parcours PNC',
            'Modules' => [$safety->IdMod],
        ]);

        $createResponse->assertRedirect(route('Administrateur.formations'));
        $formation = Formation::where('NomForm', 'Formation PNC')->firstOrFail();
        $this->assertSame([$safety->IdMod], $formation->modules()->pluck('modules.IdMod')->all());
        $this->get(route('Administrateur.formations'))
            ->assertOk()
            ->assertSee('Formation PNC')
            ->assertSee('Sécurité cabine')
            ->assertSee('data-modules="'.$safety->IdMod.'"', false);

        $updateResponse = $this->post(route('Administrateur.modifier-formation', $formation), [
            'NomForm' => 'Formation PNC avancée',
            'DescForm' => 'Description actualisée',
            'Modules' => [$service->IdMod],
        ]);

        $updateResponse->assertRedirect(route('Administrateur.formations'));
        $this->assertSame('Formation PNC avancée', $formation->refresh()->NomForm);
        $this->assertSame([$service->IdMod], $formation->modules()->pluck('modules.IdMod')->all());

        $deleteResponse = $this->delete(route('Administrateur.supprimer-formation', $formation));

        $deleteResponse->assertRedirect(route('Administrateur.formations'));
        $this->assertModelMissing($formation);
        $this->assertDatabaseCount('formation_module', 0);
        $this->assertModelExists($service);
    }

    public function test_formation_name_is_required_with_a_french_validation_message(): void
    {
        $response = $this->post(route('Administrateur.creer-formation'), [
            'DescForm' => 'Sans nom',
        ]);

        $response->assertSessionHasErrors(['NomForm' => 'Le nom de la formation est obligatoire.']);
        $this->assertDatabaseCount('formations', 0);
    }

    public function test_formation_cannot_be_deleted_while_groups_depend_on_it(): void
    {
        $formation = Formation::create(['NomForm' => 'Formation avec groupe']);
        Groupe::create([
            'NomGroupe' => 'Promotion 2026',
            'IdForm' => $formation->IdForm,
        ]);

        $response = $this->delete(route('Administrateur.supprimer-formation', $formation));

        $response->assertRedirect(route('Administrateur.formations'))
            ->assertSessionHas('error');
        $this->assertModelExists($formation);
    }

    public function test_formation_cannot_be_deleted_while_students_depend_on_it(): void
    {
        $formation = Formation::create(['NomForm' => 'Formation avec étudiant']);
        Etudiant::create([
            'NomEtud' => 'Koné',
            'PrenomEtud' => 'Aïcha',
            'EmailEtud' => 'aicha@example.test',
            'MdpEtud' => 'not-used-in-this-test',
            'IdForm' => $formation->IdForm,
        ]);

        $response = $this->delete(route('Administrateur.supprimer-formation', $formation));

        $response->assertRedirect(route('Administrateur.formations'))
            ->assertSessionHas('error');
        $this->assertModelExists($formation);
    }

    public function test_formation_cannot_be_created_without_a_module(): void
    {
        $response = $this->post(route('Administrateur.creer-formation'), [
            'NomForm' => 'Formation sans module',
        ]);

        $response->assertSessionHasErrors(['Modules' => 'Veuillez sélectionner au moins un module.']);
        $this->assertDatabaseCount('formations', 0);
    }

    public function test_formation_cannot_be_updated_without_a_module(): void
    {
        $formation = Formation::create(['NomForm' => 'Formation PNC']);
        $module = Module::create(['NomMod' => 'Module associé']);
        $formation->modules()->attach($module);

        $response = $this->post(route('Administrateur.modifier-formation', $formation), [
            'NomForm' => 'Nouveau nom',
            'Modules' => [],
        ]);

        $response->assertSessionHasErrors(['Modules' => 'Veuillez sélectionner au moins un module.']);
        $this->assertSame('Formation PNC', $formation->refresh()->NomForm);
        $this->assertSame([$module->IdMod], $formation->modules()->pluck('modules.IdMod')->all());
    }

    public function test_formation_rejects_an_unknown_module(): void
    {
        $response = $this->post(route('Administrateur.creer-formation'), [
            'NomForm' => 'Formation PNC',
            'Modules' => [999],
        ]);

        $response->assertSessionHasErrors(['Modules.0' => 'Un module sélectionné n’existe pas.']);
        $this->assertDatabaseCount('formations', 0);
    }
}
