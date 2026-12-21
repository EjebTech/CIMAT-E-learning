<?php

namespace Tests\Feature;

use App\Models\Administrateur;
use App\Models\Etudiant;
use App\Models\Professeur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'secret-pass-1';

    public function test_each_role_logs_in_and_lands_on_its_own_dashboard(): void
    {
        $admin = $this->createAdmin('admin@example.test');
        $teacher = $this->createTeacher('prof@example.test');
        $student = $this->createStudent('etudiant@example.test');

        $this->post(route('connexion.envoyer'), ['email' => 'admin@example.test', 'password' => self::PASSWORD])
            ->assertRedirect(route('Administrateur.tableau-de-bord'));
        $this->assertAuthenticatedAs($admin, 'admin');

        $this->post(route('Deconnexion'));

        $this->post(route('connexion.envoyer'), ['email' => 'prof@example.test', 'password' => self::PASSWORD])
            ->assertRedirect(route('Professeur.tableau-de-bord', $teacher));
        $this->assertAuthenticatedAs($teacher, 'prof');

        $this->post(route('Deconnexion'));

        $this->post(route('connexion.envoyer'), ['email' => 'etudiant@example.test', 'password' => self::PASSWORD])
            ->assertRedirect(route('Etudiant.tableau-de-bord', $student));
        $this->assertAuthenticatedAs($student, 'etudiant');
    }

    public function test_the_session_is_regenerated_and_only_one_identity_stays_active(): void
    {
        $this->createAdmin('admin@example.test');
        $teacher = $this->createTeacher('prof@example.test');
        $this->actingAsTeacher($teacher);
        $before = session()->getId();

        $this->post(route('connexion.envoyer'), ['email' => 'admin@example.test', 'password' => self::PASSWORD]);

        $this->assertNotSame($before, session()->getId());
        $this->assertAuthenticated('admin');
        $this->assertGuest('prof');
        $this->assertGuest('etudiant');
    }

    public function test_the_same_email_in_several_tables_resolves_admin_then_teacher_then_student(): void
    {
        $this->createStudent('commun@example.test');
        $teacher = $this->createTeacher('commun@example.test');

        $this->post(route('connexion.envoyer'), ['email' => 'commun@example.test', 'password' => self::PASSWORD])
            ->assertRedirect(route('Professeur.tableau-de-bord', $teacher));

        $this->post(route('Deconnexion'));
        $this->createAdmin('commun@example.test');

        $this->post(route('connexion.envoyer'), ['email' => 'commun@example.test', 'password' => self::PASSWORD])
            ->assertRedirect(route('Administrateur.tableau-de-bord'));
    }

    public function test_a_failure_gives_the_same_generic_message_whether_or_not_the_email_exists(): void
    {
        $this->createStudent('etudiant@example.test');

        $unknown = $this->post(route('connexion.envoyer'), ['email' => 'inconnu@example.test', 'password' => 'nimporte'])
            ->assertSessionHasErrors(['email' => 'Identifiants incorrects.']);
        $wrongPassword = $this->post(route('connexion.envoyer'), ['email' => 'etudiant@example.test', 'password' => 'mauvais'])
            ->assertSessionHasErrors(['email' => 'Identifiants incorrects.']);

        $this->assertSame(session('errors')->get('email'), ['Identifiants incorrects.']);
        $this->assertGuest('etudiant');
        $unknown->assertRedirect();
        $wrongPassword->assertRedirect();
    }

    public function test_the_sixth_attempt_is_blocked_and_the_counter_resets_after_a_success(): void
    {
        $this->createStudent('etudiant@example.test');

        foreach (range(1, 5) as $attempt) {
            $this->post(route('connexion.envoyer'), ['email' => 'etudiant@example.test', 'password' => 'mauvais'])
                ->assertSessionHasErrors(['email' => 'Identifiants incorrects.']);
        }

        $this->post(route('connexion.envoyer'), ['email' => 'etudiant@example.test', 'password' => self::PASSWORD])
            ->assertSessionHasErrors('email');
        $this->assertStringStartsWith('Trop de tentatives. Réessayez dans ', session('errors')->first('email'));
        $this->assertGuest('etudiant');

        RateLimiter::clear('etudiant@example.test|127.0.0.1');
        foreach (range(1, 4) as $attempt) {
            $this->post(route('connexion.envoyer'), ['email' => 'etudiant@example.test', 'password' => 'mauvais']);
        }
        $this->post(route('connexion.envoyer'), ['email' => 'etudiant@example.test', 'password' => self::PASSWORD])->assertSessionHasNoErrors();
        $this->post(route('Deconnexion'));

        foreach (range(1, 4) as $attempt) {
            $this->post(route('connexion.envoyer'), ['email' => 'etudiant@example.test', 'password' => 'mauvais'])
                ->assertSessionHasErrors(['email' => 'Identifiants incorrects.']);
        }
    }

    public function test_the_remember_me_checkbox_stores_a_remember_token(): void
    {
        $student = $this->createStudent('etudiant@example.test');

        $this->post(route('connexion.envoyer'), ['email' => 'etudiant@example.test', 'password' => self::PASSWORD]);
        $this->assertNull($student->fresh()->remember_token);
        $this->post(route('Deconnexion'));

        $response = $this->post(route('connexion.envoyer'), ['email' => 'etudiant@example.test', 'password' => self::PASSWORD, 'remember' => '1']);

        $this->assertNotNull($student->fresh()->remember_token);
        $this->assertTrue(collect($response->headers->getCookies())->contains(fn ($cookie) => str_starts_with($cookie->getName(), 'remember_etudiant_')));
    }

    public function test_the_login_form_exposes_the_expected_fields(): void
    {
        $this->get(route('Connexion'))
            ->assertOk()
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="remember"', false)
            ->assertSee('id="togglePassword"', false)
            ->assertSee('CONNECTEZ-VOUS')
            ->assertSee('Bientôt disponible')
            ->assertSee('name="_token"', false);
    }

    public function test_logging_out_by_post_removes_access(): void
    {
        $student = $this->createStudent('etudiant@example.test');
        $this->post(route('connexion.envoyer'), ['email' => 'etudiant@example.test', 'password' => self::PASSWORD]);
        $this->get(route('Etudiant.tableau-de-bord', $student))->assertOk();

        $this->post(route('Deconnexion'))->assertRedirect(route('Connexion'))->assertSessionHas('success', 'Vous êtes déconnecté.');

        $this->assertGuest('etudiant');
        $this->get(route('Etudiant.tableau-de-bord', $student))->assertRedirect(route('Connexion'));
    }

    public function test_the_sidebars_log_out_through_a_post_form(): void
    {
        $student = $this->createStudent('etudiant@example.test');
        $teacher = $this->createTeacher('prof@example.test');
        $this->actingAsAdmin();
        $this->actingAsTeacher($teacher);
        $this->actingAsStudent($student);

        foreach ([route('Administrateur.tableau-de-bord'), route('Professeur.tableau-de-bord', $teacher), route('Etudiant.tableau-de-bord', $student)] as $url) {
            $this->get($url)->assertOk()->assertSee('action="'.route('Deconnexion').'"', false);
        }
    }

    public function test_guests_are_redirected_to_the_login_page_from_every_space(): void
    {
        $student = $this->createStudent('etudiant@example.test');
        $teacher = $this->createTeacher('prof@example.test');

        foreach ([route('Administrateur.tableau-de-bord'), route('Etudiant.resultats', $student), route('Professeur.groupes', $teacher)] as $url) {
            $this->get($url)->assertRedirect(route('Connexion'));
        }
    }

    public function test_a_logged_in_user_is_redirected_away_from_the_login_page(): void
    {
        $student = $this->createStudent('etudiant@example.test');
        $this->actingAsStudent($student);

        $this->get(route('Connexion'))->assertRedirect(route('Etudiant.tableau-de-bord', $student));
    }

    public function test_a_student_cannot_open_the_admin_or_teacher_spaces(): void
    {
        $student = $this->createStudent('etudiant@example.test');
        $teacher = $this->createTeacher('prof@example.test');
        $this->actingAsStudent($student);

        $this->get(route('Administrateur.tableau-de-bord'))
            ->assertRedirect(route('Etudiant.tableau-de-bord', $student))
            ->assertSessionHas('error');
        $this->get(route('Professeur.groupes', $teacher))->assertRedirect(route('Etudiant.tableau-de-bord', $student));
    }

    public function test_a_teacher_cannot_open_the_admin_or_student_spaces(): void
    {
        $student = $this->createStudent('etudiant@example.test');
        $teacher = $this->createTeacher('prof@example.test');
        $this->actingAsTeacher($teacher);

        $this->get(route('Administrateur.tableau-de-bord'))->assertRedirect(route('Professeur.tableau-de-bord', $teacher));
        $this->get(route('Etudiant.resultats', $student))->assertRedirect(route('Professeur.tableau-de-bord', $teacher));
    }

    public function test_an_account_cannot_open_the_space_of_another_account_of_the_same_role(): void
    {
        $first = $this->createStudent('premier@example.test');
        $second = $this->createStudent('second@example.test');
        $firstTeacher = $this->createTeacher('prof1@example.test');
        $secondTeacher = $this->createTeacher('prof2@example.test');
        $this->actingAsStudent($first);
        $this->actingAsTeacher($firstTeacher);

        $this->get(route('Etudiant.resultats', $second))->assertForbidden();
        $this->get(route('Etudiant.resultats', $first))->assertOk();
        $this->get(route('Professeur.groupes', $secondTeacher))->assertForbidden();
        $this->get(route('Professeur.groupes', $firstTeacher))->assertOk();
    }

    private function createAdmin(string $email): Administrateur
    {
        return Administrateur::create(['NomAdmin' => 'Admin', 'PrenomAdmin' => 'Test', 'EmailAdmin' => $email, 'MdpAdmin' => self::PASSWORD, 'RoleAdmin' => 'admin']);
    }

    private function createTeacher(string $email): Professeur
    {
        return Professeur::create(['NomProf' => 'Prof', 'PrenomProf' => 'Test', 'EmailProf' => $email, 'MdpProf' => Hash::make(self::PASSWORD)]);
    }

    private function createStudent(string $email): Etudiant
    {
        return Etudiant::create(['NomEtud' => 'Etudiant', 'PrenomEtud' => 'Test', 'EmailEtud' => $email, 'MdpEtud' => Hash::make(self::PASSWORD)]);
    }
}
