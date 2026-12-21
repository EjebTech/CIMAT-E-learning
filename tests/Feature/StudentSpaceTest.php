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
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\ConnecteAdministrateur;
use Tests\TestCase;

class StudentSpaceTest extends TestCase
{
    use ConnecteAdministrateur;
    use RefreshDatabase;

    private Groupe $group;

    private Groupe $otherGroup;

    private Professeur $teacher;

    private Etudiant $student;

    private Evaluation $evaluation;

    private Evaluation $otherGroupEvaluation;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $formation = Formation::create(['NomForm' => 'PNC']);
        $this->group = Groupe::create(['NomGroupe' => 'PNC 1', 'IdForm' => $formation->IdForm]);
        $this->otherGroup = Groupe::create(['NomGroupe' => 'Fret', 'IdForm' => $formation->IdForm]);
        $module = Module::create(['NomMod' => 'Anglais']);

        $this->teacher = Professeur::create([
            'NomProf' => 'Diallo',
            'PrenomProf' => 'Awa',
            'EmailProf' => 'awa@example.com',
            'MdpProf' => 'secret123',
            'IdMod' => $module->IdMod,
        ]);
        $this->teacher->groupes()->attach($this->group->IdGroupe);

        $course = Cours::create([
            'TitreCours' => 'Cours visible',
            'TypeCours' => 'pdf',
            'IdMod' => $module->IdMod,
            'MatProf' => $this->teacher->MatProf,
        ]);
        $course->groupes()->attach($this->group->IdGroupe);

        $this->evaluation = $this->createEvaluation($course, 'Devoir du groupe', $this->group);
        $this->otherGroupEvaluation = $this->createEvaluation($course, 'Devoir autre groupe', $this->otherGroup);
        $this->student = $this->createStudent('jean@example.com', $this->group);
    }

    public function test_dashboard_shows_the_student_name_and_pending_homework(): void
    {
        $this->get($this->url())
            ->assertOk()
            ->assertSee('Jean Dupont')
            ->assertSee('Devoir du groupe');
    }

    public function test_every_student_page_can_be_opened(): void
    {
        foreach (['', '/Programs&Courses', '/Homework&Corrections', '/Published-Solutions', '/Videoconference', '/Results', '/Announcements', '/Profile'] as $path) {
            $this->get($this->url($path))->assertOk();
        }
    }

    public function test_courses_page_lists_courses_sent_to_the_student_group(): void
    {
        $this->get($this->url('/Programs&Courses'))
            ->assertOk()
            ->assertSee('Cours visible');

        $outsider = $this->createStudent('autre@example.com', $this->otherGroup);

        $this->get($this->url('/Programs&Courses', $outsider))
            ->assertOk()
            ->assertDontSee('Cours visible');
    }

    public function test_student_does_not_see_a_course_sent_to_another_group_of_the_same_teacher(): void
    {
        $this->teacher->groupes()->attach($this->otherGroup->IdGroupe);
        Cours::create([
            'TitreCours' => 'Cours de l’autre groupe',
            'TypeCours' => 'pdf',
            'IdMod' => Module::firstOrFail()->IdMod,
            'MatProf' => $this->teacher->MatProf,
        ])->groupes()->attach($this->otherGroup->IdGroupe);

        $this->get($this->url('/Programs&Courses'))
            ->assertOk()
            ->assertSee('Cours visible')
            ->assertDontSee('Cours de l’autre groupe');
    }

    public function test_homework_page_only_lists_evaluations_of_the_student_group(): void
    {
        $this->get($this->url('/Homework&Corrections'))
            ->assertOk()
            ->assertSee('Devoir du groupe')
            ->assertDontSee('Devoir autre groupe');
    }

    public function test_student_can_submit_a_file_for_an_evaluation_of_their_group(): void
    {
        $this->post($this->submissionUrl($this->evaluation), [
            'FichierRendu' => UploadedFile::fake()->create('travail.pdf', 100, 'application/pdf'),
        ])->assertRedirect($this->url('/Homework&Corrections'))
            ->assertSessionHas('success');

        $rendu = Rendu::firstOrFail();
        $this->assertSame($this->student->MatEtud, $rendu->MatEtud);
        Storage::disk('public')->assertExists($rendu->FichierRendu);
    }

    public function test_student_cannot_submit_for_an_evaluation_of_another_group(): void
    {
        $this->post($this->submissionUrl($this->otherGroupEvaluation), [
            'FichierRendu' => UploadedFile::fake()->create('travail.pdf', 100, 'application/pdf'),
        ])->assertNotFound();

        $this->assertSame(0, Rendu::count());
    }

    public function test_submission_larger_than_five_megabytes_is_rejected(): void
    {
        $this->post($this->submissionUrl($this->evaluation), [
            'FichierRendu' => UploadedFile::fake()->create('gros.pdf', 6000, 'application/pdf'),
        ])->assertSessionHasErrors('FichierRendu');

        $this->assertSame(0, Rendu::count());
    }

    public function test_submission_requires_a_file(): void
    {
        $this->post($this->submissionUrl($this->evaluation), [])->assertSessionHasErrors('FichierRendu');
    }

    public function test_second_submission_for_the_same_evaluation_is_refused(): void
    {
        $this->createSubmission();

        $this->post($this->submissionUrl($this->evaluation), [
            'FichierRendu' => UploadedFile::fake()->create('encore.pdf', 100, 'application/pdf'),
        ])->assertSessionHas('error');

        $this->assertSame(1, Rendu::count());
    }

    public function test_student_can_replace_an_uncorrected_submission(): void
    {
        $rendu = $this->createSubmission();

        $this->put($this->url("/Submissions/{$rendu->CodeRendu}"), [
            'FichierRendu' => UploadedFile::fake()->create('nouveau.pdf', 100, 'application/pdf'),
        ])->assertSessionHas('success');

        $rendu->refresh();
        $this->assertNotSame('rendus/ancien.pdf', $rendu->FichierRendu);
        Storage::disk('public')->assertExists($rendu->FichierRendu);
        Storage::disk('public')->assertMissing('rendus/ancien.pdf');
    }

    public function test_student_cannot_modify_or_delete_a_corrected_submission(): void
    {
        $rendu = $this->createSubmission();
        Correction::create(['Note' => 15, 'Commentaire' => 'Bien', 'CodeRendu' => $rendu->CodeRendu, 'MatProf' => $this->teacher->MatProf]);

        $this->put($this->url("/Submissions/{$rendu->CodeRendu}"), [
            'FichierRendu' => UploadedFile::fake()->create('nouveau.pdf', 100, 'application/pdf'),
        ])->assertSessionHas('error');

        $this->delete($this->url("/Submissions/{$rendu->CodeRendu}"))->assertSessionHas('error');

        $this->assertSame('rendus/ancien.pdf', $rendu->fresh()->FichierRendu);
    }

    public function test_student_can_delete_an_uncorrected_submission(): void
    {
        $rendu = $this->createSubmission();

        $this->delete($this->url("/Submissions/{$rendu->CodeRendu}"))->assertSessionHas('success');

        $this->assertModelMissing($rendu);
        Storage::disk('public')->assertMissing('rendus/ancien.pdf');
    }

    public function test_student_cannot_touch_the_submission_of_another_student(): void
    {
        $rendu = $this->createSubmission();
        $other = $this->createStudent('autre@example.com', $this->group);

        $this->delete($this->url("/Submissions/{$rendu->CodeRendu}", $other))->assertNotFound();
        $this->assertModelExists($rendu);
    }

    public function test_corrections_and_results_pages_show_grades_and_average(): void
    {
        $rendu = $this->createSubmission();
        Correction::create(['Note' => 15, 'Commentaire' => 'Très bien rédigé', 'CodeRendu' => $rendu->CodeRendu, 'MatProf' => $this->teacher->MatProf]);

        $this->get($this->url('/Homework&Corrections'))
            ->assertOk()
            ->assertSee('Très bien rédigé');

        $this->get($this->url('/Results'))
            ->assertOk()
            ->assertSee('Devoir du groupe')
            ->assertSee('15,0');
    }

    public function test_moved_student_keeps_past_grades_but_loses_the_courses_of_the_old_group(): void
    {
        $rendu = $this->createSubmission();
        Correction::create(['Note' => 15, 'Commentaire' => 'Ancienne correction', 'CodeRendu' => $rendu->CodeRendu, 'MatProf' => $this->teacher->MatProf]);

        $this->moveStudentToOtherGroup();

        $this->get($this->url('/Homework&Corrections'))->assertOk()->assertSee('Ancienne correction');
        $this->get($this->url('/Results'))->assertOk()->assertSee('Devoir du groupe')->assertSee('15,0');
        $this->get($this->url('/Programs&Courses'))->assertOk()->assertDontSee('Cours visible');
        $this->get($this->url('/Homework&Corrections'))
            ->assertOk()
            ->assertSee('Devoir autre groupe')
            ->assertSee('Devoir du groupe')
            ->assertSee('lecture seule');
        $this->get(route('Administrateur.liste-corrections'))
            ->assertOk()
            ->assertSee('ancien groupe')
            ->assertSee('Ancienne correction');
    }

    public function test_submission_of_a_previous_group_is_read_only(): void
    {
        $rendu = $this->createSubmission();
        $this->moveStudentToOtherGroup();

        $this->put($this->url("/Submissions/{$rendu->CodeRendu}"), [
            'FichierRendu' => UploadedFile::fake()->create('nouveau.pdf', 100, 'application/pdf'),
        ])->assertSessionHas('error');
        $this->delete($this->url("/Submissions/{$rendu->CodeRendu}"))->assertSessionHas('error');

        $this->assertSame('rendus/ancien.pdf', $rendu->fresh()->FichierRendu);
        Storage::disk('public')->assertExists('rendus/ancien.pdf');
    }

    public function test_unsubmitted_evaluation_of_a_previous_group_disappears(): void
    {
        $this->moveStudentToOtherGroup();

        $this->get($this->url('/Homework&Corrections'))->assertOk()->assertDontSee('Devoir du groupe');
        $this->post($this->submissionUrl($this->evaluation), [
            'FichierRendu' => UploadedFile::fake()->create('travail.pdf', 100, 'application/pdf'),
        ])->assertNotFound();
        $this->assertSame(0, Rendu::count());
    }

    public function test_rank_only_counts_current_members(): void
    {
        $leaver = $this->createStudent('parti@example.com', $this->group);
        $this->group->etudiants()->updateExistingPivot($leaver->MatEtud, ['DateFin' => now()->toDateString()]);

        $this->get($this->url('/Results'))->assertOk()->assertViewHas('classSize', 1);
    }

    public function test_student_can_update_profile_and_password(): void
    {
        $this->put($this->url('/Profile'), [
            'PrenomEtud' => 'Jeanne',
            'NomEtud' => 'Martin',
            'EmailEtud' => 'jeanne@example.com',
            'TelEtud' => '0102030405',
            'current_password' => 'secret123',
            'MdpEtud' => 'nouveaumdp',
            'MdpEtud_confirmation' => 'nouveaumdp',
        ])->assertSessionHas('success');

        $this->student->refresh();
        $this->assertSame('Jeanne', $this->student->PrenomEtud);
        $this->assertTrue(Hash::check('nouveaumdp', $this->student->MdpEtud));
    }

    public function test_profile_update_keeps_password_when_left_empty_and_rejects_taken_email(): void
    {
        $this->createStudent('pris@example.com', $this->group);
        $before = $this->student->MdpEtud;

        $this->put($this->url('/Profile'), [
            'PrenomEtud' => 'Jean',
            'NomEtud' => 'Dupont',
            'EmailEtud' => 'pris@example.com',
        ])->assertSessionHasErrors('EmailEtud');

        $this->put($this->url('/Profile'), [
            'PrenomEtud' => 'Jean',
            'NomEtud' => 'Dupont',
            'EmailEtud' => 'jean@example.com',
        ])->assertSessionHas('success');

        $this->assertSame($before, $this->student->fresh()->MdpEtud);
    }

    private function url(string $path = '', ?Etudiant $student = null): string
    {
        return $this->studentSpace($student ?? $this->student, $path);
    }

    private function submissionUrl(Evaluation $evaluation): string
    {
        return $this->url("/Homework/{$evaluation->CodeEval}/Submission");
    }

    private function createEvaluation(Cours $course, string $title, Groupe $group): Evaluation
    {
        return Evaluation::create([
            'TitreEval' => $title,
            'TypeEval' => 'devoir',
            'IdMod' => $course->IdMod,
            'MatProf' => $this->teacher->MatProf,
            'IdGroupe' => $group->IdGroupe,
        ]);
    }

    private function createStudent(string $email, Groupe $group): Etudiant
    {
        $student = Etudiant::create([
            'NomEtud' => 'Dupont',
            'PrenomEtud' => 'Jean',
            'EmailEtud' => $email,
            'MdpEtud' => Hash::make('secret123'),
        ]);
        $student->groupes()->attach($group->IdGroupe, ['DateDebut' => now()->toDateString()]);

        return $student;
    }

    private function moveStudentToOtherGroup(): void
    {
        $this->post(route('Administrateur.deplacer-etudiant', [$this->group, $this->student]), [
            'IdGroupeCible' => $this->otherGroup->IdGroupe,
        ])->assertSessionHas('success');
    }

    private function createSubmission(): Rendu
    {
        Storage::disk('public')->put('rendus/ancien.pdf', 'contenu');

        return Rendu::create([
            'FichierRendu' => 'rendus/ancien.pdf',
            'MatEtud' => $this->student->MatEtud,
            'CodeEval' => $this->evaluation->CodeEval,
        ]);
    }
}
