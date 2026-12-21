<?php

namespace Tests\Feature;

use App\Models\Administrateur;
use App\Models\Etudiant;
use App\Models\Evaluation;
use App\Models\Formation;
use App\Models\Groupe;
use App\Models\Professeur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\ConnecteAdministrateur;
use Tests\TestCase;

class ConnectedIdentityTest extends TestCase
{
    use ConnecteAdministrateur;
    use RefreshDatabase;

    private const PASSWORD = 'mot-de-passe-actuel';

    public function test_a_record_created_by_a_teacher_stores_the_teacher_as_author(): void
    {
        $teacher = $this->createTeacher('prof@example.test');
        $this->actingAsTeacher($teacher);

        $evaluation = $this->createEvaluation();

        $this->assertSame('professeur', $evaluation->fresh()->user_type);
        $this->assertSame($teacher->MatProf, $evaluation->fresh()->user_id);
        $this->assertTrue($evaluation->fresh()->auteur->is($teacher));
    }

    public function test_a_record_created_by_the_administrator_stores_the_administrator_as_author(): void
    {
        $admin = $this->actingAsAdmin();

        $evaluation = $this->createEvaluation();

        $this->assertSame('administrateur', $evaluation->fresh()->user_type);
        $this->assertSame($admin->MatAdmin, $evaluation->fresh()->user_id);
        $this->assertTrue($evaluation->fresh()->auteur->is($admin));
    }

    public function test_a_student_is_recorded_as_author_of_what_they_create(): void
    {
        $student = $this->createStudent('etudiant@example.test');
        $this->actingAsStudent($student);

        $evaluation = $this->createEvaluation();

        $this->assertSame('etudiant', $evaluation->fresh()->user_type);
        $this->assertSame($student->MatEtud, $evaluation->fresh()->user_id);
    }

    public function test_an_update_by_another_user_replaces_the_author(): void
    {
        $teacher = $this->createTeacher('prof@example.test');
        $this->actingAsTeacher($teacher);
        $evaluation = $this->createEvaluation();

        $admin = $this->actingAsAdmin();
        $evaluation->update(['TitreEval' => 'Modifié par l’administrateur']);

        $this->assertSame('administrateur', $evaluation->fresh()->user_type);
        $this->assertSame($admin->MatAdmin, $evaluation->fresh()->user_id);
    }

    public function test_without_a_connected_user_the_default_author_is_kept(): void
    {
        $evaluation = $this->createEvaluation();

        $this->assertSame('administrateur', $evaluation->fresh()->user_type);
        $this->assertSame(1, $evaluation->fresh()->user_id);
    }

    public function test_the_admin_header_shows_the_connected_administrator(): void
    {
        $admin = Administrateur::create(['NomAdmin' => 'Konan', 'PrenomAdmin' => 'Fatou', 'EmailAdmin' => 'fatou@example.test', 'MdpAdmin' => self::PASSWORD, 'RoleAdmin' => 'super_admin']);
        $this->actingAsAdmin($admin);

        $this->get(route('Administrateur.tableau-de-bord'))
            ->assertOk()
            ->assertSeeInOrder(['admin_profile_avatar', 'FK', 'Fatou Konan (Super Admin)'])
            ->assertDontSee('Direction CIMAT');
    }

    public function test_the_admin_header_shows_name_and_role_for_each_role(): void
    {
        $super = Administrateur::create(['NomAdmin' => 'Koné', 'PrenomAdmin' => 'Awa', 'EmailAdmin' => 'awa@example.test', 'MdpAdmin' => self::PASSWORD, 'RoleAdmin' => 'super_admin']);
        $simple = Administrateur::create(['NomAdmin' => 'Yao', 'PrenomAdmin' => 'Marc', 'EmailAdmin' => 'marc@example.test', 'MdpAdmin' => self::PASSWORD, 'RoleAdmin' => 'admin']);

        $this->actingAsAdmin($super);
        $this->get(route('Administrateur.tableau-de-bord'))->assertOk()
            ->assertSee('Awa Koné (Super Admin)')
            ->assertSeeInOrder(['admin_profile_avatar', 'AK'])
            ->assertSee('awa@example.test');

        $this->actingAsAdmin($simple);
        $this->get(route('Administrateur.tableau-de-bord'))->assertOk()
            ->assertSee('Marc Yao (Admin)')
            ->assertSeeInOrder(['admin_profile_avatar', 'MY'])
            ->assertDontSee('Marc Yao (Super Admin)');
        $this->assertSame('Admin', $simple->libelleRole());
        $this->assertSame('Marc Yao (Admin)', $simple->nomAffiche());
        $this->assertSame('MY', $simple->initiales());
    }

    public function test_the_header_follows_changes_to_the_name_and_role(): void
    {
        $other = Administrateur::create(['NomAdmin' => 'Autre', 'PrenomAdmin' => 'Super', 'EmailAdmin' => 'autre@example.test', 'MdpAdmin' => self::PASSWORD, 'RoleAdmin' => 'super_admin']);
        $admin = Administrateur::create(['NomAdmin' => 'Yao', 'PrenomAdmin' => 'Marc', 'EmailAdmin' => 'marc@example.test', 'MdpAdmin' => self::PASSWORD, 'RoleAdmin' => 'admin']);
        $this->actingAsAdmin($other);

        $this->put(route('Administrateur.modifier-administrateur', $admin), ['NomAdmin' => 'Traoré', 'PrenomAdmin' => 'Ibrahim', 'EmailAdmin' => 'marc@example.test', 'RoleAdmin' => 'super_admin'])
            ->assertSessionHasNoErrors();

        $this->actingAsAdmin($admin->fresh());
        $this->get(route('Administrateur.tableau-de-bord'))->assertOk()
            ->assertSee('Ibrahim Traoré (Super Admin)')
            ->assertSeeInOrder(['admin_profile_avatar', 'IT'])
            ->assertDontSee('Marc Yao');
    }

    public function test_the_header_truncates_long_names_with_an_ellipsis_in_the_stylesheet(): void
    {
        $admin = Administrateur::create(['NomAdmin' => str_repeat('Nom', 20), 'PrenomAdmin' => 'Awa', 'EmailAdmin' => 'awa@example.test', 'MdpAdmin' => self::PASSWORD, 'RoleAdmin' => 'admin']);
        $this->actingAsAdmin($admin);

        $this->get(route('Administrateur.tableau-de-bord'))->assertOk()->assertSee($admin->nomAffiche().'"', false);
        $this->assertStringContainsString('text-overflow: ellipsis', file_get_contents(public_path('Elements/style_admin.css')));
    }

    public function test_no_view_contains_the_hardcoded_direction_label(): void
    {
        $matches = collect(File::allFiles(resource_path('views')))
            ->filter(fn ($file) => str_contains(file_get_contents($file->getPathname()), 'Direction CIMAT'));

        $this->assertCount(0, $matches);
    }

    public function test_the_teacher_header_shows_the_connected_teacher(): void
    {
        $teacher = $this->createTeacher('prof@example.test');
        $this->actingAsTeacher($teacher);

        $this->get('/Teacher/Visioconferences')->assertOk()->assertSee('Ali Koné')->assertDontSee('Edmond Barou')->assertDontSee('Direction CIMAT');
    }

    public function test_the_last_login_is_recorded_and_shown_in_the_administrators_list(): void
    {
        $admin = Administrateur::create(['NomAdmin' => 'Konan', 'PrenomAdmin' => 'Fatou', 'EmailAdmin' => 'fatou@example.test', 'MdpAdmin' => self::PASSWORD, 'RoleAdmin' => 'super_admin']);
        Administrateur::create(['NomAdmin' => 'Yao', 'PrenomAdmin' => 'Marc', 'EmailAdmin' => 'marc@example.test', 'MdpAdmin' => self::PASSWORD, 'RoleAdmin' => 'admin']);
        $this->travelTo('2026-12-21 14:35:00');

        $this->post(route('connexion.envoyer'), ['email' => 'fatou@example.test', 'password' => self::PASSWORD])->assertRedirect(route('Administrateur.tableau-de-bord'));

        $this->assertNotNull($admin->fresh()->DerniereConnexion);
        $this->get(route('Administrateur.liste-administrateurs'))
            ->assertOk()
            ->assertSee('21/12/2026 à 14:35')
            ->assertSee('jamais connecté');
    }

    public function test_the_last_login_of_a_student_is_recorded(): void
    {
        $student = $this->createStudent('etudiant@example.test');

        $this->post(route('connexion.envoyer'), ['email' => 'etudiant@example.test', 'password' => self::PASSWORD]);

        $this->assertNotNull($student->fresh()->DerniereConnexion);
    }

    public function test_a_student_changes_the_password_only_with_the_correct_current_one(): void
    {
        $student = $this->createStudent('etudiant@example.test');
        $this->actingAsStudent($student);
        $payload = ['PrenomEtud' => 'Jean', 'NomEtud' => 'Dupont', 'EmailEtud' => 'etudiant@example.test', 'MdpEtud' => 'nouveau-secret', 'MdpEtud_confirmation' => 'nouveau-secret'];

        $this->put('/Student/Profile', [...$payload, 'current_password' => 'incorrect'])
            ->assertSessionHasErrors(['current_password' => 'Le mot de passe actuel est incorrect.']);
        $this->put('/Student/Profile', $payload)
            ->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check(self::PASSWORD, $student->fresh()->MdpEtud));

        $this->put('/Student/Profile', [...$payload, 'current_password' => self::PASSWORD, 'MdpEtud_confirmation' => 'autre'])
            ->assertSessionHasErrors('MdpEtud');

        $this->put('/Student/Profile', [...$payload, 'current_password' => self::PASSWORD])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('nouveau-secret', $student->fresh()->MdpEtud));
        $this->assertAuthenticatedAs($student->fresh(), 'etudiant');
    }

    public function test_a_teacher_changes_the_password_only_with_the_correct_current_one(): void
    {
        $teacher = $this->createTeacher('prof@example.test');
        $this->actingAsTeacher($teacher);
        $payload = ['PrenomProf' => 'Ali', 'NomProf' => 'Koné', 'EmailProf' => 'prof@example.test', 'MdpProf' => 'nouveau-secret', 'MdpProf_confirmation' => 'nouveau-secret'];

        $this->put('/Teacher/Profil', [...$payload, 'current_password' => 'incorrect'])
            ->assertSessionHasErrors(['current_password' => 'Le mot de passe actuel est incorrect.']);
        $this->assertTrue(Hash::check(self::PASSWORD, $teacher->fresh()->MdpProf));

        $this->put('/Teacher/Profil', [...$payload, 'current_password' => self::PASSWORD])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('nouveau-secret', $teacher->fresh()->MdpProf));
    }

    public function test_a_profile_without_a_new_password_does_not_ask_for_the_current_one_and_the_email_stays_unique_per_table(): void
    {
        $student = $this->createStudent('etudiant@example.test');
        $this->createStudent('autre@example.test');
        $this->actingAsStudent($student);
        $payload = ['PrenomEtud' => 'Jean', 'NomEtud' => 'Dupont', 'EmailEtud' => 'etudiant@example.test'];

        $this->put('/Student/Profile', $payload)->assertSessionHasNoErrors();
        $this->put('/Student/Profile', [...$payload, 'EmailEtud' => 'autre@example.test'])->assertSessionHasErrors('EmailEtud');
        $this->createTeacher('prof@example.test');
        $this->put('/Student/Profile', [...$payload, 'EmailEtud' => 'prof@example.test'])->assertSessionHasNoErrors();
    }

    public function test_an_administrator_changing_their_own_password_must_give_the_current_one(): void
    {
        $admin = Administrateur::create(['NomAdmin' => 'Konan', 'PrenomAdmin' => 'Fatou', 'EmailAdmin' => 'fatou@example.test', 'MdpAdmin' => self::PASSWORD, 'RoleAdmin' => 'super_admin']);
        $this->actingAsAdmin($admin);
        $payload = ['NomAdmin' => 'Konan', 'PrenomAdmin' => 'Fatou', 'EmailAdmin' => 'fatou@example.test', 'RoleAdmin' => 'super_admin', 'MdpAdmin' => 'nouveau-secret'];
        $url = route('Administrateur.modifier-administrateur', $admin);

        $this->put($url, $payload)->assertSessionHasErrors('current_password');
        $this->put($url, [...$payload, 'current_password' => 'incorrect'])->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check(self::PASSWORD, $admin->fresh()->MdpAdmin));

        $this->put($url, [...$payload, 'current_password' => self::PASSWORD])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('nouveau-secret', $admin->fresh()->MdpAdmin));
    }

    public function test_an_administrator_cannot_delete_their_own_account_and_the_last_super_administrator_is_protected(): void
    {
        $admin = Administrateur::create(['NomAdmin' => 'Konan', 'PrenomAdmin' => 'Fatou', 'EmailAdmin' => 'fatou@example.test', 'MdpAdmin' => self::PASSWORD, 'RoleAdmin' => 'admin']);
        $super = Administrateur::create(['NomAdmin' => 'Yao', 'PrenomAdmin' => 'Marc', 'EmailAdmin' => 'marc@example.test', 'MdpAdmin' => self::PASSWORD, 'RoleAdmin' => 'super_admin']);
        $this->actingAsAdmin($admin);

        $this->delete(route('Administrateur.supprimer-administrateur', $admin))->assertSessionHas('error', 'Vous ne pouvez pas supprimer votre propre compte.');
        $this->delete(route('Administrateur.supprimer-administrateur', $super))->assertSessionHas('error', 'Impossible de supprimer le dernier super administrateur.');

        $this->assertModelExists($admin);
        $this->assertModelExists($super);
        $this->assertSame($admin->MatAdmin, Auth::guard('admin')->id());
    }

    private function createTeacher(string $email): Professeur
    {
        return Professeur::create(['NomProf' => 'Koné', 'PrenomProf' => 'Ali', 'EmailProf' => $email, 'MdpProf' => Hash::make(self::PASSWORD)]);
    }

    private function createStudent(string $email): Etudiant
    {
        return Etudiant::create(['NomEtud' => 'Dupont', 'PrenomEtud' => 'Jean', 'EmailEtud' => $email, 'MdpEtud' => Hash::make(self::PASSWORD)]);
    }

    private function createEvaluation(): Evaluation
    {
        $group = Groupe::create(['NomGroupe' => 'PNC '.uniqid(), 'IdForm' => Formation::create(['NomForm' => 'F'.uniqid()])->IdForm, 'SessionInscription' => '2026-12']);

        return Evaluation::create(['TitreEval' => 'Devoir', 'TypeEval' => 'devoir', 'MatProf' => 1, 'IdGroupe' => $group->IdGroupe]);
    }
}
