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
use Tests\TestCase;

class StudentEvaluationFiltersTest extends TestCase
{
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
        return ['évaluations' => ['/Homework&Corrections'], 'corrections' => ['/Corrections']];
    }

    #[DataProvider('pages')]
    public function test_the_page_offers_the_type_module_and_status_filters(string $page): void
    {
        $this->createEvaluation('Corrigé type', $this->english, 'exercice', 'corrections/a.pdf');
        $this->createEvaluation('Devoir noté', $this->safety, 'devoir', null, grade: 12);

        $this->get($this->url($page))
            ->assertOk()
            ->assertSee('src="'.asset('Elements/js/student-evaluation-filters.js').'"', false)
            ->assertSeeInOrder(['id="evaluationTypeFilter"', 'Tous', 'Exercices', 'Devoirs'], false)
            ->assertSeeInOrder(['id="evaluationModuleFilter"', 'Toutes les matières', '>Anglais<', '>Sécurité<'], false)
            ->assertSeeInOrder(['id="evaluationStatusFilter"', 'Tous', 'Corrigé', 'Pas corrigé', 'Noté', 'Pas noté'], false)
            ->assertSee('Réinitialiser les filtres')
            ->assertSee('Aucun résultat pour ces filtres.')
            ->assertDontSee('class="filter_btn active"', false);
    }

    public function test_evaluation_page_items_carry_their_filter_data(): void
    {
        $this->createEvaluation('Avec corrigé sans note', $this->english, 'exercice', 'corrections/a.pdf');
        $this->createEvaluation('Avec note sans corrigé', $this->safety, 'devoir', null, grade: 15);
        $this->createEvaluation('Rien du tout', $this->english, 'devoir');
        $this->createEvaluation('Rendu non corrigé', $this->safety, 'EXERCICE', null, submitted: true);

        $items = $this->items('/Homework&Corrections');

        $this->assertSame(
            ['data-type' => 'exercice', 'data-category' => 'Anglais', 'data-corrige' => '1', 'data-note' => '0'],
            $items['Avec corrigé sans note']
        );
        $this->assertSame(
            ['data-type' => 'devoir', 'data-category' => 'Sécurité', 'data-corrige' => '0', 'data-note' => '1'],
            $items['Avec note sans corrigé']
        );
        $this->assertSame(
            ['data-type' => 'devoir', 'data-category' => 'Anglais', 'data-corrige' => '0', 'data-note' => '0'],
            $items['Rien du tout']
        );
        $this->assertSame(
            ['data-type' => 'exercice', 'data-category' => 'Sécurité', 'data-corrige' => '0', 'data-note' => '0'],
            $items['Rendu non corrigé']
        );
    }

    public function test_corrections_page_items_carry_their_filter_data_for_both_lists(): void
    {
        $this->createEvaluation('Corrigé non noté', $this->english, 'exercice', 'corrections/a.pdf');
        $this->createEvaluation('Corrigé et noté', $this->safety, 'devoir', 'corrections/b.pdf', grade: 18);
        $this->createEvaluation('Noté sans corrigé', $this->safety, 'exercice', null, grade: 9);
        $this->createEvaluation('Invisible ici', $this->english, 'devoir');

        $page = $this->get($this->url('/Corrections'))->assertOk();
        $items = $this->items('/Corrections');

        $this->assertSame(['data-type' => 'exercice', 'data-category' => 'Anglais', 'data-corrige' => '1', 'data-note' => '0'], $items['Corrigé non noté']);
        $this->assertSame(['data-type' => 'devoir', 'data-category' => 'Sécurité', 'data-corrige' => '1', 'data-note' => '1'], $items['Corrigé et noté']);
        $this->assertSame(['data-type' => 'exercice', 'data-category' => 'Sécurité', 'data-corrige' => '0', 'data-note' => '1'], $items['Noté sans corrigé']);
        $this->assertArrayNotHasKey('Invisible ici', $items);
        $this->assertSame(2, substr_count($page->getContent(), 'data-filter-section'));
        $this->assertCount(2, $page->viewData('modules'));
    }

    public function test_corrections_page_lists_only_the_modules_it_shows(): void
    {
        $this->createEvaluation('Corrigé', $this->english, 'exercice', 'corrections/a.pdf');
        $this->createEvaluation('Sans rien', $this->safety, 'devoir');

        $this->get($this->url('/Corrections'))
            ->assertSee('<option value="Anglais">Anglais</option>', false)
            ->assertDontSee('<option value="Sécurité">', false);
    }

    /**
     * @return array<string, array<string, string>>
     */
    private function items(string $page): array
    {
        preg_match_all('/<div class="homework_item"([^>]*)>.*?<h4 class="hw_title">(.*?)<\/h4>/s', $this->get($this->url($page))->getContent(), $matches, PREG_SET_ORDER);

        $items = [];
        foreach ($matches as [, $attributes, $title]) {
            preg_match_all('/(data-[a-z]+)="([^"]*)"/', $attributes, $pairs);
            $items[html_entity_decode($title)] = array_combine($pairs[1], array_map('html_entity_decode', $pairs[2]));
        }

        return $items;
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
