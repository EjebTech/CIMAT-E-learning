<?php

namespace Tests\Feature;

use App\Models\Correction;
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

class ModuleClosureTest extends TestCase
{
    use ConnecteAdministrateur;
    use RefreshDatabase;

    private Module $safety;

    private Module $english;

    private Professeur $safetyTeacher;

    private Professeur $englishTeacher;

    private Groupe $group;

    private Etudiant $alice;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->safety = Module::create(['NomMod' => 'Sécurité']);
        $this->english = Module::create(['NomMod' => 'Anglais']);
        $formation = Formation::create(['NomForm' => 'PNC']);
        $formation->modules()->attach([$this->safety->IdMod, $this->english->IdMod]);
        $this->safetyTeacher = $this->createTeacher('Awa', $this->safety);
        $this->englishTeacher = $this->createTeacher('Paul', $this->english);
        $this->group = Groupe::create(['NomGroupe' => 'PNC A', 'IdForm' => $formation->IdForm, 'SessionInscription' => now()->format('Y-m')]);
        $this->group->professeurs()->attach($this->safetyTeacher->MatProf, ['IdMod' => $this->safety->IdMod]);
        $this->group->professeurs()->attach($this->englishTeacher->MatProf, ['IdMod' => $this->english->IdMod]);
        $this->alice = Etudiant::create([
            'NomEtud' => 'Alice',
            'PrenomEtud' => 'Test',
            'EmailEtud' => 'alice@example.test',
            'MdpEtud' => 'not-used-in-this-test',
            'IdForm' => $formation->IdForm,
            'SessionInscription' => now()->format('Y-m'),
        ]);
        $this->group->etudiants()->attach($this->alice->MatEtud, ['DateDebut' => now()->toDateString()]);
    }

    public function test_the_module_is_closed_as_soon_as_its_teacher_finishes_while_the_group_stays_active(): void
    {
        $this->assertFalse($this->group->moduleCloture($this->safety->IdMod));
        $this->assertFalse($this->group->professeurATermine($this->safetyTeacher->MatProf));

        $this->finish($this->safetyTeacher);

        $this->assertTrue($this->group->moduleCloture($this->safety->IdMod));
        $this->assertTrue($this->group->professeurATermine($this->safetyTeacher->MatProf));
        $this->assertFalse($this->group->moduleCloture($this->english->IdMod));
        $this->assertFalse($this->group->fresh()->estTermine());
    }

    public function test_a_teacher_who_finished_can_no_longer_write_in_the_group_but_the_other_teacher_can(): void
    {
        $evaluation = $this->createEvaluation($this->safetyTeacher, $this->safety, 'Devoir sécurité');
        $rendu = Rendu::create(['FichierRendu' => 'rendus/a.pdf', 'MatEtud' => $this->alice->MatEtud, 'CodeEval' => $evaluation->CodeEval]);
        Correction::create(['Note' => 10, 'CodeRendu' => $rendu->CodeRendu, 'MatProf' => $this->safetyTeacher->MatProf]);
        $this->finish($this->safetyTeacher)->assertSessionHas('success');

        $space = fn (Professeur $teacher, string $path) => $this->teacherSpace($teacher, "{$path}");
        $payload = ['TitreEval' => 'Nouveau', 'TypeEval' => 'devoir', 'IdMod' => $this->safety->IdMod, 'IdGroupe' => $this->group->IdGroupe, 'DateEcheance' => now()->addDay()->format('Y-m-d\TH:i')];

        $this->post($space($this->safetyTeacher, '/Devoirs-et-evaluations'), $payload)->assertSessionHasErrors(['IdGroupe' => Groupe::MESSAGE_PROFESSEUR_TERMINE]);
        $this->put($space($this->safetyTeacher, "/Devoirs-et-evaluations/{$evaluation->CodeEval}"), [...$payload, 'TitreEval' => 'Modifié'])->assertSessionHasErrors(['IdGroupe' => Groupe::MESSAGE_PROFESSEUR_TERMINE]);
        $this->delete($space($this->safetyTeacher, "/Devoirs-et-evaluations/{$evaluation->CodeEval}"))->assertSessionHas('error', Groupe::MESSAGE_PROFESSEUR_TERMINE);
        $this->post($space($this->safetyTeacher, "/Rendus/{$rendu->CodeRendu}/Correction"), ['Note' => 18])->assertSessionHas('error', Groupe::MESSAGE_PROFESSEUR_TERMINE);
        $this->post($space($this->safetyTeacher, '/Cours-et-ressources'), [
            'TitreCours' => 'Nouveau cours', 'TypeCours' => 'pdf', 'Groupes' => [$this->group->IdGroupe],
            'FichierCours' => UploadedFile::fake()->create('c.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors(['Groupes.0' => Groupe::MESSAGE_PROFESSEUR_TERMINE]);

        $this->assertSame('Devoir sécurité', $evaluation->fresh()->TitreEval);
        $this->assertEquals(10, $rendu->correction()->first()->Note);
        $this->assertDatabaseCount('evaluations', 1);
        $this->assertDatabaseCount('cours', 0);

        $this->post($space($this->englishTeacher, '/Devoirs-et-evaluations'), [...$payload, 'IdMod' => $this->english->IdMod])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('evaluations', ['TitreEval' => 'Nouveau', 'MatProf' => $this->englishTeacher->MatProf]);
    }

    public function test_the_group_is_no_longer_offered_in_the_creation_forms_of_the_teacher_who_finished(): void
    {
        $this->finish($this->safetyTeacher);

        $evaluations = $this->get($this->teacherSpace($this->safetyTeacher, '/Devoirs-et-evaluations'))->assertOk();
        $courses = $this->get($this->teacherSpace($this->safetyTeacher, '/Cours-et-ressources'))->assertOk();
        $other = $this->get($this->teacherSpace($this->englishTeacher, '/Devoirs-et-evaluations'))->assertOk();

        $this->assertSame(0, $evaluations->viewData('createGroups')->count());
        $this->assertSame(0, $courses->viewData('createGroups')->count());
        $this->assertSame(1, $other->viewData('createGroups')->count());
    }

    public function test_the_listed_evaluations_of_a_finished_module_show_the_finished_label_instead_of_actions(): void
    {
        $this->createEvaluation($this->safetyTeacher, $this->safety, 'Devoir sécurité');
        $this->finish($this->safetyTeacher);

        $this->get($this->teacherSpace($this->safetyTeacher, '/Devoirs-et-evaluations'))
            ->assertOk()
            ->assertSee('Terminé')
            ->assertDontSee('data-modal-open="editEvaluationModal"', false);
    }

    public function test_the_administrator_cannot_touch_the_closed_module_but_can_act_on_the_others(): void
    {
        $evaluation = $this->createEvaluation($this->safetyTeacher, $this->safety, 'Devoir sécurité');
        $englishEvaluation = $this->createEvaluation($this->englishTeacher, $this->english, 'Devoir anglais');
        $englishRendu = Rendu::create(['FichierRendu' => 'rendus/b.pdf', 'MatEtud' => $this->alice->MatEtud, 'CodeEval' => $englishEvaluation->CodeEval]);
        $this->finish($this->safetyTeacher);
        $rendu = Rendu::create(['FichierRendu' => 'rendus/a.pdf', 'MatEtud' => $this->alice->MatEtud, 'CodeEval' => $evaluation->CodeEval]);
        $payload = ['TitreEval' => 'Admin', 'TypeEval' => 'devoir', 'IdGroupe' => $this->group->IdGroupe, 'DateEcheance' => now()->addDay()->format('Y-m-d\TH:i')];

        $this->post(route('Administrateur.creer-evaluation'), [...$payload, 'MatProf' => $this->safetyTeacher->MatProf])
            ->assertSessionHasErrors(['IdGroupe' => Groupe::MESSAGE_MODULE_CLOTURE]);
        $this->delete(route('Administrateur.supprimer-evaluation', $evaluation))->assertSessionHas('error', Groupe::MESSAGE_MODULE_CLOTURE);
        $this->post(route('Administrateur.enregistrer-correction', $rendu), ['Note' => 15])->assertSessionHas('error', Groupe::MESSAGE_MODULE_CLOTURE);
        $this->post(route('Administrateur.creer-cours'), [
            'TitreCours' => 'Cours admin', 'TypeCours' => 'pdf', 'MatProf' => $this->safetyTeacher->MatProf, 'Groupes' => [$this->group->IdGroupe],
            'FichierCours' => UploadedFile::fake()->create('c.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors(['Groupes.0' => Groupe::MESSAGE_MODULE_CLOTURE]);

        $this->assertDatabaseMissing('corrections', ['CodeRendu' => $rendu->CodeRendu]);
        $this->assertModelExists($evaluation);

        $this->post(route('Administrateur.creer-evaluation'), [...$payload, 'MatProf' => $this->englishTeacher->MatProf])->assertSessionHasNoErrors();
        $this->post(route('Administrateur.enregistrer-correction', $englishRendu), ['Note' => 15])->assertSessionHas('success');
        $this->assertDatabaseHas('evaluations', ['TitreEval' => 'Admin', 'IdMod' => $this->english->IdMod]);
    }

    public function test_a_student_cannot_submit_replace_or_delete_work_of_a_closed_module(): void
    {
        $safetyEvaluation = $this->createEvaluation($this->safetyTeacher, $this->safety, 'Devoir sécurité');
        $englishEvaluation = $this->createEvaluation($this->englishTeacher, $this->english, 'Devoir anglais');
        $this->finish($this->safetyTeacher);
        $rendu = Rendu::create(['FichierRendu' => 'rendus/a.pdf', 'MatEtud' => $this->alice->MatEtud, 'CodeEval' => $safetyEvaluation->CodeEval]);
        $student = fn (string $path) => $this->studentSpace($this->alice, "{$path}");
        $file = fn () => ['FichierRendu' => UploadedFile::fake()->create('r.pdf', 10, 'application/pdf')];

        $this->post($student("/Homework/{$safetyEvaluation->CodeEval}/Submission"), $file())->assertSessionHas('error', Groupe::MESSAGE_MODULE_CLOTURE);
        $this->put($student("/Submissions/{$rendu->CodeRendu}"), $file())->assertSessionHas('error', Groupe::MESSAGE_MODULE_CLOTURE);
        $this->delete($student("/Submissions/{$rendu->CodeRendu}"))->assertSessionHas('error', Groupe::MESSAGE_MODULE_CLOTURE);
        $this->assertSame('rendus/a.pdf', $rendu->fresh()->FichierRendu);

        $page = $this->get($student('/Homework&Corrections'))->assertOk()->assertSee('Module clôturé')->assertSee('Mon rendu');
        $this->assertSame(1, substr_count($page->getContent(), 'onclick="openSubmissionForm('));

        $this->post($student("/Homework/{$englishEvaluation->CodeEval}/Submission"), $file())->assertSessionHas('success');
        $this->assertDatabaseHas('rendus', ['MatEtud' => $this->alice->MatEtud, 'CodeEval' => $englishEvaluation->CodeEval]);
    }

    public function test_an_unsent_evaluation_of_a_closed_module_counts_zero_before_its_deadline(): void
    {
        $this->createEvaluation($this->safetyTeacher, $this->safety, 'Devoir sécurité', now()->addMonth());
        $this->createEvaluation($this->englishTeacher, $this->english, 'Devoir anglais', now()->addMonth());

        $this->assertNull($this->group->moyennesDesMembres()->get($this->alice->MatEtud));

        $this->finish($this->safetyTeacher);

        $this->assertSame(0.0, $this->group->moyennesDesMembres()->get($this->alice->MatEtud));
        $this->assertSame(0.0, $this->group->moyennesDesMembres($this->safety->IdMod)->get($this->alice->MatEtud));
        $this->assertNull($this->group->moyennesDesMembres($this->english->IdMod)->get($this->alice->MatEtud));
    }

    public function test_replacing_the_teacher_who_finished_reopens_the_module(): void
    {
        $this->finish($this->safetyTeacher);
        $replacement = $this->createTeacher('Nadia', $this->safety);

        $this->post(route('Administrateur.changer-professeur-module', [$this->group, $this->safety]), ['MatProf' => $replacement->MatProf])
            ->assertSessionHas('success');

        $this->assertFalse($this->group->moduleCloture($this->safety->IdMod));
        $this->post($this->teacherSpace($replacement, '/Devoirs-et-evaluations'), [
            'TitreEval' => 'Reprise', 'TypeEval' => 'devoir', 'IdMod' => $this->safety->IdMod,
            'IdGroupe' => $this->group->IdGroupe, 'DateEcheance' => now()->addDay()->format('Y-m-d\TH:i'),
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('evaluations', ['TitreEval' => 'Reprise', 'MatProf' => $replacement->MatProf]);
    }

    private function finish(Professeur $teacher)
    {
        return $this->post($this->teacherSpace($teacher, "/Mes-groupes/{$this->group->IdGroupe}/Terminer"));
    }

    private function createTeacher(string $firstName, Module $module): Professeur
    {
        return Professeur::create([
            'NomProf' => 'Test',
            'PrenomProf' => $firstName,
            'EmailProf' => strtolower($firstName).'@example.test',
            'MdpProf' => 'secret123',
            'IdMod' => $module->IdMod,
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
}
