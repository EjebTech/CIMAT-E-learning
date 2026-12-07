<?php

namespace Tests\Feature;

use App\Models\Cours;
use App\Models\Etudiant;
use App\Models\Evaluation;
use App\Models\Formation;
use App\Models\Groupe;
use App\Models\Module;
use App\Models\Professeur;
use App\Models\Rendu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminStudentCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_student_with_a_hashed_password(): void
    {
        $response = $this->post(route('Administrateur.creer-etudiant'), [
            'NomEtud' => 'Koné',
            'PrenomEtud' => 'Aïcha',
            'EmailEtud' => 'aicha@example.test',
            'TelEtud' => '+22500000000',
            'IdGroupe' => $this->createGroup()->IdGroupe,
            'MdpEtud' => 'clear-password',
        ]);

        $response->assertRedirect(route('Administrateur.liste-etudiants'));
        $etudiant = Etudiant::where('EmailEtud', 'aicha@example.test')->firstOrFail();
        $this->assertNotSame('clear-password', $etudiant->MdpEtud);
        $this->assertTrue(Hash::check('clear-password', $etudiant->MdpEtud));

        $listResponse = $this->get(route('Administrateur.liste-etudiants'));
        $listResponse->assertOk()
            ->assertSee('Aïcha Koné')
            ->assertDontSee('clear-password')
            ->assertDontSee($etudiant->MdpEtud);
    }

    public function test_student_can_keep_the_same_email_and_password_when_updated(): void
    {
        $etudiant = $this->createStudent('aicha@example.test', 'existing-password');

        $response = $this->post(route('Administrateur.modifier-etudiant', $etudiant), [
            'NomEtud' => 'Koné',
            'PrenomEtud' => 'Aïcha Marie',
            'EmailEtud' => 'aicha@example.test',
            'TelEtud' => null,
            'IdGroupe' => $this->createGroup()->IdGroupe,
            'MdpEtud' => '',
        ]);

        $response->assertRedirect(route('Administrateur.liste-etudiants'));
        $etudiant->refresh();
        $this->assertSame('Aïcha Marie', $etudiant->PrenomEtud);
        $this->assertTrue(Hash::check('existing-password', $etudiant->MdpEtud));
    }

    public function test_student_email_must_be_unique(): void
    {
        $this->createStudent('one@example.test');
        $duplicate = $this->createStudent('two@example.test');

        $response = $this->post(route('Administrateur.modifier-etudiant', $duplicate), [
            'NomEtud' => 'Koné',
            'PrenomEtud' => 'Aïcha',
            'EmailEtud' => 'one@example.test',
            'IdGroupe' => $this->createGroup()->IdGroupe,
            'MdpEtud' => '',
        ]);

        $response->assertSessionHasErrors(['EmailEtud' => 'Cette adresse e-mail est déjà utilisée.']);
    }

    public function test_student_cannot_be_deleted_while_a_rendu_exists(): void
    {
        $etudiant = $this->createStudent('aicha@example.test');
        $module = Module::create(['NomMod' => 'Sécurité']);
        $professeur = Professeur::create([
            'NomProf' => 'Diallo',
            'PrenomProf' => 'Awa',
            'EmailProf' => 'awa@example.test',
            'MdpProf' => 'password',
        ]);
        $course = Cours::create([
            'TitreCours' => 'Cours',
            'TypeCours' => 'pdf',
            'IdMod' => $module->IdMod,
            'MatProf' => $professeur->MatProf,
        ]);
        $evaluation = Evaluation::create([
            'TitreEval' => 'Évaluation',
            'TypeEval' => 'Examen',
            'NoteMaxEval' => 20,
            'IdCours' => $course->IdCours,
            'MatProf' => $professeur->MatProf,
        ]);
        Rendu::create([
            'FichierRendu' => 'rendus/copied.pdf',
            'MatEtud' => $etudiant->MatEtud,
            'CodeEval' => $evaluation->CodeEval,
        ]);

        $response = $this->delete(route('Administrateur.supprimer-etudiant', $etudiant));

        $response->assertRedirect(route('Administrateur.liste-etudiants'))
            ->assertSessionHas('error');
        $this->assertModelExists($etudiant);
    }

    private function createStudent(string $email, string $password = 'existing-password'): Etudiant
    {
        return Etudiant::create([
            'NomEtud' => 'Koné',
            'PrenomEtud' => 'Aïcha',
            'EmailEtud' => $email,
            'MdpEtud' => Hash::make($password),
        ]);
    }

    private function createGroup(): Groupe
    {
        $formation = Formation::create(['NomForm' => 'PNC']);

        return Groupe::create(['NomGroupe' => 'PNC 1', 'IdForm' => $formation->IdForm]);
    }
}
