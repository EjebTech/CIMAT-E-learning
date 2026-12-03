<?php

namespace Tests\Feature;

use App\Models\Formation;
use App\Models\Groupe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminGroupCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_and_delete_a_group(): void
    {
        $formation = Formation::create(['NomForm' => 'Formation PNC']);
        $createResponse = $this->post(route('Administrateur.creer-groupe'), [
            'NomGroupe' => 'Promotion 2026',
            'DescGroupe' => 'Groupe du matin',
            'IdForm' => $formation->IdForm,
        ]);

        $createResponse->assertRedirect(route('Administrateur.groupes'));
        $group = Groupe::where('NomGroupe', 'Promotion 2026')->firstOrFail();
        $this->assertDatabaseHas('groupes', [
            'IdGroupe' => $group->IdGroupe,
            'IdForm' => $formation->IdForm,
        ]);

        $indexResponse = $this->get(route('Administrateur.groupes'));
        $indexResponse->assertOk()
            ->assertSee('Formation : '.$formation->IdForm)
            ->assertSee('Formation PNC');

        $updateResponse = $this->put(route('Administrateur.modifier-groupe', $group), [
            'NomGroupe' => 'Promotion 2026 modifiée',
            'DescGroupe' => null,
            'IdForm' => $formation->IdForm,
        ]);

        $updateResponse->assertRedirect(route('Administrateur.groupes'));
        $this->assertSame('Promotion 2026 modifiée', $group->refresh()->NomGroupe);

        $deleteResponse = $this->delete(route('Administrateur.supprimer-groupe', $group));

        $deleteResponse->assertRedirect(route('Administrateur.groupes'));
        $this->assertModelMissing($group);
    }

    public function test_group_requires_an_existing_formation(): void
    {
        $response = $this->post(route('Administrateur.creer-groupe'), [
            'NomGroupe' => 'Groupe invalide',
            'IdForm' => 999,
        ]);

        $response->assertSessionHasErrors(['IdForm' => 'La formation sélectionnée n’existe pas.']);
        $this->assertDatabaseMissing('groupes', ['NomGroupe' => 'Groupe invalide']);
    }

    public function test_group_cannot_be_deleted_while_students_are_assigned(): void
    {
        $formation = Formation::create(['NomForm' => 'Formation PNC']);
        $group = Groupe::create([
            'NomGroupe' => 'Groupe affecté',
            'IdForm' => $formation->IdForm,
        ]);
        DB::table('etudiant_groupe')->insert([
            'MatEtud' => 123,
            'IdGroupe' => $group->IdGroupe,
            'DateDebut' => today()->toDateString(),
            'DateFin' => null,
        ]);

        $response = $this->delete(route('Administrateur.supprimer-groupe', $group));

        $response->assertRedirect(route('Administrateur.groupes'))
            ->assertSessionHas('error');
        $this->assertModelExists($group);
    }
}
