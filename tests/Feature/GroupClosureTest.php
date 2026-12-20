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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GroupClosureTest extends TestCase
{
    use RefreshDatabase;

    private Formation $formation;

    private Module $safety;

    private Module $english;

    private Professeur $safetyTeacher;

    private Professeur $englishTeacher;

    private Groupe $group;

    private Etudiant $alice;

    private Etudiant $bob;

    protected function setUp(): void
    {
        parent::setUp();

        $this->safety = Module::create(['NomMod' => 'Sécurité']);
        $this->english = Module::create(['NomMod' => 'Anglais']);
        $this->formation = Formation::create(['NomForm' => 'PNC']);
        $this->formation->modules()->attach([$this->safety->IdMod, $this->english->IdMod]);
        $this->safetyTeacher = $this->createTeacher('Awa', 'Diallo', $this->safety);
        $this->englishTeacher = $this->createTeacher('Paul', 'Kouassi', $this->english);
        $this->group = Groupe::create([
            'NomGroupe' => 'PNC A',
            'IdForm' => $this->formation->IdForm,
            'SessionInscription' => now()->format('Y-m'),
            'SessionFin' => now()->addMonths(2)->format('Y-m'),
        ]);
        $this->group->professeurs()->attach($this->safetyTeacher->MatProf, ['IdMod' => $this->safety->IdMod]);
        $this->group->professeurs()->attach($this->englishTeacher->MatProf, ['IdMod' => $this->english->IdMod]);
        $this->alice = $this->createStudent('Alice');
        $this->bob = $this->createStudent('Bob');
        $this->group->etudiants()->attach([$this->alice->MatEtud, $this->bob->MatEtud], ['DateDebut' => now()->toDateString()]);
    }

    public function test_the_group_closes_only_when_every_teacher_has_finished(): void
    {
        $this->finish($this->safetyTeacher)->assertSessionHas('success');

        $this->assertFalse($this->group->fresh()->estTermine());
        $this->assertSame(['termines' => 1, 'total' => 2], $this->group->progressionFormateurs());

        $this->finish($this->englishTeacher)->assertSessionHas('success');

        $group = $this->group->fresh();
        $this->assertTrue($group->estTermine());
        $this->assertNotNull($group->TermineLe);
        $this->assertSame(0, Groupe::query()->actifs()->whereKey($group->IdGroupe)->count());
    }

    public function test_closing_records_the_average_and_result_of_every_current_member(): void
    {
        $evaluation = $this->createEvaluation($this->safetyTeacher, $this->safety, 'Devoir 1');
        $second = $this->createEvaluation($this->safetyTeacher, $this->safety, 'Devoir 2');
        $this->grade($this->alice, $evaluation, 18);
        $this->grade($this->alice, $second, 4);
        $this->grade($this->bob, $evaluation, 5);
        $former = $this->createStudent('Ancien');
        $this->group->etudiants()->attach($former->MatEtud, ['DateDebut' => '2026-01-01', 'DateFin' => '2026-02-01']);

        $this->finish($this->safetyTeacher);
        $this->finish($this->englishTeacher);

        $this->assertMembership($this->alice, '11.00', 'reussi');
        $this->assertMembership($this->bob, '2.50', 'echoue');
        $this->assertMembership($former, null, null);
    }

    public function test_the_average_counts_a_missing_grade_as_zero_and_uses_ten_as_the_threshold(): void
    {
        $first = $this->createEvaluation($this->safetyTeacher, $this->safety, 'Devoir 1', now()->subDay());
        $second = $this->createEvaluation($this->englishTeacher, $this->english, 'Devoir 2', now()->subDay());
        $this->grade($this->alice, $first, 20);
        $this->grade($this->bob, $first, 19.98);
        $this->grade($this->bob, $second, 0);
        $submitted = $this->createStudent('Charlie');
        $this->group->etudiants()->attach($submitted->MatEtud, ['DateDebut' => now()->toDateString()]);
        Rendu::create(['FichierRendu' => 'rendus/a.pdf', 'MatEtud' => $submitted->MatEtud, 'CodeEval' => $first->CodeEval]);

        $averages = $this->group->moyennesDesMembres();

        $this->assertSame(10.0, $averages[$this->alice->MatEtud]);
        $this->assertSame(9.99, $averages[$this->bob->MatEtud]);
        $this->assertSame(0.0, $averages[$submitted->MatEtud]);
        $this->assertSame('reussi', Groupe::resultatPour(10.0));
        $this->assertSame('echoue', Groupe::resultatPour(9.99));
        $this->assertNull(Groupe::resultatPour(null));
    }

    public function test_a_group_without_evaluation_keeps_a_null_average_and_result(): void
    {
        $this->finish($this->safetyTeacher);
        $this->finish($this->englishTeacher);

        $this->assertTrue($this->group->fresh()->estTermine());
        $this->assertMembership($this->alice, null, null);
        $this->assertMembership($this->bob, null, null);
    }

    public function test_a_teacher_can_cancel_before_the_closure_but_not_after(): void
    {
        $this->finish($this->safetyTeacher);
        $this->cancel($this->safetyTeacher)->assertSessionHas('success');

        $this->assertSame(0, $this->group->progressionFormateurs()['termines']);

        $this->finish($this->safetyTeacher);
        $this->finish($this->englishTeacher);
        $this->cancel($this->safetyTeacher)->assertSessionHas('error', Groupe::MESSAGE_TERMINE);

        $this->assertSame(2, $this->group->progressionFormateurs()['termines']);
        $this->assertTrue($this->group->fresh()->estTermine());
    }

    public function test_finishing_is_refused_while_a_submission_of_the_module_is_uncorrected(): void
    {
        $evaluation = $this->createEvaluation($this->safetyTeacher, $this->safety, 'Devoir 1');
        Rendu::create(['FichierRendu' => 'rendus/a.pdf', 'MatEtud' => $this->alice->MatEtud, 'CodeEval' => $evaluation->CodeEval]);

        $this->finish($this->safetyTeacher)->assertSessionHas('error', 'Il reste 1 rendu(s) à corriger avant de terminer.');
        $this->assertSame(0, $this->group->progressionFormateurs()['termines']);

        // Le rendu d'un autre module ne bloque pas ce formateur.
        $this->finish($this->englishTeacher)->assertSessionHas('success');
    }

    public function test_a_teacher_outside_the_group_cannot_finish_it(): void
    {
        $outsider = $this->createTeacher('Marc', 'Yao', $this->safety);

        $this->finish($outsider)->assertNotFound();
        $this->cancel($outsider)->assertNotFound();
    }

    public function test_the_closing_button_and_progress_show_on_my_groups_page(): void
    {
        $page = $this->get($this->teacherUrl($this->safetyTeacher, '/Mes-groupes'))->assertOk();
        $page->assertSee('Terminer le groupe')->assertSee('Terminer le groupe PNC A ?', false);

        $this->finish($this->safetyTeacher);

        $this->get($this->teacherUrl($this->safetyTeacher, '/Mes-groupes'))
            ->assertSee('Terminé par vous · en attente des autres formateurs (1/2)')
            ->assertSee('Annuler ma clôture');

        $this->finish($this->englishTeacher);

        $this->get($this->teacherUrl($this->safetyTeacher, '/Mes-groupes'))
            ->assertOk()
            ->assertSee('class="group_status_badge">Terminé', false)
            ->assertDontSee('Annuler ma clôture');
    }

    public function test_removing_the_last_unfinished_teacher_closes_the_group(): void
    {
        $this->finish($this->safetyTeacher);

        $this->delete(route('Administrateur.retirer-professeur-module', [$this->group, $this->english]))->assertSessionHas('success');

        $this->assertTrue($this->group->fresh()->estTermine());
    }

    public function test_replacing_a_teacher_starts_without_a_finish_and_a_finished_replacement_still_needs_the_others(): void
    {
        $this->finish($this->safetyTeacher);
        $replacement = $this->createTeacher('Nadia', 'Soro', $this->english);

        $this->post(route('Administrateur.changer-professeur-module', [$this->group, $this->english]), ['MatProf' => $replacement->MatProf])
            ->assertSessionHas('success');

        $this->assertFalse($this->group->fresh()->estTermine());
        $this->assertNull(DB::table('groupe_professeur')->where('IdGroupe', $this->group->IdGroupe)->where('MatProf', $replacement->MatProf)->value('TermineLe'));
    }

    public function test_replacing_the_only_unfinished_teacher_by_removal_of_a_finished_one_closes_the_group(): void
    {
        $this->finish($this->safetyTeacher);

        $this->delete(route('Administrateur.retirer-professeur-module', [$this->group, $this->english]));

        $this->assertTrue($this->group->fresh()->estTermine());
    }

    public function test_an_inactive_group_refuses_teacher_writes(): void
    {
        $evaluation = $this->createEvaluation($this->safetyTeacher, $this->safety, 'Devoir 1');
        $rendu = Rendu::create(['FichierRendu' => 'rendus/a.pdf', 'MatEtud' => $this->alice->MatEtud, 'CodeEval' => $evaluation->CodeEval]);
        $other = $this->createEvaluation($this->safetyTeacher, $this->safety, 'Sans rendu');
        $course = Cours::create(['TitreCours' => 'Cours', 'TypeCours' => 'pdf', 'IdMod' => $this->safety->IdMod, 'MatProf' => $this->safetyTeacher->MatProf]);
        $course->groupes()->attach($this->group->IdGroupe);
        Correction::create(['Note' => 10, 'CodeRendu' => $rendu->CodeRendu, 'MatProf' => $this->safetyTeacher->MatProf]);
        $this->close();

        $space = fn (string $path) => $this->teacherUrl($this->safetyTeacher, $path);
        $evaluationPayload = ['TitreEval' => 'Nouveau', 'TypeEval' => 'devoir', 'IdGroupe' => $this->group->IdGroupe, 'DateEcheance' => now()->addDay()->format('Y-m-d\TH:i')];

        $this->post($space('/Devoirs-et-evaluations'), $evaluationPayload)->assertSessionHasErrors(['IdGroupe' => Groupe::MESSAGE_TERMINE]);
        $this->put($space("/Devoirs-et-evaluations/{$other->CodeEval}"), [...$evaluationPayload, 'TitreEval' => 'Modifié'])->assertSessionHasErrors(['IdGroupe' => Groupe::MESSAGE_TERMINE]);
        $this->delete($space("/Devoirs-et-evaluations/{$other->CodeEval}"))->assertSessionHas('error', Groupe::MESSAGE_TERMINE);
        $this->post($space("/Rendus/{$rendu->CodeRendu}/Correction"), ['Note' => 12])->assertSessionHas('error', Groupe::MESSAGE_TERMINE);
        $this->post($space("/Devoirs-et-evaluations/{$other->CodeEval}/Fichier-correction"), ['FichierCorrection' => UploadedFile::fake()->create('c.pdf', 10, 'application/pdf')])
            ->assertSessionHas('error', Groupe::MESSAGE_TERMINE);
        $this->post($space('/Cours-et-ressources'), [
            'TitreCours' => 'Nouveau cours', 'TypeCours' => 'pdf', 'Groupes' => [$this->group->IdGroupe],
            'FichierCours' => UploadedFile::fake()->create('c.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors(['Groupes.0' => Groupe::MESSAGE_TERMINE]);
        $this->delete($space("/Cours-et-ressources/{$course->IdCours}"))->assertSessionHas('error', Groupe::MESSAGE_TERMINE);

        $this->assertDatabaseCount('evaluations', 2);
        $this->assertSame('Sans rendu', $other->fresh()->TitreEval);
        $this->assertEquals(10, Correction::sole()->Note);
        $this->assertModelExists($course);
    }

    public function test_an_inactive_group_is_not_offered_in_teacher_creation_forms_and_actions_are_replaced_by_a_badge(): void
    {
        $this->createEvaluation($this->safetyTeacher, $this->safety, 'Devoir 1');
        $this->close();

        $page = $this->get($this->teacherUrl($this->safetyTeacher, '/Devoirs-et-evaluations'))->assertOk()->assertSee('Groupe terminé');

        $this->assertSame(0, $page->viewData('createGroups')->count());
    }

    public function test_an_inactive_group_refuses_administrator_writes_but_still_lets_students_leave(): void
    {
        $evaluation = $this->createEvaluation($this->safetyTeacher, $this->safety, 'Devoir 1');
        $rendu = Rendu::create(['FichierRendu' => 'rendus/a.pdf', 'MatEtud' => $this->alice->MatEtud, 'CodeEval' => $evaluation->CodeEval]);
        $this->grade($this->bob, $evaluation, 14);
        $course = Cours::create(['TitreCours' => 'Cours', 'TypeCours' => 'pdf', 'IdMod' => $this->safety->IdMod, 'MatProf' => $this->safetyTeacher->MatProf]);
        $course->groupes()->attach($this->group->IdGroupe);
        Correction::create(['Note' => 8, 'CodeRendu' => $rendu->CodeRendu, 'MatProf' => $this->safetyTeacher->MatProf]);
        $this->close();
        $newcomer = $this->createStudent('Retardataire');
        $replacement = $this->createTeacher('Nadia', 'Soro', $this->safety);

        $this->post(route('Administrateur.creer-evaluation'), [
            'TitreEval' => 'Admin', 'TypeEval' => 'devoir', 'IdGroupe' => $this->group->IdGroupe,
            'MatProf' => $this->safetyTeacher->MatProf, 'DateEcheance' => now()->addDay()->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors(['IdGroupe' => Groupe::MESSAGE_TERMINE]);
        $this->post(route('Administrateur.enregistrer-correction', $rendu), ['Note' => 19])->assertSessionHas('error', Groupe::MESSAGE_TERMINE);
        $this->delete(route('Administrateur.supprimer-cours', $course))->assertSessionHas('error', Groupe::MESSAGE_TERMINE);
        $this->post(route('Administrateur.ajouter-etudiants', $this->group), ['Etudiants' => [$newcomer->MatEtud]])->assertSessionHas('error', Groupe::MESSAGE_TERMINE);
        $this->post(route('Administrateur.changer-professeur-module', [$this->group, $this->safety]), ['MatProf' => $replacement->MatProf])->assertSessionHas('error', Groupe::MESSAGE_TERMINE);
        $this->delete(route('Administrateur.retirer-professeur-module', [$this->group, $this->safety]))->assertSessionHas('error', Groupe::MESSAGE_TERMINE);

        $this->assertEquals(8, $rendu->correction()->first()->Note);
        $this->assertSame(2, $this->group->professeurs()->count());
        $this->get(route('Administrateur.etudiants-du-groupe', $this->group))->assertOk()->assertSee('Groupe terminé')->assertDontSee('Ajouter au groupe');

        $this->delete(route('Administrateur.retirer-etudiant', [$this->group, $this->bob]))->assertSessionHas('success');
        $this->assertDatabaseHas('etudiant_groupe', ['MatEtud' => $this->bob->MatEtud, 'IdGroupe' => $this->group->IdGroupe, 'Resultat' => 'reussi']);
    }

    public function test_a_student_keeps_the_finished_group_in_read_only_but_loses_its_courses_and_submissions(): void
    {
        $evaluation = $this->createEvaluation($this->safetyTeacher, $this->safety, 'Devoir ouvert', now()->addWeek());
        $submitted = $this->createEvaluation($this->safetyTeacher, $this->safety, 'Devoir rendu', now()->addWeek());
        $rendu = Rendu::create(['FichierRendu' => 'rendus/a.pdf', 'MatEtud' => $this->alice->MatEtud, 'CodeEval' => $submitted->CodeEval]);
        Correction::create(['Note' => 12, 'CodeRendu' => $rendu->CodeRendu, 'MatProf' => $this->safetyTeacher->MatProf]);
        $course = Cours::create(['TitreCours' => 'Cours du groupe', 'TypeCours' => 'pdf', 'IdMod' => $this->safety->IdMod, 'MatProf' => $this->safetyTeacher->MatProf]);
        $course->groupes()->attach($this->group->IdGroupe);
        $student = fn (string $path) => "/Student/{$this->alice->MatEtud}{$path}";

        $this->get($student('/Programs&Courses'))->assertSee('Cours du groupe');
        $this->get($student('/Homework&Corrections'))->assertSee('onclick="openSubmissionForm(', false);

        $this->close();
        Storage::fake('public');

        $this->get($student('/Programs&Courses'))->assertOk()->assertDontSee('Cours du groupe');
        $this->get($student('/Homework&Corrections'))
            ->assertOk()
            ->assertSee('Devoir ouvert')
            ->assertSee('Groupe terminé · lecture seule')
            ->assertDontSee('onclick="openSubmissionForm(', false)
            ->assertDontSee('Vous n\'avez pas rendu le corrigé à temps.', false);
        $this->get($student('/Results'))->assertOk();
        $this->get($student(''))->assertOk();

        $this->post($student("/Homework/{$evaluation->CodeEval}/Submission"), ['FichierRendu' => UploadedFile::fake()->create('r.pdf', 10, 'application/pdf')])
            ->assertSessionHas('error', Groupe::MESSAGE_TERMINE);
        $this->put($student("/Submissions/{$rendu->CodeRendu}"), ['FichierRendu' => UploadedFile::fake()->create('r.pdf', 10, 'application/pdf')])
            ->assertSessionHas('error', Groupe::MESSAGE_TERMINE);
        $this->delete($student("/Submissions/{$rendu->CodeRendu}"))->assertSessionHas('error', Groupe::MESSAGE_TERMINE);

        $this->assertDatabaseCount('rendus', 1);
        $this->assertModelExists($rendu);
    }

    public function test_the_report_link_and_page_exist_only_for_a_teacher_who_has_finished_a_group(): void
    {
        $this->get($this->teacherUrl($this->safetyTeacher, '/Mes-groupes'))->assertDontSee('<h3>Bilan</h3>', false);
        $this->get($this->teacherUrl($this->safetyTeacher, '/Bilan'))->assertNotFound();

        $this->finish($this->safetyTeacher);

        $this->get($this->teacherUrl($this->safetyTeacher, '/Mes-groupes'))->assertSee('<h3>Bilan</h3>', false);
        $this->get($this->teacherUrl($this->safetyTeacher, '/Bilan'))->assertOk()->assertSee('Groupe en cours de clôture : 1 formateur sur 2 a terminé');
        $this->get($this->teacherUrl($this->englishTeacher, '/Bilan'))->assertNotFound();
        $this->get($this->teacherUrl($this->englishTeacher, '/Mes-groupes'))->assertDontSee('<h3>Bilan</h3>', false);
    }

    public function test_the_report_waits_for_the_closure_then_shows_the_recorded_final_result(): void
    {
        $evaluation = $this->createEvaluation($this->safetyTeacher, $this->safety, 'Devoir 1', now()->subDay());
        $this->grade($this->alice, $evaluation, 16);
        $this->finish($this->safetyTeacher);

        $this->get($this->teacherUrl($this->safetyTeacher, '/Bilan'))
            ->assertOk()
            ->assertSee('En attente de la clôture du groupe')
            ->assertSee('16,00')
            ->assertSee('0,00');

        $this->finish($this->englishTeacher);

        $this->get($this->teacherUrl($this->safetyTeacher, '/Bilan'))
            ->assertDontSee('En attente de la clôture du groupe')
            ->assertSee('Groupe terminé le '.now()->format('d/m/Y'))
            ->assertSee('Réussi');
    }

    public function test_the_module_report_is_computed_live_with_zero_for_missing_grades_sorted_and_filterable(): void
    {
        $first = $this->createEvaluation($this->safetyTeacher, $this->safety, 'Devoir 1', now()->subDay());
        $second = $this->createEvaluation($this->safetyTeacher, $this->safety, 'Devoir 2', now()->subDay());
        $this->createEvaluation($this->englishTeacher, $this->english, 'Anglais', now()->subDay());
        $this->grade($this->alice, $first, 20);
        $this->grade($this->alice, $second, 0);
        $this->grade($this->bob, $first, 19.98);
        $this->finish($this->safetyTeacher);

        $page = $this->get($this->teacherUrl($this->safetyTeacher, '/Bilan'))->assertOk();
        $rows = $page->viewData('rows');

        $this->assertSame([10.0, 9.99], $rows->pluck('average')->all());
        $this->assertSame(['reussi', 'echoue'], $rows->pluck('result')->all());
        $this->assertSame(1, $page->viewData('summary')['passed']);
        $this->assertSame(1, $page->viewData('summary')['failed']);
        $this->assertSame(50.0, (float) $page->viewData('summary')['rate']);

        $this->assertSame(['Alice'], $this->get($this->teacherUrl($this->safetyTeacher, '/Bilan?statut=reussi'))->viewData('rows')->pluck('student.NomEtud')->all());
        $this->assertSame(['Bob'], $this->get($this->teacherUrl($this->safetyTeacher, '/Bilan?statut=echoue'))->viewData('rows')->pluck('student.NomEtud')->all());

        // Une note ajoutée ensuite change aussitôt la moyenne du module : le calcul n'est jamais figé.
        $this->grade($this->bob, $second, 20);
        $this->assertSame(19.99, $this->get($this->teacherUrl($this->safetyTeacher, '/Bilan'))->viewData('rows')->firstWhere('student.NomEtud', 'Bob')['average']);
    }

    public function test_the_report_says_when_the_module_has_no_evaluation(): void
    {
        $this->finish($this->safetyTeacher);

        $page = $this->get($this->teacherUrl($this->safetyTeacher, '/Bilan'))->assertOk()->assertSee('Aucune évaluation');

        $this->assertNull($page->viewData('rows')->first()['average']);
        $this->assertNull($page->viewData('rows')->first()['result']);
    }

    public function test_a_teacher_never_sees_the_report_of_someone_elses_group_and_cancelling_removes_the_group(): void
    {
        $otherGroup = Groupe::create(['NomGroupe' => 'Autre', 'IdForm' => $this->formation->IdForm, 'SessionInscription' => now()->format('Y-m')]);
        $otherGroup->professeurs()->attach($this->englishTeacher->MatProf, ['IdMod' => $this->english->IdMod, 'TermineLe' => now()]);
        $this->finish($this->safetyTeacher);

        $this->get($this->teacherUrl($this->safetyTeacher, "/Bilan?groupe={$otherGroup->IdGroupe}"))->assertNotFound();
        $this->get($this->teacherUrl($this->safetyTeacher, "/Bilan?groupe={$this->group->IdGroupe}"))->assertOk();

        $this->cancel($this->safetyTeacher);

        $this->get($this->teacherUrl($this->safetyTeacher, '/Bilan'))->assertNotFound();
    }

    public function test_a_grade_above_twenty_is_refused(): void
    {
        $evaluation = $this->createEvaluation($this->safetyTeacher, $this->safety, 'Devoir 1');
        $rendu = Rendu::create(['FichierRendu' => 'rendus/a.pdf', 'MatEtud' => $this->alice->MatEtud, 'CodeEval' => $evaluation->CodeEval]);

        $this->post($this->teacherUrl($this->safetyTeacher, "/Rendus/{$rendu->CodeRendu}/Correction"), ['Note' => 21])
            ->assertSessionHasErrors(['Note' => 'La note ne peut pas dépasser 20.']);
    }

    private function finish(Professeur $teacher)
    {
        return $this->post($this->teacherUrl($teacher, "/Mes-groupes/{$this->group->IdGroupe}/Terminer"));
    }

    private function cancel(Professeur $teacher)
    {
        return $this->delete($this->teacherUrl($teacher, "/Mes-groupes/{$this->group->IdGroupe}/Terminer"));
    }

    private function close(): void
    {
        $this->finish($this->safetyTeacher);
        $this->finish($this->englishTeacher);
        $this->assertTrue($this->group->fresh()->estTermine());
    }

    private function teacherUrl(Professeur $teacher, string $path): string
    {
        return "/Teacher/{$teacher->MatProf}{$path}";
    }

    private function assertMembership(Etudiant $student, ?string $average, ?string $result): void
    {
        $pivot = $this->group->etudiants()->whereKey($student->MatEtud)->first()->pivot;

        $this->assertSame($average, $pivot->Moyenne === null ? null : number_format((float) $pivot->Moyenne, 2, '.', ''));
        $this->assertSame($result, $pivot->Resultat);
    }

    private function createTeacher(string $firstName, string $lastName, Module $module): Professeur
    {
        return Professeur::create([
            'NomProf' => $lastName,
            'PrenomProf' => $firstName,
            'EmailProf' => strtolower($firstName.'.'.$lastName).'@example.test',
            'MdpProf' => 'secret123',
            'IdMod' => $module->IdMod,
        ]);
    }

    private function createStudent(string $name): Etudiant
    {
        return Etudiant::create([
            'NomEtud' => $name,
            'PrenomEtud' => 'Test',
            'EmailEtud' => strtolower($name).'@example.test',
            'MdpEtud' => 'not-used-in-this-test',
            'IdForm' => $this->formation->IdForm,
            'SessionInscription' => now()->format('Y-m'),
        ]);
    }

    private function createEvaluation(Professeur $teacher, Module $module, string $title, $deadline = null): Evaluation
    {
        return Evaluation::create([
            'TitreEval' => $title,
            'TypeEval' => 'devoir',
            'IdMod' => $module->IdMod,
            'MatProf' => $teacher->MatProf,
            'IdGroupe' => $this->group->IdGroupe,
            'DateEcheance' => $deadline ?? now()->addMonth(),
        ]);
    }

    private function grade(Etudiant $student, Evaluation $evaluation, float $note): void
    {
        $rendu = Rendu::create(['FichierRendu' => 'rendus/a.pdf', 'MatEtud' => $student->MatEtud, 'CodeEval' => $evaluation->CodeEval]);
        Correction::create(['Note' => $note, 'CodeRendu' => $rendu->CodeRendu, 'MatProf' => $evaluation->MatProf]);
    }
}
