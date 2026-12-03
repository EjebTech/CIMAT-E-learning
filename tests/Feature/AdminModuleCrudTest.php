<?php

namespace Tests\Feature;

use App\Models\Formation;
use App\Models\Module;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminModuleCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_the_dedicated_module_list_from_the_formations_page(): void
    {
        Formation::create([
            'NameFormation' => 'Formation PNC',
            'DescFormation' => 'Parcours PNC',
        ]);

        $formationsResponse = $this->get(route('Admin.programs'));

        $formationsResponse->assertOk()
            ->assertSee(route('Admin.modules'), false)
            ->assertSee('Créer une formation')
            ->assertDontSee('aria-label="Sections des formations"', false);

        $modulesResponse = $this->get(route('Admin.modules'));

        $modulesResponse->assertOk()
            ->assertSee('Retour aux formations')
            ->assertSee('Créer un module')
            ->assertDontSee('aria-label="Sections des formations"', false);
    }

    public function test_admin_can_create_update_and_delete_a_module_in_the_formation_section(): void
    {
        $formation = Formation::create([
            'NameFormation' => 'Formation PNC',
            'DescFormation' => 'Parcours PNC',
        ]);

        $createResponse = $this->post(route('Admin.create-module'), [
            'FNameMod' => 'Sécurité cabine',
            'DescMod' => 'Procédures de sécurité.',
            'DurationMod' => '20 heures',
            'IdFormation' => $formation->IdFormation,
        ]);

        $createResponse->assertRedirect(route('Admin.modules'));
        $module = Module::where('FNameMod', 'Sécurité cabine')->firstOrFail();
        $this->assertDatabaseHas('modules', [
            'IdMod' => $module->IdMod,
            'IdFormation' => $formation->IdFormation,
        ]);

        $indexResponse = $this->get(route('Admin.modules'));
        $indexResponse->assertOk()
            ->assertSee('Sécurité cabine')
            ->assertSee('Formation PNC');

        $updateResponse = $this->post(route('Admin.update-module', $module), [
            'FNameMod' => 'Sécurité avancée',
            'DescMod' => 'Description actualisée.',
            'DurationMod' => '24 heures',
            'IdFormation' => $formation->IdFormation,
        ]);

        $updateResponse->assertRedirect(route('Admin.modules'));
        $this->assertSame('Sécurité avancée', $module->refresh()->FNameMod);

        $deleteResponse = $this->delete(route('Admin.delete-module', $module));

        $deleteResponse->assertRedirect(route('Admin.modules'));
        $this->assertModelMissing($module);
    }

    public function test_module_requires_an_existing_formation(): void
    {
        $response = $this->post(route('Admin.create-module'), [
            'FNameMod' => 'Module sans formation',
            'DescMod' => 'Description.',
            'DurationMod' => '10 heures',
            'IdFormation' => 999,
        ]);

        $response->assertInvalid(['IdFormation']);
        $this->assertDatabaseMissing('modules', ['FNameMod' => 'Module sans formation']);
    }

    public function test_formation_cannot_be_deleted_while_it_has_modules(): void
    {
        $formation = Formation::create([
            'NameFormation' => 'Formation avec module',
            'DescFormation' => 'Parcours',
        ]);
        $module = Module::create([
            'FNameMod' => 'Module rattaché',
            'DescMod' => 'Description.',
            'DurationMod' => '10 heures',
            'IdFormation' => $formation->IdFormation,
        ]);

        $response = $this->delete(route('Admin.delete-program', $formation));

        $response->assertRedirect(route('Admin.modules'))
            ->assertSessionHas('error');
        $this->assertModelExists($formation);
        $this->assertModelExists($module);
    }
}
