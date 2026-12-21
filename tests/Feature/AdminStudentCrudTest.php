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
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Concerns\ConnecteAdministrateur;
use Tests\TestCase;

class AdminStudentCrudTest extends TestCase
{
    use ConnecteAdministrateur;
    use RefreshDatabase;

    public function test_admin_can_create_a_student_with_a_hashed_password(): void
    {
        $formation = Formation::create(['NomForm' => 'PNC']);

        $response = $this->post(route('Administrateur.creer-etudiant'), [
            'nom' => 'Koné',
            'prenom' => 'Aïcha',
            'email' => 'aicha@example.test',
            'tel' => '+22500000000',
            'formation_id' => $formation->IdForm,
            'SessionMois' => '01',
            'SessionAnnee' => '2026',
            'password' => 'clear-password',
        ]);

        $response->assertRedirect(route('Administrateur.liste-etudiants'));
        $etudiant = Etudiant::where('email', 'aicha@example.test')->firstOrFail();
        $this->assertNotSame('clear-password', $etudiant->password);
        $this->assertTrue(Hash::check('clear-password', $etudiant->password));

        $listResponse = $this->get(route('Administrateur.liste-etudiants'));
        $listResponse->assertOk()
            ->assertSee('Aïcha Koné')
            ->assertSee('<td>PNC</td>', false)
            ->assertDontSee('Janvier 2026')
            ->assertDontSee('clear-password')
            ->assertDontSee($etudiant->password);
    }

    public function test_student_is_created_with_a_formation_and_session_and_no_group(): void
    {
        $formation = Formation::create(['NomForm' => 'PNC']);

        $response = $this->post(route('Administrateur.creer-etudiant'), [
            'nom' => 'Koné',
            'prenom' => 'Aïcha',
            'email' => 'aicha@example.test',
            'formation_id' => $formation->IdForm,
            'SessionMois' => '01',
            'SessionAnnee' => '2026',
            'password' => 'clear-password',
        ]);

        $response->assertRedirect(route('Administrateur.liste-etudiants'));
        $etudiant = Etudiant::where('email', 'aicha@example.test')->firstOrFail();
        $this->assertSame($formation->IdForm, $etudiant->formation_id);
        $this->assertSame('2026-01', $etudiant->SessionInscription);
        $this->assertDatabaseCount('etudiant_groupe', 0);
    }

    public function test_student_can_keep_the_same_email_and_password_when_updated(): void
    {
        $etudiant = $this->createStudent('aicha@example.test', 'existing-password');

        $response = $this->post(route('Administrateur.modifier-etudiant', $etudiant), [
            'nom' => 'Koné',
            'prenom' => 'Aïcha Marie',
            'email' => 'aicha@example.test',
            'tel' => null,
            ...$this->enrolment(),
            'password' => '',
        ]);

        $response->assertRedirect(route('Administrateur.liste-etudiants'));
        $etudiant->refresh();
        $this->assertSame('Aïcha Marie', $etudiant->prenom);
        $this->assertTrue(Hash::check('existing-password', $etudiant->password));
    }

    public function test_student_email_must_be_unique(): void
    {
        $this->createStudent('one@example.test');
        $duplicate = $this->createStudent('two@example.test');

        $response = $this->post(route('Administrateur.modifier-etudiant', $duplicate), [
            'nom' => 'Koné',
            'prenom' => 'Aïcha',
            'email' => 'one@example.test',
            ...$this->enrolment(),
            'password' => '',
        ]);

        $response->assertSessionHasErrors(['email' => 'Cette adresse e-mail est déjà utilisée.']);
    }

    public function test_updating_a_student_does_not_change_their_group(): void
    {
        $etudiant = $this->createStudent('aicha@example.test');
        $group = $this->createGroup();
        $etudiant->groupes()->attach($group->IdGroupe, ['DateDebut' => '2026-01-15']);

        $response = $this->post(route('Administrateur.modifier-etudiant', $etudiant), [
            'nom' => 'Koné',
            'prenom' => 'Aïcha',
            'email' => 'aicha@example.test',
            ...$this->enrolment(),
        ]);

        $response->assertRedirect(route('Administrateur.liste-etudiants'));
        $this->assertSame('2026-03', $etudiant->refresh()->SessionInscription);
        $this->assertDatabaseHas('etudiant_groupe', [
            'MatEtud' => $etudiant->id,
            'IdGroupe' => $group->IdGroupe,
            'DateDebut' => '2026-01-15',
        ]);
    }

    public function test_student_requires_a_formation(): void
    {
        $response = $this->post(route('Administrateur.creer-etudiant'), [
            'nom' => 'Koné',
            'prenom' => 'Aïcha',
            'email' => 'aicha@example.test',
            'SessionMois' => '01',
            'SessionAnnee' => '2026',
            'password' => 'clear-password',
        ]);

        $response->assertSessionHasErrors(['formation_id' => 'Veuillez sélectionner une formation.']);
        $this->assertDatabaseCount('etudiants', 0);
    }

    #[TestWith(['13', '2026'])]
    #[TestWith(['1', '2026'])]
    #[TestWith(['01', '26'])]
    #[TestWith(['', ''])]
    public function test_student_session_must_be_a_valid_month_and_year(string $month, string $year): void
    {
        $formation = Formation::create(['NomForm' => 'PNC']);

        $response = $this->post(route('Administrateur.creer-etudiant'), [
            'nom' => 'Koné',
            'prenom' => 'Aïcha',
            'email' => 'aicha@example.test',
            'formation_id' => $formation->IdForm,
            'SessionMois' => $month,
            'SessionAnnee' => $year,
            'password' => 'clear-password',
        ]);

        $response->assertSessionHasErrors([
            'SessionInscription' => 'La session d’inscription est invalide : choisissez un mois et une année.',
        ]);
        $this->assertDatabaseCount('etudiants', 0);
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
            'IdMod' => $course->IdMod,
            'MatProf' => $professeur->MatProf,
        ]);
        Rendu::create([
            'FichierRendu' => 'rendus/copied.pdf',
            'MatEtud' => $etudiant->id,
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
            'nom' => 'Koné',
            'prenom' => 'Aïcha',
            'email' => $email,
            'password' => Hash::make($password),
        ]);
    }

    /**
     * @return array{formation_id: int, SessionMois: string, SessionAnnee: string}
     */
    private function enrolment(): array
    {
        return [
            'formation_id' => Formation::create(['NomForm' => 'PNC'])->IdForm,
            'SessionMois' => '03',
            'SessionAnnee' => '2026',
        ];
    }

    public function test_the_edit_form_exposes_and_keeps_a_session_year_in_the_past(): void
    {
        $formation = Formation::create(['NomForm' => 'PNC']);
        $etudiant = Etudiant::create(['nom' => 'Aka', 'prenom' => 'Aicha', 'email' => 'aicha@example.test', 'password' => 'secret1234', 'formation_id' => $formation->IdForm, 'SessionInscription' => '2025-09']);

        $this->get(route('Administrateur.liste-etudiants'))
            ->assertOk()
            ->assertSee('data-session-year="2025"', false)
            ->assertSee('data-session-month="09"', false);

        $this->post(route('Administrateur.modifier-etudiant', $etudiant), [
            'nom' => 'Akaa',
            'prenom' => 'Aicha',
            'email' => 'aicha@example.test',
            'formation_id' => $formation->IdForm,
            'SessionMois' => '09',
            'SessionAnnee' => '2025',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Akaa', $etudiant->fresh()->nom);
        $this->assertSame('2025-09', $etudiant->fresh()->SessionInscription);
    }

    private function createGroup(): Groupe
    {
        $formation = Formation::create(['NomForm' => 'PNC']);

        return Groupe::create(['NomGroupe' => 'PNC 1', 'IdForm' => $formation->IdForm]);
    }
}
