<?php

namespace Tests\Feature;

use App\Models\Correction;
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
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\ConnecteAdministrateur;
use Tests\TestCase;

class AdminGroupTeachersTest extends TestCase
{
    use ConnecteAdministrateur;
    use RefreshDatabase;

    private Groupe $group;

    private Module $safety;

    private Module $service;

    private Professeur $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-03-01 10:00:00');
        $formation = Formation::create(['NomForm' => 'PNC']);
        $this->safety = Module::create(['NomMod' => 'Sécurité']);
        $this->service = Module::create(['NomMod' => 'Service']);
        $formation->modules()->attach([$this->safety->IdMod, $this->service->IdMod]);
        $this->group = Groupe::create(['NomGroupe' => 'PNC A', 'IdForm' => $formation->IdForm]);
        $this->teacher = $this->createTeacher('Ancien', $this->safety);
        $this->group->professeurs()->attach($this->teacher->MatProf, ['IdMod' => $this->safety->IdMod]);
    }

    public function test_page_lists_each_module_with_its_current_teacher(): void
    {
        $response = $this->get(route('Administrateur.professeurs-du-groupe', $this->group));

        $response->assertOk()
            ->assertSeeInOrder(['Sécurité', 'Awa Ancien', 'Service', 'Non affecté']);
        $this->get(route('Administrateur.groupes'))->assertOk()->assertSee('Gérer les professeurs');
    }

    public function test_replacing_a_teacher_updates_the_row_and_keeps_their_content(): void
    {
        $course = $this->createCourse('Cours de l’ancien', $this->teacher);
        $evaluation = Evaluation::create([
            'TitreEval' => 'Devoir de l’ancien',
            'TypeEval' => 'devoir',
            'IdMod' => $course->IdMod,
            'MatProf' => $this->teacher->MatProf,
            'IdGroupe' => $this->group->IdGroupe,
        ]);
        $before = [$course->fresh()->getAttributes(), $evaluation->fresh()->getAttributes()];
        $student = $this->createStudent();
        $replacement = $this->createTeacher('Nouveau', $this->safety);
        $this->travel(1)->days();

        $response = $this->changeTeacher($this->safety, $replacement);

        $response->assertRedirect(route('Administrateur.professeurs-du-groupe', $this->group))
            ->assertSessionHas('success');
        $this->assertDatabaseCount('groupe_professeur', 1);
        $this->assertDatabaseHas('groupe_professeur', [
            'IdGroupe' => $this->group->IdGroupe,
            'IdMod' => $this->safety->IdMod,
            'MatProf' => $replacement->MatProf,
        ]);
        $this->assertSame($before, [$course->fresh()->getAttributes(), $evaluation->fresh()->getAttributes()]);

        $this->travel(1)->days();
        $this->createCourse('Cours publié après le départ', $this->teacher);
        $this->createCourse('Cours du remplaçant', $replacement);
        $this->get($this->studentSpace($student, '/Programs&Courses'))
            ->assertOk()
            ->assertSee('Cours de l’ancien')
            ->assertSee('Cours du remplaçant')
            ->assertDontSee('Cours publié après le départ');
        $this->get($this->studentSpace($student, '/Homework&Corrections'))->assertOk()->assertSee('Devoir de l’ancien');

        $this->assertCount(0, $this->get($this->teacherSpace($this->teacher, '/Mes-groupes'))->viewData('groupes'));
        $evaluationsPage = $this->get($this->teacherSpace($this->teacher, '/Devoirs-et-evaluations'));
        $this->assertCount(0, $evaluationsPage->viewData('groupes'));
        $evaluationsPage->assertDontSee('Devoir de l’ancien');
        $this->get($this->teacherSpace($this->teacher, '/Cours-et-ressources'))->assertSee('Cours de l’ancien');
    }

    public function test_a_module_without_a_teacher_can_be_assigned_one(): void
    {
        $newcomer = $this->createTeacher('Nouveau', $this->service);

        $response = $this->changeTeacher($this->service, $newcomer);

        $response->assertSessionHas('success');
        $this->assertDatabaseCount('groupe_professeur', 2);
        $this->assertDatabaseHas('groupe_professeur', [
            'IdGroupe' => $this->group->IdGroupe,
            'IdMod' => $this->service->IdMod,
            'MatProf' => $newcomer->MatProf,
        ]);
    }

    public function test_same_teacher_cannot_teach_two_modules_of_a_group(): void
    {
        $this->teacher->update(['IdMod' => $this->service->IdMod]);

        $response = $this->changeTeacher($this->service, $this->teacher);

        $response->assertRedirect(route('Administrateur.professeurs-du-groupe', $this->group))
            ->assertSessionHas('error');
        $this->assertDatabaseCount('groupe_professeur', 1);
        $this->assertDatabaseHas('groupe_professeur', ['MatProf' => $this->teacher->MatProf, 'IdMod' => $this->safety->IdMod]);
    }

    public function test_module_outside_the_formation_cannot_be_assigned(): void
    {
        $freight = Module::create(['NomMod' => 'Fret']);

        $response = $this->changeTeacher($freight, $this->createTeacher('Fret', $freight));

        $response->assertNotFound();
        $this->assertDatabaseCount('groupe_professeur', 1);
    }

    public function test_only_a_teacher_without_a_formation_module_can_be_removed(): void
    {
        $unassigned = $this->createTeacher('Libre', $this->safety);
        $this->group->professeurs()->attach($unassigned->MatProf);

        $this->delete(route('Administrateur.retirer-professeur-du-groupe', [$this->group, $this->teacher]))
            ->assertSessionHas('error');
        $this->delete(route('Administrateur.retirer-professeur-du-groupe', [$this->group, $unassigned]))
            ->assertSessionHas('success');

        $this->assertSame([$this->teacher->MatProf], $this->group->professeurs()->pluck('professeurs.MatProf')->all());
    }

    public function test_removing_a_teacher_leaves_the_module_unassigned_and_keeps_their_content(): void
    {
        $course = $this->createCourse('Cours conservé', $this->teacher);
        $evaluation = $this->createEvaluation('Devoir conservé');
        $before = [$course->fresh()->getAttributes(), $evaluation->fresh()->getAttributes()];
        $student = $this->createStudent();

        $this->get(route('Administrateur.professeurs-du-groupe', $this->group))
            ->assertSee('Cours de ce professeur liés à ce groupe : 1')
            ->assertSee('Ils seront conserv', false);
        $response = $this->removeTeacher($this->safety);

        $response->assertRedirect(route('Administrateur.professeurs-du-groupe', $this->group))
            ->assertSessionHas('success');
        $this->assertDatabaseCount('groupe_professeur', 0);
        $this->assertSame($before, [$course->fresh()->getAttributes(), $evaluation->fresh()->getAttributes()]);
        $this->assertDatabaseHas('cours_groupe', ['IdCours' => $course->IdCours, 'IdGroupe' => $this->group->IdGroupe]);
        $this->get(route('Administrateur.professeurs-du-groupe', $this->group))->assertSeeInOrder(['Sécurité', 'Non affecté']);
        $this->get(route('Administrateur.groupes'))->assertSee('Sécurité : Non affecté');
        $this->get($this->studentSpace($student, '/Programs&Courses'))->assertSee('Cours conservé');
        $this->get($this->studentSpace($student, '/Homework&Corrections'))->assertSee('Devoir conservé');
    }

    public function test_removal_is_refused_when_the_module_has_no_teacher(): void
    {
        $response = $this->removeTeacher($this->service);

        $response->assertSessionHas('error', 'Aucun professeur n’est affecté au module Service dans ce groupe.');
        $this->assertDatabaseCount('groupe_professeur', 1);
        $this->assertDatabaseCount('groupe_professeur_historique', 0);
    }

    public function test_removed_teacher_loses_the_group_and_its_evaluations_and_only_reads_former_courses(): void
    {
        $course = $this->createCourse('Cours conservé', $this->teacher);
        $evaluation = $this->createEvaluation('Devoir conservé');
        $this->removeTeacher($this->safety);
        $space = $this->teacherSpace($this->teacher);

        $this->assertCount(0, $this->get("{$space}/Mes-groupes")->viewData('groupes'));
        $evaluationsPage = $this->get("{$space}/Devoirs-et-evaluations");
        $this->assertCount(0, $evaluationsPage->viewData('groupes'));
        $evaluationsPage->assertDontSee('Devoir conservé');
        $coursesPage = $this->get("{$space}/Cours-et-ressources");
        $this->assertCount(0, $coursesPage->viewData('groupes'));
        $coursesPage->assertSee('Cours conservé')->assertSee('Lecture seule');

        $this->delete("{$space}/Devoirs-et-evaluations/{$evaluation->CodeEval}")->assertNotFound();
        $this->delete("{$space}/Cours-et-ressources/{$course->IdCours}")->assertForbidden();
        $this->assertModelExists($evaluation);
        $this->assertModelExists($course);
    }

    public function test_evaluation_is_refused_while_the_module_has_no_teacher(): void
    {
        $this->removeTeacher($this->safety);

        $response = $this->post(route('Administrateur.creer-evaluation'), [
            'TitreEval' => 'Devoir sans professeur',
            'TypeEval' => 'devoir',
            'MatProf' => $this->teacher->MatProf,
            'IdGroupe' => $this->group->IdGroupe,
        ]);

        $response->assertSessionHasErrors('MatProf');
        $this->assertDatabaseCount('evaluations', 0);
    }

    public function test_removed_teacher_without_any_content_can_be_deleted(): void
    {
        $this->removeTeacher($this->safety);

        $response = $this->delete(route('Administrateur.supprimer-professeur', $this->teacher));

        $response->assertSessionHas('success');
        $this->assertModelMissing($this->teacher);
    }

    public function test_removed_teacher_cannot_grade_the_submissions_of_the_former_group(): void
    {
        $submission = Rendu::create([
            'FichierRendu' => 'rendus/copie.pdf',
            'MatEtud' => $this->createStudent()->MatEtud,
            'CodeEval' => $this->createEvaluation('Devoir rendu')->CodeEval,
        ]);
        $this->removeTeacher($this->safety);

        $this->actingAsTeacher($this->teacher);

        $response = $this->post(
            route('Professeur.corrections.enregistrer', [$submission->CodeRendu]),
            ['Note' => 15]
        );

        $response->assertNotFound();
        $this->assertDatabaseCount('corrections', 0);
    }

    public function test_course_shared_with_a_former_group_cannot_be_deleted_and_stays_with_it_when_edited(): void
    {
        $current = Groupe::create(['NomGroupe' => 'PNC B', 'IdForm' => $this->group->IdForm]);
        $current->professeurs()->attach($this->teacher->MatProf, ['IdMod' => $this->safety->IdMod]);
        $course = $this->createCourse('Cours partagé', $this->teacher);
        $this->removeTeacher($this->safety);
        $url = $this->teacherSpace($this->teacher, "/Cours-et-ressources/{$course->IdCours}");

        $this->delete($url)->assertForbidden();
        $this->put($url, ['TitreCours' => 'Cours mis à jour', 'TypeCours' => 'pdf', 'Groupes' => [$current->IdGroupe]])
            ->assertSessionHas('success');

        $this->assertSame('Cours mis à jour', $course->fresh()->TitreCours);
        $this->assertEqualsCanonicalizing(
            [$this->group->IdGroupe, $current->IdGroupe],
            $course->groupes()->pluck('groupes.IdGroupe')->all()
        );
    }

    public function test_new_teacher_sees_and_grades_the_work_of_their_predecessor(): void
    {
        [$evaluation, $pending, $graded, $newcomer] = $this->replaceTeacherWithSubmissions();
        $space = $this->teacherSpace($newcomer);

        $this->get("{$space}/Devoirs-et-evaluations")
            ->assertSee('Devoir hérité')
            ->assertSee('Créée par Awa Ancien')
            ->assertDontSee('btn_edit_evaluation" data-modal-open', false)
            ->assertDontSee('published_delete_button', false);
        $this->get("{$space}/Travaux-rendus")->assertSee('Aïcha Koné');
        $this->post("{$space}/Rendus/{$pending->CodeRendu}/Correction", ['Note' => 15])->assertSessionHas('success');
        $this->post("{$space}/Rendus/{$graded->CodeRendu}/Correction", ['Note' => 18])->assertSessionHas('success');

        $this->assertDatabaseCount('corrections', 2);
        $this->assertDatabaseHas('corrections', ['CodeRendu' => $pending->CodeRendu, 'Note' => 15, 'MatProf' => $newcomer->MatProf]);
        $this->assertDatabaseHas('corrections', ['CodeRendu' => $graded->CodeRendu, 'Note' => 18, 'MatProf' => $newcomer->MatProf]);
        $this->assertSame($this->teacher->MatProf, $evaluation->fresh()->MatProf);
    }

    public function test_new_teacher_can_publish_the_answer_file_but_not_edit_or_delete_the_evaluation(): void
    {
        Storage::fake('public');
        [$evaluation, , , $newcomer] = $this->replaceTeacherWithSubmissions();
        $url = $this->teacherSpace($newcomer, "/Devoirs-et-evaluations/{$evaluation->CodeEval}");

        $this->put($url, [
            'TitreEval' => 'Détourné',
            'TypeEval' => 'devoir',
            'IdMod' => $this->safety->IdMod,
            'IdGroupe' => $this->group->IdGroupe,
        ])->assertForbidden();
        $this->delete($url)->assertForbidden();
        $this->post("{$url}/Fichier-correction", ['FichierCorrection' => UploadedFile::fake()->create('corrige.pdf', 10, 'application/pdf')])
            ->assertSessionHas('success');

        $this->assertSame('Devoir hérité', $evaluation->fresh()->TitreEval);
        Storage::disk('public')->assertExists($evaluation->fresh()->FichierCorrection);
    }

    public function test_former_teacher_and_teacher_of_another_module_have_no_access(): void
    {
        Storage::fake('public');
        [$evaluation, $pending] = $this->replaceTeacherWithSubmissions();
        $colleague = $this->createTeacher('Collegue', $this->service);
        $this->group->professeurs()->attach($colleague->MatProf, ['IdMod' => $this->service->IdMod]);

        foreach ([$this->teacher, $colleague] as $outsider) {
            $space = $this->teacherSpace($outsider);

            $this->get("{$space}/Devoirs-et-evaluations")->assertDontSee('Devoir hérité')->assertDontSee('Aïcha Koné');
            $this->post("{$space}/Rendus/{$pending->CodeRendu}/Correction", ['Note' => 2])->assertNotFound();
            $this->post("{$space}/Devoirs-et-evaluations/{$evaluation->CodeEval}/Fichier-correction", [
                'FichierCorrection' => UploadedFile::fake()->create('corrige.pdf', 10, 'application/pdf'),
            ])->assertNotFound();
        }

        $this->assertDatabaseCount('corrections', 1);
        $this->assertNull($evaluation->fresh()->FichierCorrection);
    }

    /**
     * Un devoir de l'ancien professeur avec un rendu à corriger et un rendu corrigé, puis son remplacement.
     *
     * @return array{Evaluation, Rendu, Rendu, Professeur}
     */
    private function replaceTeacherWithSubmissions(): array
    {
        $evaluation = $this->createEvaluation('Devoir hérité');
        $student = $this->createStudent();
        $classmate = Etudiant::create([
            'NomEtud' => 'Traoré',
            'PrenomEtud' => 'Ali',
            'EmailEtud' => 'ali@example.test',
            'MdpEtud' => 'not-used-in-this-test',
        ]);
        [$pending, $graded] = array_map(fn (Etudiant $author): Rendu => Rendu::create([
            'FichierRendu' => 'rendus/copie.pdf',
            'MatEtud' => $author->MatEtud,
            'CodeEval' => $evaluation->CodeEval,
        ]), [$student, $classmate]);
        Correction::create(['CodeRendu' => $graded->CodeRendu, 'Note' => 9, 'MatProf' => $this->teacher->MatProf]);
        $newcomer = $this->createTeacher('Nouveau', $this->safety);
        $this->changeTeacher($this->safety, $newcomer);

        return [$evaluation, $pending, $graded, $newcomer];
    }

    private function removeTeacher(Module $module): mixed
    {
        return $this->delete(route('Administrateur.retirer-professeur-module', [$this->group, $module]));
    }

    private function createEvaluation(string $title): Evaluation
    {
        return Evaluation::create([
            'TitreEval' => $title,
            'TypeEval' => 'devoir',
            'IdMod' => $this->safety->IdMod,
            'MatProf' => $this->teacher->MatProf,
            'IdGroupe' => $this->group->IdGroupe,
        ]);
    }

    public function test_teacher_of_another_specialty_cannot_be_assigned_to_a_module(): void
    {
        $response = $this->changeTeacher($this->service, $this->createTeacher('Nouveau', $this->safety));

        $response->assertSessionHasErrors(['MatProf' => 'Le professeur sélectionné n’existe pas ou n’a pas ce module pour spécialité.']);
        $this->assertDatabaseCount('groupe_professeur', 1);
    }

    private function changeTeacher(Module $module, Professeur $teacher): mixed
    {
        return $this->post(route('Administrateur.changer-professeur-module', [$this->group, $module]), [
            'MatProf' => $teacher->MatProf,
        ]);
    }

    private function createTeacher(string $lastName, Module $module): Professeur
    {
        return Professeur::create([
            'NomProf' => $lastName,
            'PrenomProf' => 'Awa',
            'EmailProf' => strtolower($lastName).'@example.test',
            'MdpProf' => 'not-used-in-this-test',
            'IdMod' => $module->IdMod,
        ]);
    }

    private function createCourse(string $title, Professeur $teacher): Cours
    {
        $course = Cours::create([
            'TitreCours' => $title,
            'TypeCours' => 'pdf',
            'IdMod' => $teacher->IdMod,
            'MatProf' => $teacher->MatProf,
        ]);
        $course->groupes()->attach($teacher->groupes()->pluck('groupes.IdGroupe')->all());

        return $course;
    }

    private function createStudent(): Etudiant
    {
        $student = Etudiant::create([
            'NomEtud' => 'Koné',
            'PrenomEtud' => 'Aïcha',
            'EmailEtud' => 'aicha@example.test',
            'MdpEtud' => 'not-used-in-this-test',
        ]);
        $student->groupes()->attach($this->group->IdGroupe, ['DateDebut' => '2026-01-05']);

        return $student;
    }
}
