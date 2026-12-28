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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\ConnecteAdministrateur;
use Tests\TestCase;

class TeacherSpaceTest extends TestCase
{
    use ConnecteAdministrateur;
    use RefreshDatabase;

    public function test_every_teacher_page_can_be_opened(): void
    {
        [$teacher] = $this->createContext();

        $pages = ['tableau-de-bord', 'evaluations', 'cours-et-ressources', 'groupes', 'visioconference', 'profil'];

        $this->actingAsTeacher($teacher);

        foreach ($pages as $page) {
            $this->get(route("Professeur.{$page}"))->assertOk();
        }
    }

    public function test_course_created_by_admin_appears_in_the_space_of_the_chosen_teacher_only(): void
    {
        [$teacher, $otherTeacher, , $module] = $this->createContext();

        $this->post(route('Administrateur.creer-cours'), [
            'TitreCours' => 'Sécurité cabine',
            'TypeCours' => 'pdf',
            'Groupes' => $teacher->groupes()->pluck('groupes.IdGroupe')->all(),
            'IdMod' => $module->IdMod,
            'MatProf' => $teacher->MatProf,
        ])->assertRedirect(route('Administrateur.cours'));

        $this->get($this->teacherSpace($teacher, '/Cours-et-ressources'))
            ->assertOk()
            ->assertSee('Sécurité cabine');

        $this->get($this->teacherSpace($otherTeacher, '/Cours-et-ressources'))
            ->assertOk()
            ->assertDontSee('Sécurité cabine');
    }

    public function test_evaluation_created_by_admin_appears_in_the_space_of_the_chosen_teacher(): void
    {
        [$teacher, , $group, $module] = $this->createContext();
        $course = $this->createCourse($teacher, $module);

        $this->post(route('Administrateur.creer-evaluation'), [
            'TitreEval' => 'Devoir sur les issues de secours',
            'TypeEval' => 'devoir',
            'DateEcheance' => now()->addWeek()->format('Y-m-d\TH:i'),
            'IdMod' => $course->IdMod,
            'MatProf' => $teacher->MatProf,
            'IdGroupe' => $group->IdGroupe,
        ])->assertRedirect(route('Administrateur.liste-evaluations'));

        $this->get($this->teacherSpace($teacher, '/Devoirs-et-evaluations'))
            ->assertOk()
            ->assertSee('Devoir sur les issues de secours');
    }

    public function test_admin_tables_show_the_names_of_related_records(): void
    {
        [$teacher, , , $module] = $this->createContext();
        $course = $this->createCourse($teacher, $module);
        $this->createEvaluation($teacher, $course);

        $this->get(route('Administrateur.cours'))->assertSee('Sécurité')->assertSee('Awa Diallo');
        $this->get(route('Administrateur.liste-evaluations'))->assertSee('Sécurité')->assertSee('Awa Diallo');
    }

    public function test_unknown_teacher_identifier_returns_not_found(): void
    {
        $this->get('/Teacher/999')->assertNotFound();
    }

    public function test_every_teacher_page_renders_for_a_teacher(): void
    {
        [$teacher, , , $module] = $this->createContext();
        $course = $this->createCourse($teacher, $module);
        $evaluation = $this->createEvaluation($teacher, $course);
        $this->createSubmission($evaluation, $teacher->groupes()->first());
        $teacher->groupes()->first()->update(['SessionInscription' => now()->format('Y-m')]);

        foreach (['', '/Devoirs-et-evaluations', '/Travaux-rendus', '/Cours-et-ressources', '/Mes-groupes', '/Profil'] as $path) {
            $this->get($this->teacherSpace($teacher, "{$path}"))->assertOk();
        }

        $this->get($this->teacherSpace($teacher, '/Mes-groupes'))->assertSee('Jean Dupont');
        $this->get($this->teacherSpace($teacher, '/Travaux-rendus'))->assertSee('Jean Dupont');
    }

    public function test_teacher_lists_do_not_show_student_matricules(): void
    {
        [$teacher, , $group, $module] = $this->createContext();
        $group->update(['SessionInscription' => now()->format('Y-m')]);
        $submission = $this->createSubmission($this->createEvaluation($teacher, $this->createCourse($teacher, $module)), $group);
        $submission->etudiant->forceFill(['id' => 987654])->save();
        $group->etudiants()->attach(987654, ['DateDebut' => now()->toDateString()]);
        $submission->update(['MatEtud' => 987654]);

        foreach (['Mes-groupes', 'Travaux-rendus'] as $page) {
            $this->get($this->teacherSpace($teacher, "/{$page}"))
                ->assertOk()
                ->assertSeeText('Jean Dupont')
                ->assertDontSeeText('987654')
                ->assertDontSeeText('Matricule');
        }
    }

    public function test_only_started_unfinished_groups_with_a_start_month_are_under_responsibility(): void
    {
        Carbon::setTestNow('2026-12-13');
        [$teacher, , $group, $module] = $this->createContext();
        $group->update(['NomGroupe' => 'Promo Décembre', 'SessionInscription' => '2026-12']);

        foreach (['Promo Novembre' => '2026-11', 'Promo sans session' => null] as $name => $session) {
            Groupe::create(['NomGroupe' => $name, 'IdForm' => $group->IdForm, 'SessionInscription' => $session])
                ->professeurs()->attach($teacher->MatProf, ['IdMod' => $module->IdMod]);
        }

        $this->actingAsTeacher($teacher);

        foreach ([route('Professeur.tableau-de-bord'), route('Professeur.groupes')] as $url) {
            $response = $this->get($url)->assertOk();
            $this->assertSame(['Promo Décembre', 'Promo Novembre'], $response->viewData('groupes')->pluck('NomGroupe')->sort()->values()->all());
        }
    }

    public function test_teacher_dashboard_no_longer_shows_recent_submissions_and_resources(): void
    {
        [$teacher] = $this->createContext();

        $this->actingAsTeacher($teacher);
        $response = $this->get(route('Professeur.tableau-de-bord'));

        $response->assertOk()
            ->assertSeeInOrder(['Planning de la journée', 'Statistiques', 'Groupes sous responsabilité'])
            ->assertDontSee('Projets Récents')
            ->assertDontSee('Supports de Cours')
            ->assertViewMissing('recentSubmissions')
            ->assertViewMissing('recentCourses');
    }

    public function test_teacher_pages_only_count_current_group_members(): void
    {
        [$teacher, , $group, $module] = $this->createContext();
        $rendu = $this->createSubmission($this->createEvaluation($teacher, $this->createCourse($teacher, $module)), $group);
        $group->etudiants()->updateExistingPivot($rendu->MatEtud, ['DateFin' => now()->toDateString()]);
        $group->update(['SessionInscription' => now()->format('Y-m')]);

        $dashboard = $this->get($this->teacherSpace($teacher));
        $groupsPage = $this->get($this->teacherSpace($teacher, '/Mes-groupes'));

        $dashboard->assertOk()->assertViewHas('effectif', 0);
        $this->assertSame(0, $dashboard->viewData('groupes')->first()->etudiants_count);
        $groupsPage->assertOk();
        $this->assertCount(0, $groupsPage->viewData('students'));
    }

    public function test_teacher_can_create_and_delete_own_course(): void
    {
        Storage::fake('public');
        [$teacher, , , $module] = $this->createContext();

        $this->post($this->teacherSpace($teacher, '/Cours-et-ressources'), [
            'TitreCours' => 'Premiers secours',
            'Groupes' => $teacher->groupes()->pluck('groupes.IdGroupe')->all(),
            'TypeCours' => 'pdf',
            'IdMod' => $module->IdMod,
            'MatProf' => 9999,
            'FichierCours' => UploadedFile::fake()->create('secours.pdf', 100, 'application/pdf'),
        ])->assertRedirect($this->teacherSpace($teacher, '/Cours-et-ressources'));

        $course = Cours::where('TitreCours', 'Premiers secours')->firstOrFail();
        $this->assertSame($teacher->MatProf, $course->MatProf);
        Storage::disk('public')->assertExists($course->FichierCours);

        $this->delete($this->teacherSpace($teacher, "/Cours-et-ressources/{$course->IdCours}"))->assertRedirect();
        $this->assertModelMissing($course);
    }

    public function test_pdf_course_requires_a_file_and_the_pdf_form_has_no_link_field(): void
    {
        [$teacher, , , $module] = $this->createContext();

        $page = $this->get($this->teacherSpace($teacher, '/Cours-et-ressources'))->getContent();
        $pdfModal = substr($page, strpos($page, 'id="pdfCourseModal"'), strpos($page, 'id="videoCourseModal"') - strpos($page, 'id="pdfCourseModal"'));
        $this->assertStringNotContainsString('name="UrlCours"', $pdfModal);
        $this->assertStringContainsString('name="UrlCours"', substr($page, strpos($page, 'id="videoCourseModal"')));

        $this->post($this->teacherSpace($teacher, '/Cours-et-ressources'), [
            'TitreCours' => 'Sans fichier',
            'TypeCours' => 'pdf',
            'IdMod' => $module->IdMod,
        ])->assertSessionHasErrors('FichierCours');
    }

    public function test_teacher_can_update_own_course_and_evaluation_but_not_those_of_others(): void
    {
        [$teacher, $otherTeacher, , $module] = $this->createContext();
        $course = $this->createCourse($teacher, $module);
        $evaluation = $this->createEvaluation($teacher, $course);
        $foreignCourse = $this->createCourse($otherTeacher, $module);

        $this->put($this->teacherSpace($teacher, "/Cours-et-ressources/{$course->IdCours}"), [
            'TitreCours' => 'Titre modifié',
            'Groupes' => $teacher->groupes()->pluck('groupes.IdGroupe')->all(),
            'TypeCours' => 'pdf',
            'IdMod' => $module->IdMod,
        ])->assertRedirect($this->teacherSpace($teacher, '/Cours-et-ressources'));
        $this->assertDatabaseHas('cours', ['IdMod' => $course->IdMod, 'TitreCours' => 'Titre modifié']);

        $this->put($this->teacherSpace($teacher, "/Devoirs-et-evaluations/{$evaluation->CodeEval}"), [
            'TitreEval' => 'Devoir modifié',
            'TypeEval' => 'devoir',
            'Instructions' => 'Nouvelles consignes',
            'IdMod' => $course->IdMod,
            'IdGroupe' => $teacher->groupes()->first()->IdGroupe,
        ])->assertRedirect($this->teacherSpace($teacher, '/Devoirs-et-evaluations'));
        $this->assertDatabaseHas('evaluations', ['CodeEval' => $evaluation->CodeEval, 'TitreEval' => 'Devoir modifié']);

        $this->put($this->teacherSpace($teacher, "/Cours-et-ressources/{$foreignCourse->IdCours}"), [
            'TitreCours' => 'Piraté',
            'Groupes' => $teacher->groupes()->pluck('groupes.IdGroupe')->all(),
            'TypeCours' => 'pdf',
        ])->assertNotFound();
        $this->assertDatabaseMissing('cours', ['TitreCours' => 'Piraté']);
    }

    public function test_course_form_uses_the_specialty_module_of_the_teacher(): void
    {
        Storage::fake('public');
        [$teacher, , , $module] = $this->createContext();

        $this->get($this->teacherSpace($teacher, '/Cours-et-ressources'))
            ->assertSee('Module : '.$module->NomMod)
            ->assertDontSee('name="IdMod"', false);

        $this->post($this->teacherSpace($teacher, '/Cours-et-ressources'), [
            'TitreCours' => 'Sans module',
            'TypeCours' => 'pdf',
            'Groupes' => $teacher->groupes()->pluck('groupes.IdGroupe')->all(),
            'FichierCours' => UploadedFile::fake()->create('cours.pdf', 100, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('cours', ['TitreCours' => 'Sans module', 'IdMod' => $module->IdMod]);
    }

    public function test_teacher_without_specialty_cannot_create_a_course(): void
    {
        [$teacher] = $this->createContext();
        $teacher->update(['IdMod' => null]);

        $this->post($this->teacherSpace($teacher, '/Cours-et-ressources'), [
            'TitreCours' => 'Sans module',
            'TypeCours' => 'video',
        ])->assertSessionHasErrors([
            'MatProf' => 'Ce professeur n\'a pas de module associé. Renseignez sa spécialité avant de créer un cours.',
        ]);
        $this->assertDatabaseCount('cours', 0);
    }

    public function test_teacher_cannot_delete_another_teachers_course_or_use_an_unassigned_module(): void
    {
        [$teacher, $otherTeacher, , $module] = $this->createContext();
        $foreignCourse = $this->createCourse($otherTeacher, $module);

        $this->delete($this->teacherSpace($teacher, "/Cours-et-ressources/{$foreignCourse->IdCours}"))->assertNotFound();
        $this->assertModelExists($foreignCourse);

        $this->post($this->teacherSpace($teacher, '/Devoirs-et-evaluations'), [
            'TitreEval' => 'Intrus',
            'TypeEval' => 'devoir',
            'IdMod' => Module::create(['NomMod' => 'Anglais'])->IdMod,
            'IdGroupe' => $teacher->groupes()->first()->IdGroupe,
        ])->assertSessionHasErrors(['IdMod' => "Ce professeur n'est pas affecté à ce module dans ce groupe."]);
        $this->assertDatabaseMissing('evaluations', ['TitreEval' => 'Intrus']);
    }

    public function test_teacher_can_create_an_evaluation_for_an_assigned_module_and_update_profile(): void
    {
        [$teacher, , , $module] = $this->createContext();
        $course = $this->createCourse($teacher, $module);

        $this->post($this->teacherSpace($teacher, '/Devoirs-et-evaluations'), [
            'TitreEval' => 'Quiz secours',
            'TypeEval' => 'exercice',
            'DateEcheance' => now()->addWeek()->format('Y-m-d\TH:i'),
            'Instructions' => 'Répondez.',
            'IdMod' => $course->IdMod,
            'IdGroupe' => $teacher->groupes()->first()->IdGroupe,
        ])->assertRedirect($this->teacherSpace($teacher, '/Devoirs-et-evaluations'));

        $this->assertDatabaseHas('evaluations', ['TitreEval' => 'Quiz secours', 'MatProf' => $teacher->MatProf, 'IdMod' => $module->IdMod]);

        $this->put($this->teacherSpace($teacher, '/Profil'), [
            'PrenomProf' => 'Awa',
            'NomProf' => 'Traoré',
            'EmailProf' => 'awa@example.com',
        ])->assertRedirect();

        $this->assertDatabaseHas('professeurs', ['MatProf' => $teacher->MatProf, 'NomProf' => 'Traoré']);
    }

    public function test_teacher_can_grade_a_submission(): void
    {
        [$teacher, , , $module] = $this->createContext();
        $evaluation = $this->createEvaluation($teacher, $this->createCourse($teacher, $module));
        $submission = $this->createSubmission($evaluation, $teacher->groupes()->first());

        $this->post($this->teacherSpace($teacher, "/Rendus/{$submission->CodeRendu}/Correction"), [
            'Note' => 15.5,
            'Commentaire' => 'Bon travail',
        ])->assertRedirect($this->teacherSpace($teacher, '/Travaux-rendus'));

        $this->assertDatabaseHas('corrections', ['CodeRendu' => $submission->CodeRendu, 'Note' => 15.5, 'MatProf' => $teacher->MatProf]);
    }

    public function test_grade_is_out_of_twenty_and_cannot_be_negative(): void
    {
        [$teacher, , , $module] = $this->createContext();
        $evaluation = $this->createEvaluation($teacher, $this->createCourse($teacher, $module));
        $submission = $this->createSubmission($evaluation, $teacher->groupes()->first());
        $url = $this->teacherSpace($teacher, "/Rendus/{$submission->CodeRendu}/Correction");

        $this->post($url, ['Note' => 20])->assertSessionHasNoErrors();
        $this->post($url, ['Note' => -1])->assertSessionHasErrors(['Note' => 'La note ne peut pas être négative.']);
        $this->post($url, ['Note' => 20.01])->assertSessionHasErrors(['Note' => 'La note ne peut pas dépasser 20.']);

        $this->assertDatabaseHas('corrections', ['CodeRendu' => $submission->CodeRendu, 'Note' => 20]);
    }

    public function test_teacher_cannot_grade_a_submission_of_another_teacher(): void
    {
        [$teacher, $otherTeacher, , $module] = $this->createContext();
        $evaluation = $this->createEvaluation($otherTeacher, $this->createCourse($otherTeacher, $module));
        $submission = $this->createSubmission($evaluation, $otherTeacher->groupes()->first());

        $this->post($this->teacherSpace($teacher, "/Rendus/{$submission->CodeRendu}/Correction"), ['Note' => 10])
            ->assertNotFound();
    }

    public function test_evaluation_requires_a_group_and_the_teacher_can_only_use_own_groups(): void
    {
        [$teacher, $otherTeacher, , $module] = $this->createContext();
        $course = $this->createCourse($teacher, $module);
        $foreignGroup = $otherTeacher->groupes()->first();
        $payload = ['TitreEval' => 'Test', 'TypeEval' => 'devoir', 'Instructions' => 'x', 'IdMod' => $course->IdMod];

        $this->post($this->teacherSpace($teacher, '/Devoirs-et-evaluations'), $payload)
            ->assertSessionHasErrors('IdGroupe');

        $this->post($this->teacherSpace($teacher, '/Devoirs-et-evaluations'), $payload + ['IdGroupe' => $foreignGroup->IdGroupe])
            ->assertSessionHasErrors('IdGroupe');

        $this->post(route('Administrateur.creer-evaluation'), $payload + ['MatProf' => $teacher->MatProf])
            ->assertSessionHasErrors('IdGroupe');
    }

    public function test_evaluation_group_is_shown_and_filters_the_teacher_pages(): void
    {
        [$teacher, , $group, $module] = $this->createContext();
        $secondGroup = Groupe::create(['NomGroupe' => 'Promo B', 'IdForm' => $group->IdForm]);
        $teacher->groupes()->attach($secondGroup->IdGroupe, ['IdMod' => $module->IdMod]);
        $course = $this->createCourse($teacher, $module);
        $this->createEvaluation($teacher, $course);
        Evaluation::create([
            'TitreEval' => 'Devoir promo B',
            'TypeEval' => 'devoir',
            'IdMod' => $course->IdMod,
            'MatProf' => $teacher->MatProf,
            'IdGroupe' => $secondGroup->IdGroupe,
        ]);

        $this->get(route('Administrateur.liste-evaluations'))->assertSee('Promo B');

        $this->get($this->teacherSpace($teacher, "/Devoirs-et-evaluations?groupe={$secondGroup->IdGroupe}"))
            ->assertSee('Devoir promo B')
            ->assertDontSee('Devoir test');
    }

    public function test_admin_registers_a_teacher_with_a_specialty_and_a_student_without_a_group(): void
    {
        [, , $group, $module] = $this->createContext();

        $this->post(route('Administrateur.creer-professeur'), [
            'NomProf' => 'Koné',
            'PrenomProf' => 'Ali',
            'EmailProf' => 'ali@example.com',
            'MdpProf' => 'secret123',
            'IdMod' => $module->IdMod,
        ])->assertRedirect(route('Administrateur.liste-professeurs'));

        $ali = Professeur::where('EmailProf', 'ali@example.com')->firstOrFail();
        $this->assertSame($module->IdMod, $ali->IdMod);
        $this->assertDatabaseMissing('groupe_professeur', ['MatProf' => $ali->MatProf]);

        $this->post(route('Administrateur.creer-professeur'), [
            'NomProf' => 'X', 'PrenomProf' => 'Y', 'EmailProf' => 'y@example.com', 'MdpProf' => 'secret123',
        ])->assertSessionHasErrors('IdMod');

        $this->post(route('Administrateur.creer-etudiant'), [
            'nom' => 'Sy',
            'prenom' => 'Moussa',
            'email' => 'moussa@example.com',
            'password' => 'secret123',
            'formation_id' => $group->IdForm,
            'SessionMois' => '01',
            'SessionAnnee' => '2026',
        ])->assertRedirect(route('Administrateur.liste-etudiants'));

        $this->assertDatabaseHas('etudiants', ['email' => 'moussa@example.com']);

        $this->post(route('Administrateur.creer-etudiant'), [
            'nom' => 'X', 'prenom' => 'Y', 'email' => 'x@example.com', 'password' => 'secret123',
        ])->assertSessionHasErrors(['formation_id', 'SessionInscription']);
    }

    /**
     * @return array{Professeur, Professeur, Groupe, Module}
     */
    private function createContext(): array
    {
        $formation = Formation::create(['NomForm' => 'PNC']);
        $group = Groupe::create(['NomGroupe' => 'PNC 1', 'IdForm' => $formation->IdForm, 'SessionInscription' => now()->format('Y-m')]);
        $otherGroup = Groupe::create(['NomGroupe' => 'Fret', 'IdForm' => $formation->IdForm]);
        $module = Module::create(['NomMod' => 'Sécurité']);
        $teacher = $this->createTeacher('Awa', 'Diallo', 'awa.diallo@example.com', $module);
        $otherTeacher = $this->createTeacher('Paul', 'Kouassi', 'paul.kouassi@example.com', $module);
        $teacher->groupes()->attach($group->IdGroupe, ['IdMod' => $module->IdMod]);
        $otherTeacher->groupes()->attach($otherGroup->IdGroupe, ['IdMod' => $module->IdMod]);

        return [$teacher, $otherTeacher, $group, $module];
    }

    private function createTeacher(string $firstName, string $lastName, string $email, Module $module): Professeur
    {
        return Professeur::create([
            'NomProf' => $lastName,
            'PrenomProf' => $firstName,
            'EmailProf' => $email,
            'MdpProf' => 'secret123',
            'IdMod' => $module->IdMod,
        ]);
    }

    private function createCourse(Professeur $teacher, Module $module): Cours
    {
        return Cours::create([
            'TitreCours' => 'Cours de '.$teacher->NomProf,
            'TypeCours' => 'pdf',
            'IdMod' => $module->IdMod,
            'MatProf' => $teacher->MatProf,
        ]);
    }

    private function createEvaluation(Professeur $teacher, Cours $course): Evaluation
    {
        return Evaluation::create([
            'TitreEval' => 'Devoir test',
            'TypeEval' => 'devoir',
            'IdMod' => $course->IdMod,
            'MatProf' => $teacher->MatProf,
            'IdGroupe' => $teacher->groupes()->first()?->IdGroupe,
        ]);
    }

    private function createSubmission(Evaluation $evaluation, Groupe $group): Rendu
    {
        $student = Etudiant::create([
            'nom' => 'Dupont',
            'prenom' => 'Jean',
            'email' => 'jean.dupont'.Etudiant::count().'@example.com',
            'password' => 'secret123',
        ]);
        $student->groupes()->attach($group->IdGroupe, ['DateDebut' => now()->toDateString()]);

        return Rendu::create([
            'FichierRendu' => 'rendus/devoir.pdf',
            'MatEtud' => $student->id,
            'CodeEval' => $evaluation->CodeEval,
        ]);
    }
}
