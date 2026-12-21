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
use App\Services\MoyenneEtudiant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ConnecteSelonEspace;
use Tests\TestCase;

class StudentAverageTest extends TestCase
{
    use ConnecteSelonEspace;
    use RefreshDatabase;

    private Formation $formation;

    private Module $english;

    private Module $safety;

    private Professeur $englishTeacher;

    private Professeur $safetyTeacher;

    private Groupe $group;

    private Etudiant $alice;

    private Etudiant $bob;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-10 12:00:00');
        $this->english = Module::create(['NomMod' => 'Anglais']);
        $this->safety = Module::create(['NomMod' => 'Sécurité']);
        $this->formation = Formation::create(['NomForm' => 'PNC']);
        $this->formation->modules()->attach([$this->english->IdMod, $this->safety->IdMod]);
        $this->englishTeacher = $this->createTeacher('Awa', $this->english);
        $this->safetyTeacher = $this->createTeacher('Paul', $this->safety);
        $this->group = Groupe::create(['NomGroupe' => 'PNC A', 'IdForm' => $this->formation->IdForm, 'SessionInscription' => '2026-12']);
        $this->group->professeurs()->attach($this->englishTeacher->MatProf, ['IdMod' => $this->english->IdMod]);
        $this->group->professeurs()->attach($this->safetyTeacher->MatProf, ['IdMod' => $this->safety->IdMod]);
        $this->alice = $this->createStudent('Alice');
        $this->bob = $this->createStudent('Bob');
        $this->group->etudiants()->attach([$this->alice->MatEtud, $this->bob->MatEtud], ['DateDebut' => '2026-12-01']);
    }

    /**
     * @return array<string, array{string, bool, ?string, bool, ?float}>
     */
    public static function countingRules(): array
    {
        return [
            'travail noté' => ['future', true, 'graded', false, 14.0],
            'non rendu, échéance dépassée' => ['past', false, null, false, 0.0],
            'non rendu, échéance future' => ['future', false, null, false, null],
            'non rendu, sans échéance, groupe actif' => ['none', false, null, false, null],
            'non rendu, sans échéance, groupe terminé' => ['none', false, null, true, 0.0],
            'non rendu, échéance future, groupe terminé' => ['future', false, null, true, 0.0],
            'rendu non corrigé, échéance dépassée' => ['past', true, null, false, 0.0],
            'rendu non corrigé, échéance future' => ['future', true, null, false, null],
        ];
    }

    #[DataProvider('countingRules')]
    public function test_an_evaluation_counts_only_when_graded_overdue_or_in_a_finished_group(string $deadline, bool $submitted, ?string $graded, bool $finished, ?float $expected): void
    {
        $evaluation = $this->createEvaluation('Devoir', $this->english, $this->deadline($deadline));

        if ($submitted || $graded !== null) {
            $rendu = Rendu::create(['FichierRendu' => 'rendus/a.pdf', 'MatEtud' => $this->alice->MatEtud, 'CodeEval' => $evaluation->CodeEval]);

            if ($graded !== null) {
                Correction::create(['Note' => 14, 'CodeRendu' => $rendu->CodeRendu, 'MatProf' => $this->englishTeacher->MatProf]);
            }
        }

        if ($finished) {
            $this->group->update(['TermineLe' => now()]);
        }

        $evaluations = Evaluation::query()->with('groupe')->get();
        $service = app(MoyenneEtudiant::class);

        $this->assertSame($expected, $service->generale($this->alice, $evaluations));
        $this->assertSame($expected, $service->desMembres($this->group->fresh())->get($this->alice->MatEtud));
    }

    public function test_seven_evaluations_with_three_grades_give_the_same_average_everywhere(): void
    {
        $graded = [9, 18, 14];
        foreach ($graded as $index => $note) {
            $this->grade($this->alice, $this->createEvaluation("Noté {$index}", $this->english, now()->addWeek()), $note);
        }
        foreach (range(1, 4) as $index) {
            $this->createEvaluation("Non rendu {$index}", $this->english, now()->addWeek());
        }
        $this->finishWithTeachers();

        $this->assertEquals(5.86, $this->group->etudiants()->whereKey($this->alice->MatEtud)->first()->pivot->Moyenne);
        $this->get("/Student/{$this->alice->MatEtud}/Results")->assertOk()->assertSee('5,86');
        $this->get(route('Administrateur.parcours-etudiant', $this->alice))->assertOk()->assertSee('5,86');
        $this->assertSame(5.86, $this->group->etudiants()->whereKey($this->alice->MatEtud)->first()->pivot->Moyenne + 0.0);
    }

    public function test_without_any_counted_evaluation_the_average_is_null_and_pages_still_render(): void
    {
        $this->createEvaluation('Futur', $this->english, now()->addWeek());

        $this->assertNull(app(MoyenneEtudiant::class)->desMembres($this->group)->get($this->alice->MatEtud));
        $results = $this->get("/Student/{$this->alice->MatEtud}/Results")->assertOk();
        $this->assertNull($results->viewData('groupCards')->first()['average']);
        $this->get(route('Administrateur.parcours-etudiant', $this->alice))->assertOk();
        $this->get("/Student/{$this->alice->MatEtud}")->assertOk();
    }

    public function test_the_module_average_uses_the_same_rule_on_the_student_page_and_in_the_teacher_report(): void
    {
        $first = $this->createEvaluation('Anglais 1', $this->english, now()->subDay());
        $second = $this->createEvaluation('Anglais 2', $this->english, now()->subDay());
        $this->createEvaluation('Anglais 3 non rendu', $this->english, now()->subDay());
        $this->createEvaluation('Sécurité 1', $this->safety, now()->subDay());
        $this->grade($this->alice, $first, 9);
        $this->grade($this->alice, $second, 18);
        DB::table('groupe_professeur')->where('IdGroupe', $this->group->IdGroupe)->where('MatProf', $this->englishTeacher->MatProf)->update(['TermineLe' => now()]);

        $student = $this->get("/Student/{$this->alice->MatEtud}/Results")->assertOk();
        $this->assertSame(9.0, $student->viewData('averageByModule')->get('Anglais'));
        $this->assertSame(0.0, $student->viewData('averageByModule')->get('Sécurité'));
        $student->assertSee('9,00');

        $report = $this->get("/Teacher/{$this->englishTeacher->MatProf}/Bilan")->assertOk();
        $this->assertSame(9.0, $report->viewData('rows')->firstWhere('student.NomEtud', 'Alice')['average']);
        $report->assertSee('9,00');
    }

    public function test_the_rank_follows_the_displayed_averages(): void
    {
        $first = $this->createEvaluation('Devoir 1', $this->english, now()->subDay());
        $second = $this->createEvaluation('Devoir 2', $this->english, now()->subDay());
        $this->grade($this->alice, $first, 18);
        $this->grade($this->alice, $second, 12);
        $this->grade($this->bob, $first, 10);

        $alice = $this->get("/Student/{$this->alice->MatEtud}/Results")->assertOk();
        $bob = $this->get("/Student/{$this->bob->MatEtud}/Results")->assertOk();

        $this->assertSame(15.0, $alice->viewData('groupCards')->first()['average']);
        $this->assertSame(5.0, $bob->viewData('groupCards')->first()['average']);
        $this->assertSame(1, $alice->viewData('rank'));
        $this->assertSame(2, $bob->viewData('rank'));
        $this->assertSame(2, $alice->viewData('classSize'));
    }

    public function test_the_final_result_card_appears_only_for_a_finished_group(): void
    {
        $evaluation = $this->createEvaluation('Devoir', $this->english, now()->subDay());
        $this->grade($this->alice, $evaluation, 12);

        $this->get("/Student/{$this->alice->MatEtud}/Results")->assertOk()->assertDontSee('Résultat du groupe');

        $this->finishWithTeachers();

        $this->get("/Student/{$this->alice->MatEtud}/Results")->assertOk()
            ->assertSeeInOrder(['Résultat du groupe PNC A', '12,00 / 20', 'Réussi']);
        $this->get("/Student/{$this->bob->MatEtud}/Results")->assertOk()
            ->assertSeeInOrder(['Résultat du groupe PNC A', '0,00 / 20', 'Échoué']);
    }

    public function test_the_teacher_report_uses_the_new_labels(): void
    {
        DB::table('groupe_professeur')->where('IdGroupe', $this->group->IdGroupe)->where('MatProf', $this->englishTeacher->MatProf)->update(['TermineLe' => now()]);

        $this->get("/Teacher/{$this->englishTeacher->MatProf}/Bilan")
            ->assertOk()
            ->assertSee('Résultat final de l\'étudiant (tous modules)', false)
            ->assertSee('En attente de la clôture du groupe par tous les formateurs')
            ->assertSee('Résultat du module : moyenne de l\'étudiant dans votre matière. Résultat final : moyenne de l\'étudiant sur tous les modules de la formation, enregistrée quand tous les formateurs ont terminé.', false);
    }

    public function test_the_average_formatter_uses_two_decimals_and_a_dash_for_null(): void
    {
        $this->assertSame('9,00', MoyenneEtudiant::formater(9));
        $this->assertSame('13,67', MoyenneEtudiant::formater(13.666));
        $this->assertSame('—', MoyenneEtudiant::formater(null));
    }

    public function test_the_teacher_groups_page_names_the_module_in_its_average_labels(): void
    {
        $evaluation = $this->createEvaluation('Devoir', $this->english, now()->subDay());
        $this->grade($this->alice, $evaluation, 9);

        $this->get(route('Professeur.groupes', ['professeur' => $this->englishTeacher->MatProf]))
            ->assertOk()
            ->assertSee('Moyenne en Anglais')
            ->assertSee('Moyenne de la classe en Anglais')
            ->assertSee('9,00')
            ->assertDontSee('Moyenne générale');
    }

    public function test_the_teacher_dashboard_shows_the_module_average_with_two_decimals(): void
    {
        $evaluation = $this->createEvaluation('Devoir', $this->english, now()->subDay());
        $this->grade($this->alice, $evaluation, 9);

        $this->get(route('Professeur.tableau-de-bord', ['professeur' => $this->englishTeacher->MatProf]))
            ->assertOk()
            ->assertSee('Moyenne Anglais')
            ->assertSee('moyenne de vos étudiants dans votre matière')
            ->assertSee('4,50');
    }

    public function test_the_submitted_work_count_ignores_former_groups(): void
    {
        $former = Groupe::create(['NomGroupe' => 'Ancien', 'IdForm' => $this->formation->IdForm, 'SessionInscription' => '2026-01']);
        $former->etudiants()->attach($this->alice->MatEtud, ['DateDebut' => '2026-01-05', 'DateFin' => '2026-06-01']);

        foreach (range(1, 2) as $index) {
            $this->grade($this->alice, $this->createEvaluation("Actuel {$index}", $this->english, now()->subDay()), 10);
        }
        foreach (range(1, 3) as $index) {
            $evaluation = Evaluation::create([
                'TitreEval' => "Ancien {$index}",
                'TypeEval' => 'devoir',
                'IdMod' => $this->english->IdMod,
                'MatProf' => $this->englishTeacher->MatProf,
                'IdGroupe' => $former->IdGroupe,
            ]);
            $this->grade($this->alice, $evaluation, 10);
        }

        $this->assertSame(2, $this->get("/Student/{$this->alice->MatEtud}")->assertOk()->viewData('totalSubmitted'));
    }

    public function test_the_evaluations_card_counts_corrected_work_over_all_current_evaluations(): void
    {
        foreach (range(1, 7) as $index) {
            $evaluations[] = $this->createEvaluation("Devoir {$index}", $this->english, now()->addWeek());
        }
        foreach (range(0, 2) as $index) {
            $this->grade($this->alice, $evaluations[$index], 10);
        }

        $this->get("/Student/{$this->alice->MatEtud}/Results")->assertOk()
            ->assertSee('Évaluations corrigées')
            ->assertSee('3 sur 7')
            ->assertSee('4 sans note');
    }

    public function test_the_evaluations_card_shows_zero_on_zero_without_evaluations(): void
    {
        $this->get("/Student/{$this->alice->MatEtud}/Results")->assertOk()
            ->assertSee('0 sur 0')
            ->assertDontSee('sans note');
    }

    public function test_the_progression_card_covers_only_corrected_work_and_shows_the_gain(): void
    {
        $this->grade($this->alice, $this->createEvaluation('Premier', $this->english, now()->subDay()), 9);
        $this->travel(1)->minutes();
        $this->grade($this->alice, $this->createEvaluation('Second', $this->english, now()->subDay()), 18);

        $page = $this->get("/Student/{$this->alice->MatEtud}/Results")->assertOk()
            ->assertSee('Sur vos travaux corrigés')
            ->assertSee('Moyenne des travaux corrigés')
            ->assertSee('13,50')
            ->assertSee('+4,50')
            ->assertSee('votre première note (9,0)');

        $this->createEvaluation('Non rendu', $this->english, now()->subDay());

        $after = $this->get("/Student/{$this->alice->MatEtud}/Results")->assertOk();
        $this->assertSame($page->viewData('correctedAverage'), $after->viewData('correctedAverage'));
        $this->assertSame(9.0, $after->viewData('groupCards')->first()['average']);
        $after->assertSee('13,50')->assertSee('+4,50');
    }

    public function test_the_progression_card_shows_no_gain_with_a_single_corrected_work(): void
    {
        $this->grade($this->alice, $this->createEvaluation('Unique', $this->english, now()->subDay()), 9);

        $this->get("/Student/{$this->alice->MatEtud}/Results")->assertOk()
            ->assertSee('Moyenne des travaux corrigés')
            ->assertDontSee('par rapport à votre première note');
    }

    private function deadline(string $kind): mixed
    {
        return match ($kind) {
            'past' => now()->subDay(),
            'future' => now()->addWeek(),
            default => null,
        };
    }

    private function finishWithTeachers(): void
    {
        DB::table('groupe_professeur')->where('IdGroupe', $this->group->IdGroupe)->update(['TermineLe' => now()]);
        $this->assertTrue($this->group->cloturerSiTousOntTermine());
    }

    private function createTeacher(string $name, Module $module): Professeur
    {
        return Professeur::create([
            'NomProf' => $name,
            'PrenomProf' => 'Test',
            'EmailProf' => strtolower($name).'@example.test',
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
            'SessionInscription' => '2026-12',
        ]);
    }

    private function createEvaluation(string $title, Module $module, mixed $deadline): Evaluation
    {
        return Evaluation::create([
            'TitreEval' => $title,
            'TypeEval' => 'devoir',
            'IdMod' => $module->IdMod,
            'MatProf' => $module->is($this->english) ? $this->englishTeacher->MatProf : $this->safetyTeacher->MatProf,
            'IdGroupe' => $this->group->IdGroupe,
            'DateEcheance' => $deadline,
        ]);
    }

    private function grade(Etudiant $student, Evaluation $evaluation, float $note): void
    {
        $rendu = Rendu::create(['FichierRendu' => 'rendus/a.pdf', 'MatEtud' => $student->MatEtud, 'CodeEval' => $evaluation->CodeEval]);
        Correction::create(['Note' => $note, 'CodeRendu' => $rendu->CodeRendu, 'MatProf' => $evaluation->MatProf]);
    }
}
