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
use Tests\TestCase;

class AdminStudentCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_student_with_a_hashed_password(): void
    {
        $formation = Formation::create(['NomForm' => 'PNC']);

        $response = $this->post(route('Administrateur.creer-etudiant'), [
            'NomEtud' => 'Koné',
            'PrenomEtud' => 'Aïcha',
            'EmailEtud' => 'aicha@example.test',
            'TelEtud' => '+22500000000',
            'IdForm' => $formation->IdForm,
            'SessionMois' => '01',
            'SessionAnnee' => '2026',
            'MdpEtud' => 'clear-password',
        ]);

        $response->assertRedirect(route('Administrateur.liste-etudiants'));
        $etudiant = Etudiant::where('EmailEtud', 'aicha@example.test')->firstOrFail();
        $this->assertNotSame('clear-password', $etudiant->MdpEtud);
        $this->assertTrue(Hash::check('clear-password', $etudiant->MdpEtud));

        $listResponse = $this->get(route('Administrateur.liste-etudiants'));
        $listResponse->assertOk()
            ->assertSee('Aïcha Koné')
            ->assertSee('PNC · Janvier 2026')
            ->assertDontSee('clear-password')
            ->assertDontSee($etudiant->MdpEtud);
    }

    public function test_student_is_created_with_a_formation_and_session_and_no_group(): void
    {
        $formation = Formation::create(['NomForm' => 'PNC']);

        $response = $this->post(route('Administrateur.creer-etudiant'), [
            'NomEtud' => 'Koné',
            'PrenomEtud' => 'Aïcha',
            'EmailEtud' => 'aicha@example.test',
            'IdForm' => $formation->IdForm,
            'SessionMois' => '01',
            'SessionAnnee' => '2026',
            'MdpEtud' => 'clear-password',
        ]);

        $response->assertRedirect(route('Administrateur.liste-etudiants'));
        $etudiant = Etudiant::where('EmailEtud', 'aicha@example.test')->firstOrFail();
        $this->assertSame($formation->IdForm, $etudiant->IdForm);
        $this->assertSame('2026-01', $etudiant->SessionInscription);
        $this->assertDatabaseCount('etudiant_groupe', 0);
    }

    public function test_student_can_keep_the_same_email_and_password_when_updated(): void
    {
        $etudiant = $this->createStudent('aicha@example.test', 'existing-password');

        $response = $this->post(route('Administrateur.modifier-etudiant', $etudiant), [
            'NomEtud' => 'Koné',
            'PrenomEtud' => 'Aïcha Marie',
            'EmailEtud' => 'aicha@example.test',
            'TelEtud' => null,
            ...$this->enrolment(),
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
            ...$this->enrolment(),
            'MdpEtud' => '',
        ]);

        $response->assertSessionHasErrors(['EmailEtud' => 'Cette adresse e-mail est déjà utilisée.']);
    }

    public function test_updating_a_student_does_not_change_their_group(): void
    {
        $etudiant = $this->createStudent('aicha@example.test');
        $group = $this->createGroup();
        $etudiant->groupes()->attach($group->IdGroupe, ['DateDebut' => '2026-01-15']);

        $response = $this->post(route('Administrateur.modifier-etudiant', $etudiant), [
            'NomEtud' => 'Koné',
            'PrenomEtud' => 'Aïcha',
            'EmailEtud' => 'aicha@example.test',
            ...$this->enrolment(),
        ]);

        $response->assertRedirect(route('Administrateur.liste-etudiants'));
        $this->assertSame('2026-03', $etudiant->refresh()->SessionInscription);
        $this->assertDatabaseHas('etudiant_groupe', [
            'MatEtud' => $etudiant->MatEtud,
            'IdGroupe' => $group->IdGroupe,
            'DateDebut' => '2026-01-15',
        ]);
    }

    public function test_student_requires_a_formation(): void
    {
        $response = $this->post(route('Administrateur.creer-etudiant'), [
            'NomEtud' => 'Koné',
            'PrenomEtud' => 'Aïcha',
            'EmailEtud' => 'aicha@example.test',
            'SessionMois' => '01',
            'SessionAnnee' => '2026',
            'MdpEtud' => 'clear-password',
        ]);

        $response->assertSessionHasErrors(['IdForm' => 'Veuillez sélectionner une formation.']);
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
            'NomEtud' => 'Koné',
            'PrenomEtud' => 'Aïcha',
            'EmailEtud' => 'aicha@example.test',
            'IdForm' => $formation->IdForm,
            'SessionMois' => $month,
            'SessionAnnee' => $year,
            'MdpEtud' => 'clear-password',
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
            'MatEtud' => $etudiant->MatEtud,
            'CodeEval' => $evaluation->CodeEval,
        ]);

        $response = $this->delete(route('Administrateur.supprimer-etudiant', $etudiant));

        $response->assertRedirect(route('Administrateur.liste-etudiants'))
            ->assertSessionHas('error');
        $this->assertModelExists($etudiant);
    }

    public function test_session_years_offered_start_at_the_current_year_for_five_years(): void
    {
        $this->travelTo('2026-06-15');

        $this->get(route('Administrateur.liste-etudiants'))
            ->assertOk()
            ->assertSee('<option value="2026"', false)
            ->assertSee('<option value="2030"', false)
            ->assertDontSee('<option value="2025"', false)
            ->assertDontSee('<option value="2031"', false);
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

    /**
     * @return array{IdForm: int, SessionMois: string, SessionAnnee: string}
     */
    private function enrolment(): array
    {
        return [
            'IdForm' => Formation::create(['NomForm' => 'PNC'])->IdForm,
            'SessionMois' => '03',
            'SessionAnnee' => '2026',
        ];
    }

    private function createGroup(): Groupe
    {
        $formation = Formation::create(['NomForm' => 'PNC']);

        return Groupe::create(['NomGroupe' => 'PNC 1', 'IdForm' => $formation->IdForm]);
    }
}
