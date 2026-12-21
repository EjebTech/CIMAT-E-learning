<?php

namespace Tests\Feature;

use App\Models\Cours;
use App\Models\Evaluation;
use App\Models\Module;
use App\Models\Professeur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ConnecteAdministrateur;
use Tests\TestCase;

class AdminModuleCrudTest extends TestCase
{
    use ConnecteAdministrateur;
    use RefreshDatabase;

    public function test_admin_can_open_the_dedicated_module_list_from_the_admin_menu(): void
    {
        $formationsResponse = $this->get(route('Administrateur.formations'));

        $formationsResponse->assertOk()
            ->assertSee(route('Administrateur.modules'), false)
            ->assertSee('Modules');

        $modulesResponse = $this->get(route('Administrateur.modules'));

        $modulesResponse->assertOk()
            ->assertSee('Catalogue des modules')
            ->assertSee('Créer un module');
    }

    public function test_admin_can_create_update_and_delete_a_module(): void
    {
        $createResponse = $this->post(route('Administrateur.creer-module'), [
            'NomMod' => 'Sécurité cabine',
        ]);

        $createResponse->assertRedirect(route('Administrateur.modules'));
        $module = Module::where('NomMod', 'Sécurité cabine')->firstOrFail();
        $this->assertDatabaseHas('modules', [
            'IdMod' => $module->IdMod,
            'NomMod' => 'Sécurité cabine',
        ]);

        $this->get(route('Administrateur.modules'))->assertOk()->assertSee('Sécurité cabine');

        $updateResponse = $this->post(route('Administrateur.modifier-module', $module), [
            'NomMod' => 'Sécurité avancée',
        ]);

        $updateResponse->assertRedirect(route('Administrateur.modules'));
        $this->assertSame('Sécurité avancée', $module->refresh()->NomMod);

        $deleteResponse = $this->delete(route('Administrateur.supprimer-module', $module));

        $deleteResponse->assertRedirect(route('Administrateur.modules'));
        $this->assertModelMissing($module);
    }

    public function test_module_name_is_required(): void
    {
        $response = $this->post(route('Administrateur.creer-module'), []);

        $response->assertSessionHasErrors(['NomMod' => 'Le nom du module est obligatoire.']);
        $this->assertDatabaseCount('modules', 0);
    }

    public function test_module_cannot_be_deleted_while_it_has_courses(): void
    {
        $module = Module::create(['NomMod' => 'Module utilisé']);
        $professeur = Professeur::create([
            'NomProf' => 'Diallo',
            'PrenomProf' => 'Awa',
            'EmailProf' => 'awa@example.test',
            'MdpProf' => 'password',
        ]);
        Cours::create([
            'TitreCours' => 'Cours lié',
            'TypeCours' => 'pdf',
            'IdMod' => $module->IdMod,
            'MatProf' => $professeur->MatProf,
        ]);

        $response = $this->delete(route('Administrateur.supprimer-module', $module));

        $response->assertRedirect(route('Administrateur.modules'))
            ->assertSessionHas('error');
        $this->assertModelExists($module);

        $page = $this->followingRedirects()->delete(route('Administrateur.supprimer-module', $module));

        $page->assertSee('Impossible de supprimer ce module : des cours, des évaluations ou des formations y sont associés.');
        $this->assertSame(1, substr_count($page->getContent(), 'class="session_alert"'));
    }

    public function test_module_with_evaluations_cannot_be_deleted(): void
    {
        $evaluation = Evaluation::factory()->create();

        $response = $this->delete(route('Administrateur.supprimer-module', $evaluation->module));

        $response->assertRedirect(route('Administrateur.modules'))
            ->assertSessionHas('error');
        $this->assertModelExists($evaluation->module);
    }
}
