<?php

namespace Tests\Feature;

use App\Models\Cours;
use App\Models\Formation;
use App\Models\Groupe;
use App\Models\Module;
use App\Models\Professeur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\ConnecteAdministrateur;
use Tests\TestCase;

class AdminTeacherCrudTest extends TestCase
{
    use ConnecteAdministrateur;
    use RefreshDatabase;

    public function test_admin_can_create_a_professor_with_a_hashed_password(): void
    {
        $response = $this->post(route('Administrateur.creer-professeur'), [
            'NomProf' => 'Diallo',
            'PrenomProf' => 'Awa',
            'EmailProf' => 'awa@example.test',
            'TelProf' => '+22500000000',
            'IdMod' => $this->createModule()->IdMod,
            'MdpProf' => 'clear-password',
        ]);

        $response->assertRedirect(route('Administrateur.liste-professeurs'));
        $professeur = Professeur::where('EmailProf', 'awa@example.test')->firstOrFail();
        $this->assertNotSame('clear-password', $professeur->MdpProf);
        $this->assertTrue(Hash::check('clear-password', $professeur->MdpProf));
        $this->assertDatabaseCount('groupe_professeur', 0);

        $listResponse = $this->get(route('Administrateur.liste-professeurs'));
        $listResponse->assertOk()
            ->assertSee('Awa Diallo')
            ->assertDontSee('clear-password')
            ->assertDontSee($professeur->MdpProf);
    }

    public function test_professor_can_keep_the_same_email_and_password_when_updated(): void
    {
        $professeur = $this->createProfessor('awa@example.test', 'existing-password');

        $response = $this->post(route('Administrateur.modifier-professeur', $professeur), [
            'NomProf' => 'Diallo',
            'PrenomProf' => 'Awa Marie',
            'EmailProf' => 'awa@example.test',
            'TelProf' => null,
            'IdMod' => $this->createModule()->IdMod,
            'MdpProf' => '',
        ]);

        $response->assertRedirect(route('Administrateur.liste-professeurs'));
        $professeur->refresh();
        $this->assertSame('Awa Marie', $professeur->PrenomProf);
        $this->assertTrue(Hash::check('existing-password', $professeur->MdpProf));
        $this->assertDatabaseCount('groupe_professeur', 0);
    }

    public function test_professor_email_must_be_unique(): void
    {
        $this->createProfessor('one@example.test');
        $duplicate = $this->createProfessor('two@example.test');

        $response = $this->post(route('Administrateur.modifier-professeur', $duplicate), [
            'NomProf' => 'Diallo',
            'PrenomProf' => 'Awa',
            'EmailProf' => 'one@example.test',
            'IdMod' => $this->createModule()->IdMod,
            'MdpProf' => '',
        ]);

        $response->assertSessionHasErrors(['EmailProf' => 'Cette adresse e-mail est déjà utilisée.']);
    }

    public function test_professor_cannot_be_deleted_while_assigned_to_a_course(): void
    {
        $professeur = $this->createProfessor('awa@example.test');
        $module = Module::create(['NomMod' => 'Sécurité']);
        Cours::create([
            'TitreCours' => 'Cours lié',
            'TypeCours' => 'pdf',
            'IdMod' => $module->IdMod,
            'MatProf' => $professeur->MatProf,
        ]);

        $response = $this->delete(route('Administrateur.supprimer-professeur', $professeur));

        $response->assertRedirect(route('Administrateur.liste-professeurs'))
            ->assertSessionHas('error');
        $this->assertModelExists($professeur);
    }

    public function test_professor_cannot_be_deleted_while_assigned_to_a_group(): void
    {
        $professeur = $this->createProfessor('awa@example.test');
        $this->createGroup()->professeurs()->attach($professeur->MatProf);

        $response = $this->delete(route('Administrateur.supprimer-professeur', $professeur));

        $response->assertRedirect(route('Administrateur.liste-professeurs'))
            ->assertSessionHas('error', 'Ce professeur est encore affecté à un ou plusieurs groupes. Retirez-le d’abord depuis la section Groupes.');
        $this->assertModelExists($professeur);
        $this->assertDatabaseCount('groupe_professeur', 1);
    }

    private function createProfessor(string $email, string $password = 'existing-password'): Professeur
    {
        return Professeur::create([
            'NomProf' => 'Diallo',
            'PrenomProf' => 'Awa',
            'EmailProf' => $email,
            'MdpProf' => Hash::make($password),
        ]);
    }

    private function createModule(): Module
    {
        return Module::create(['NomMod' => 'Anglais']);
    }

    private function createGroup(): Groupe
    {
        $formation = Formation::create(['NomForm' => 'PNC']);

        return Groupe::create(['NomGroupe' => 'Groupe '.Groupe::count(), 'IdForm' => $formation->IdForm]);
    }
}
