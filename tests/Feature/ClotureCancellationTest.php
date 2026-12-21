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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\ConnecteAdministrateur;
use Tests\TestCase;

class ClotureCancellationTest extends TestCase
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
            'NomEtud' => 'Alice', 'PrenomEtud' => 'Test', 'EmailEtud' => 'alice@example.test', 'MdpEtud' => 'x',
            'IdForm' => $formation->IdForm, 'SessionInscription' => now()->format('Y-m'),
        ]);
        $this->group->etudiants()->attach($this->alice->MatEtud, ['DateDebut' => now()->toDateString()]);
    }

    public function test_a_teacher_cancels_their_click_while_a_colleague_has_not_clicked(): void
    {
        $this->finish($this->safetyTeacher);
        $this->assertTrue($this->group->peutAnnulerCloture($this->safetyTeacher));

        $this->cancel($this->safetyTeacher)->assertSessionHas('success', 'Votre clôture est annulée : votre module est de nouveau ouvert pour le groupe PNC A.');

        $this->assertNull($this->pivotOf($this->safetyTeacher));
        $this->assertFalse($this->group->fresh()->estTermine());
        $this->assertSame(['termines' => 0, 'total' => 2], $this->group->progressionFormateurs());
        $this->assertFalse($this->group->peutAnnulerCloture($this->safetyTeacher));
    }

    public function test_the_module_is_reopened_for_the_teacher_and_the_students(): void
    {
        $graded = $this->createEvaluation($this->safetyTeacher, $this->safety, 'Corrigé');
        $open = $this->createEvaluation($this->safetyTeacher, $this->safety, 'À rendre');
        $rendu = Rendu::create(['FichierRendu' => 'rendus/a.pdf', 'MatEtud' => $this->alice->MatEtud, 'CodeEval' => $graded->CodeEval]);
        Correction::create(['Note' => 10, 'CodeRendu' => $rendu->CodeRendu, 'MatProf' => $this->safetyTeacher->MatProf]);
        $this->finish($this->safetyTeacher);

        $this->assertTrue($this->group->moduleCloture($this->safety->IdMod));
        $this->createEvaluationRequest($this->safetyTeacher)->assertSessionHasErrors(['IdGroupe' => Groupe::MESSAGE_PROFESSEUR_TERMINE]);
        $this->gradeRequest($this->safetyTeacher, $rendu)->assertSessionHas('error', Groupe::MESSAGE_PROFESSEUR_TERMINE);
        $this->courseRequest($this->safetyTeacher)->assertSessionHasErrors(['Groupes.0' => Groupe::MESSAGE_PROFESSEUR_TERMINE]);
        $this->submitRequest($open)->assertSessionHas('error', Groupe::MESSAGE_MODULE_CLOTURE);

        $this->cancel($this->safetyTeacher);

        $this->assertFalse($this->group->moduleCloture($this->safety->IdMod));
        $this->createEvaluationRequest($this->safetyTeacher)->assertSessionHasNoErrors();
        $this->gradeRequest($this->safetyTeacher, $rendu)->assertSessionHas('success');
        $this->courseRequest($this->safetyTeacher)->assertSessionHasNoErrors();
        $this->submitRequest($open)->assertSessionHas('success');
        $this->assertDatabaseHas('rendus', ['MatEtud' => $this->alice->MatEtud, 'CodeEval' => $open->CodeEval]);
        $this->assertDatabaseHas('evaluations', ['TitreEval' => 'Nouveau']);
        $this->assertDatabaseHas('cours', ['TitreCours' => 'Nouveau cours']);
        $this->assertEquals(15, $rendu->correction()->first()->Note);
    }

    public function test_cancelling_is_refused_once_the_group_is_finished(): void
    {
        $this->finish($this->safetyTeacher);
        $this->finish($this->englishTeacher);
        $this->assertTrue($this->group->fresh()->estTermine());
        $before = DB::table('groupe_professeur')->orderBy('MatProf')->get(['MatProf', 'TermineLe'])->all();

        $this->cancel($this->safetyTeacher)->assertSessionHas('error', Groupe::MESSAGE_TERMINE);

        $this->assertFalse($this->group->peutAnnulerCloture($this->safetyTeacher));
        $this->assertEquals($before, DB::table('groupe_professeur')->orderBy('MatProf')->get(['MatProf', 'TermineLe'])->all());
        $this->assertTrue($this->group->fresh()->estTermine());
    }

    public function test_cancelling_is_refused_without_a_previous_click_or_outside_the_group(): void
    {
        $this->cancel($this->safetyTeacher)->assertSessionHas('error', 'Vous n\'avez pas terminé ce groupe.');
        $this->assertNull($this->pivotOf($this->safetyTeacher));

        $outsider = $this->createTeacher('Marc', $this->safety);
        $this->cancel($outsider)->assertNotFound();
    }

    public function test_the_last_click_wins_over_a_late_cancellation_and_keeps_the_recorded_result(): void
    {
        $evaluation = $this->createEvaluation($this->safetyTeacher, $this->safety, 'Devoir', now()->subDay());
        $this->grade($this->alice, $evaluation, 14);
        $this->finish($this->safetyTeacher);
        $this->finish($this->englishTeacher);
        $pivot = $this->group->etudiants()->whereKey($this->alice->MatEtud)->first()->pivot;
        $this->assertEquals(14, $pivot->Moyenne);

        $this->cancel($this->safetyTeacher)->assertSessionHas('error', Groupe::MESSAGE_TERMINE);

        $after = $this->group->etudiants()->whereKey($this->alice->MatEtud)->first()->pivot;
        $this->assertTrue($this->group->fresh()->estTermine());
        $this->assertEquals(14, $after->Moyenne);
        $this->assertSame('reussi', $after->Resultat);
    }

    public function test_a_cancellation_never_touches_average_and_result(): void
    {
        $this->group->etudiants()->updateExistingPivot($this->alice->MatEtud, ['Moyenne' => 12.5, 'Resultat' => 'reussi']);
        $this->finish($this->safetyTeacher);

        $this->cancel($this->safetyTeacher)->assertSessionHas('success');

        $pivot = $this->group->etudiants()->whereKey($this->alice->MatEtud)->first()->pivot;
        $this->assertEquals(12.5, $pivot->Moyenne);
        $this->assertSame('reussi', $pivot->Resultat);
    }

    public function test_the_report_disappears_after_cancelling_and_comes_back_after_a_new_click(): void
    {
        $this->finish($this->safetyTeacher);
        $this->get($this->teacherUrl($this->safetyTeacher, '/Bilan?groupe='.$this->group->IdGroupe))->assertOk();

        $this->cancel($this->safetyTeacher);

        $this->get($this->teacherUrl($this->safetyTeacher, '/Bilan?groupe='.$this->group->IdGroupe))
            ->assertRedirect('/Teacher/Mes-groupes')
            ->assertSessionHas('error');
        $this->get($this->teacherUrl($this->safetyTeacher, '/Mes-groupes'))->assertDontSee('<h3>Bilan</h3>', false);

        $this->finish($this->safetyTeacher);

        $this->get($this->teacherUrl($this->safetyTeacher, '/Bilan?groupe='.$this->group->IdGroupe))->assertOk();
    }

    public function test_averages_follow_the_single_rule_after_a_cancellation(): void
    {
        $this->createEvaluation($this->safetyTeacher, $this->safety, 'Non rendu', now()->addMonth());
        $parcours = fn () => $this->get(route('Administrateur.parcours-etudiant', $this->alice))->assertOk();

        $this->finish($this->safetyTeacher);

        $this->assertSame(0.0, $this->group->moyennesDesMembres()->get($this->alice->MatEtud));
        $this->get($this->studentSpace($this->alice, '/Results'))->assertOk()->assertSee('0,00');
        $parcours()->assertSee('Moyenne actuelle : 0,00');

        $this->cancel($this->safetyTeacher);

        $this->assertNull($this->group->moyennesDesMembres()->get($this->alice->MatEtud));
        $this->assertNull($this->get($this->studentSpace($this->alice, '/Results'))->viewData('groupCards')->first()['average']);
        $parcours()->assertSee('Moyenne actuelle : —');
    }

    public function test_the_interface_follows_the_state_and_the_admin_progress_stays_exact(): void
    {
        $space = fn () => $this->get($this->teacherUrl($this->safetyTeacher, '/Mes-groupes'))->assertOk();

        $space()->assertSee('Vous pourrez annuler tant que tous les formateurs')->assertDontSee('Annuler ma clôture');

        $this->finish($this->safetyTeacher);
        $space()
            ->assertSee('Vous avez terminé ce groupe · 1/2 formateurs')
            ->assertSee('Annuler ma clôture')
            ->assertSee('Rouvrir votre module pour ce groupe ?');
        $this->get(route('Administrateur.groupes'))->assertSee('1/2 formateurs ont terminé');

        $this->cancel($this->safetyTeacher);
        $this->get(route('Administrateur.groupes'))->assertSee('0/2 formateurs ont terminé');

        $this->finish($this->safetyTeacher);
        $this->finish($this->englishTeacher);
        $space()->assertSee('Groupe terminé')->assertDontSee('Annuler ma clôture');
    }

    private function finish(Professeur $teacher)
    {
        return $this->post($this->teacherUrl($teacher, "/Mes-groupes/{$this->group->IdGroupe}/Terminer"));
    }

    private function cancel(Professeur $teacher)
    {
        return $this->post($this->teacherUrl($teacher, "/Mes-groupes/{$this->group->IdGroupe}/Annuler-fin"));
    }

    private function teacherUrl(Professeur $teacher, string $path): string
    {
        return $this->teacherSpace($teacher, $path);
    }

    private function pivotOf(Professeur $teacher): ?string
    {
        return DB::table('groupe_professeur')->where('IdGroupe', $this->group->IdGroupe)->where('MatProf', $teacher->MatProf)->value('TermineLe');
    }

    private function createEvaluationRequest(Professeur $teacher)
    {
        return $this->post($this->teacherUrl($teacher, '/Devoirs-et-evaluations'), [
            'TitreEval' => 'Nouveau', 'TypeEval' => 'devoir', 'IdMod' => $teacher->IdMod,
            'IdGroupe' => $this->group->IdGroupe, 'DateEcheance' => now()->addDay()->format('Y-m-d\TH:i'),
        ]);
    }

    private function gradeRequest(Professeur $teacher, Rendu $rendu)
    {
        return $this->post($this->teacherUrl($teacher, "/Rendus/{$rendu->CodeRendu}/Correction"), ['Note' => 15]);
    }

    private function courseRequest(Professeur $teacher)
    {
        return $this->post($this->teacherUrl($teacher, '/Cours-et-ressources'), [
            'TitreCours' => 'Nouveau cours', 'TypeCours' => 'pdf', 'Groupes' => [$this->group->IdGroupe],
            'FichierCours' => UploadedFile::fake()->create('c.pdf', 10, 'application/pdf'),
        ]);
    }

    private function submitRequest(Evaluation $evaluation)
    {
        return $this->post($this->studentSpace($this->alice, "/Homework/{$evaluation->CodeEval}/Submission"), [
            'FichierRendu' => UploadedFile::fake()->create('r.pdf', 10, 'application/pdf'),
        ]);
    }

    private function createTeacher(string $firstName, Module $module): Professeur
    {
        return Professeur::create([
            'NomProf' => 'Test', 'PrenomProf' => $firstName, 'EmailProf' => strtolower($firstName).'@example.test',
            'MdpProf' => 'secret123', 'IdMod' => $module->IdMod,
        ]);
    }

    private function createEvaluation(Professeur $teacher, Module $module, string $title, $deadline = null): Evaluation
    {
        return Evaluation::create([
            'TitreEval' => $title, 'TypeEval' => 'devoir', 'IdMod' => $module->IdMod, 'MatProf' => $teacher->MatProf,
            'IdGroupe' => $this->group->IdGroupe, 'DateEcheance' => $deadline ?? now()->addMonth(),
        ]);
    }

    private function grade(Etudiant $student, Evaluation $evaluation, float $note): void
    {
        $rendu = Rendu::create(['FichierRendu' => 'rendus/a.pdf', 'MatEtud' => $student->MatEtud, 'CodeEval' => $evaluation->CodeEval]);
        Correction::create(['Note' => $note, 'CodeRendu' => $rendu->CodeRendu, 'MatProf' => $evaluation->MatProf]);
    }
}
