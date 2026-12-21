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
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ConnecteSelonEspace;
use Tests\TestCase;

class StudentEvaluationFiltersTest extends TestCase
{
    use ConnecteSelonEspace;
    use RefreshDatabase;

    private Etudiant $student;

    private Professeur $teacher;

    private Groupe $group;

    private Module $english;

    private Module $safety;

    protected function setUp(): void
    {
        parent::setUp();

        $formation = Formation::create(['NomForm' => 'PNC']);
        $this->english = Module::create(['NomMod' => 'Anglais']);
        $this->safety = Module::create(['NomMod' => 'Sécurité']);
        $this->group = Groupe::create(['NomGroupe' => 'PNC A', 'IdForm' => $formation->IdForm, 'SessionInscription' => now()->format('Y-m')]);
        $this->teacher = Professeur::create([
            'NomProf' => 'Diallo',
            'PrenomProf' => 'Awa',
            'EmailProf' => 'awa@example.test',
            'MdpProf' => 'not-used-in-this-test',
            'IdMod' => $this->english->IdMod,
        ]);
        $this->student = Etudiant::create([
            'NomEtud' => 'Dupont',
            'PrenomEtud' => 'Jean',
            'EmailEtud' => 'jean@example.test',
            'MdpEtud' => 'not-used-in-this-test',
        ]);
        $this->student->groupes()->attach($this->group->IdGroupe, ['DateDebut' => '2026-12-01']);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function pages(): array
    {
        return ['évaluations' => ['/Homework&Corrections'], 'corrigés' => ['/Published-Solutions']];
    }

    #[DataProvider('pages')]
    public function test_the_page_offers_server_side_type_and_module_filters(string $page): void
    {
        $this->createEvaluation('Corrigé type', $this->english, 'exercice', 'corrections/a.pdf', grade: 10);
        $this->createEvaluation('Devoir noté', $this->safety, 'devoir', 'corrections/b.pdf', grade: 12);

        $this->get($this->url($page))
            ->assertOk()
            ->assertDontSee('student-evaluation-filters.js')
            ->assertSee('method="GET"', false)
            ->assertSeeInOrder(['id="evaluationTypeFilter"', 'Tous', 'Exercices', 'Devoirs'], false)
            ->assertSeeInOrder(['id="evaluationModuleFilter"', 'Toutes les matières', '>Anglais<', '>Sécurité<'], false)
            ->assertSee('Réinitialiser les filtres');
    }

    public function test_only_the_evaluations_page_offers_the_four_statuses(): void
    {
        $this->get($this->url('/Homework&Corrections'))
            ->assertSeeInOrder(['id="evaluationStatusFilter"', 'Tous', 'Corrigé', 'Pas corrigé', 'Noté', 'Pas noté'], false);
        $this->get($this->url('/Published-Solutions'))
            ->assertSeeInOrder(['id="evaluationStatusFilter"', 'Tous', 'Noté', 'Pas noté'], false)
            ->assertDontSee('Pas corrigé');
    }

    public function test_evaluations_are_filtered_by_type_module_and_status_together(): void
    {
        $this->createEvaluation('Avec corrigé sans note', $this->english, 'exercice', 'corrections/a.pdf');
        $this->createEvaluation('Avec note sans corrigé', $this->safety, 'devoir', null, grade: 15);
        $this->createEvaluation('Rien du tout', $this->english, 'devoir');
        $this->createEvaluation('Rendu non corrigé', $this->safety, 'EXERCICE', null, submitted: true);

        $page = '/Homework&Corrections';

        $this->assertEqualsCanonicalizing(['Avec corrigé sans note', 'Rendu non corrigé'], $this->titles($page, ['type' => 'exercice']));
        $this->assertEqualsCanonicalizing(['Avec note sans corrigé', 'Rendu non corrigé'], $this->titles($page, ['matiere' => $this->safety->IdMod]));
        $this->assertSame(['Avec corrigé sans note'], $this->titles($page, ['statut' => 'corrige']));
        $this->assertEqualsCanonicalizing(['Avec note sans corrigé', 'Rien du tout', 'Rendu non corrigé'], $this->titles($page, ['statut' => 'pas-corrige']));
        $this->assertSame(['Avec note sans corrigé'], $this->titles($page, ['statut' => 'note']));
        $this->assertEqualsCanonicalizing(['Avec corrigé sans note', 'Rien du tout', 'Rendu non corrigé'], $this->titles($page, ['statut' => 'pas-note']));
        $this->assertSame(['Avec note sans corrigé'], $this->titles($page, ['type' => 'devoir', 'matiere' => $this->safety->IdMod, 'statut' => 'note']));
        $this->assertSame(['Rien du tout'], $this->titles($page, ['q' => 'rien', 'type' => 'devoir']));
        $this->assertEqualsCanonicalizing(['Avec corrigé sans note', 'Rien du tout'], $this->titles($page, ['q' => 'anglais']));
        $this->assertCount(4, $this->titles($page, ['type' => 'inconnu', 'statut' => 'inconnu', 'matiere' => 'abc']));
    }

    public function test_no_result_message_appears_only_for_an_empty_filtered_list(): void
    {
        $this->createEvaluation('Seul', $this->english, 'exercice');

        $this->get($this->url('/Homework&Corrections'))->assertDontSee('Aucun résultat pour ces filtres.');
        $this->get($this->url('/Homework&Corrections?type=devoir'))->assertSee('Aucun résultat pour ces filtres.');
    }

    public function test_evaluations_are_paginated_and_filters_survive_page_changes(): void
    {
        foreach (range(1, 12) as $number) {
            $this->createEvaluation("Exercice {$number}", $this->english, 'exercice');
        }
        $this->createEvaluation('Devoir unique', $this->english, 'devoir');

        $first = $this->get($this->url('/Homework&Corrections'))->assertOk();
        $this->assertCount(10, $first->viewData('evaluations'));
        $this->assertSame(13, $first->viewData('evaluations')->total());
        $first->assertSee('class="space_pagination"', false)->assertSee('Page 2');

        $this->assertCount(3, $this->titles('/Homework&Corrections', ['page' => 2]));

        $filtered = $this->get($this->url('/Homework&Corrections?type=exercice'))->assertOk();
        $this->assertSame(12, $filtered->viewData('evaluations')->total());
        $filtered->assertSee('type=exercice&amp;page=2', false);
        $this->assertCount(2, $this->titles('/Homework&Corrections', ['type' => 'exercice', 'page' => 2]));
    }

    public function test_the_corrections_page_no_longer_exists(): void
    {
        $this->get($this->url('/Corrections'))->assertNotFound();
        $this->get($this->url('/Homework&Corrections'))->assertDontSee('Mes corrections');
    }

    public function test_published_solutions_have_their_own_filtered_and_paginated_page(): void
    {
        $this->createEvaluation('Corrigé non noté', $this->english, 'exercice', 'corrections/a.pdf');
        $this->createEvaluation('Corrigé et noté', $this->safety, 'devoir', 'corrections/b.pdf', grade: 18);
        $this->createEvaluation('Noté sans corrigé', $this->safety, 'exercice', null, grade: 9);
        foreach (range(1, 9) as $number) {
            $this->createEvaluation("Autre corrigé {$number}", $this->english, 'devoir', "corrections/{$number}.pdf");
        }

        $page = $this->get($this->url('/Published-Solutions'))->assertOk()
            ->assertSee('Voir le corrigé')
            ->assertDontSee('Mes corrections')
            ->assertDontSee('Noté sans corrigé');

        $this->assertSame(11, $page->viewData('corriges')->total());
        $this->assertCount(10, $page->viewData('corriges'));
        $this->assertSame(['Corrigé et noté'], $this->titles('/Published-Solutions', ['statut' => 'note']));
        $this->assertCount(10, $this->titles('/Published-Solutions', ['statut' => 'pas-note']));
        $this->assertSame(['Corrigé non noté'], $this->titles('/Published-Solutions', ['q' => 'non noté']));
    }

    public function test_the_student_menu_has_published_solutions_but_no_corrections_entry(): void
    {
        $this->get($this->url('/Homework&Corrections'))
            ->assertSee('href="'.route('Etudiant.corriges', $this->student).'"', false)
            ->assertDontSee('<h3>Corrections</h3>', false);
    }

    /**
     * Titres affichés par une page, dans l'ordre.
     *
     * @param  array<string, mixed>  $query
     * @return array<int, string>
     */
    private function titles(string $page, array $query = []): array
    {
        $url = $this->url($page).(str_contains($page, '?') ? '&' : '?').http_build_query($query);
        preg_match_all('/<h4 class="hw_title">(.*?)<\/h4>/s', $this->get($url)->getContent(), $matches);

        return array_map(fn (string $title) => html_entity_decode(trim($title)), $matches[1]);
    }

    private function createEvaluation(string $title, Module $module, string $type, ?string $correctionFile = null, ?int $grade = null, bool $submitted = false): Evaluation
    {
        $evaluation = Evaluation::create([
            'TitreEval' => $title,
            'TypeEval' => $type,
            'IdMod' => $module->IdMod,
            'MatProf' => $this->teacher->MatProf,
            'IdGroupe' => $this->group->IdGroupe,
            'FichierCorrection' => $correctionFile,
        ]);

        if ($grade !== null || $submitted) {
            $rendu = Rendu::create(['FichierRendu' => 'rendus/a.pdf', 'MatEtud' => $this->student->MatEtud, 'CodeEval' => $evaluation->CodeEval]);

            if ($grade !== null) {
                Correction::create(['Note' => $grade, 'CodeRendu' => $rendu->CodeRendu, 'MatProf' => $this->teacher->MatProf]);
            }
        }

        return $evaluation;
    }

    private function url(string $path): string
    {
        return "/Student/{$this->student->MatEtud}{$path}";
    }
}
