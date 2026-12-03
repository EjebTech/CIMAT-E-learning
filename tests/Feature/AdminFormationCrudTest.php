<?php

namespace Tests\Feature;

use App\Models\Formation;
use App\Models\Groupe;
use App\Models\Module;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminFormationCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_and_delete_a_formation(): void
    {
        $createResponse = $this->post(route('Administrateur.creer-formation'), [
            'NomForm' => 'Formation PNC',
            'DescForm' => 'Parcours PNC',
        ]);

        $createResponse->assertRedirect(route('Administrateur.formations'));
        $formation = Formation::where('NomForm', 'Formation PNC')->firstOrFail();
        $this->get(route('Administrateur.formations'))->assertOk()->assertSee('Formation PNC');

        $updateResponse = $this->post(route('Administrateur.modifier-formation', $formation), [
            'NomForm' => 'Formation PNC avancée',
            'DescForm' => 'Description actualisée',
        ]);

        $updateResponse->assertRedirect(route('Administrateur.formations'));
        $this->assertSame('Formation PNC avancée', $formation->refresh()->NomForm);

        $deleteResponse = $this->delete(route('Administrateur.supprimer-formation', $formation));

        $deleteResponse->assertRedirect(route('Administrateur.formations'));
        $this->assertModelMissing($formation);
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

    public function test_formation_cannot_be_deleted_while_the_pivot_has_a_row(): void
    {
        $formation = Formation::create(['NomForm' => 'Formation liée']);
        $module = Module::create(['NomMod' => 'Module associé']);
        DB::table('formation_module')->insert([
            'IdForm' => $formation->IdForm,
            'IdMod' => $module->IdMod,
        ]);

        $response = $this->delete(route('Administrateur.supprimer-formation', $formation));

        $response->assertRedirect(route('Administrateur.formations'))
            ->assertSessionHas('error');
        $this->assertModelExists($formation);
    }
}
