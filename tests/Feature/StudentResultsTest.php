<?php

namespace Tests\Feature;

use App\Models\Correction;
use App\Models\Etudiant;
use App\Models\Evaluation;
use App\Models\Formation;
use App\Models\Groupe;
use App\Models\Rendu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\ConnecteAdministrateur;
use Tests\TestCase;

class StudentResultsTest extends TestCase
{
    use ConnecteAdministrateur;
    use RefreshDatabase;

    private Etudiant $student;

    private Groupe $first;

    private Groupe $second;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-10');
        $formation = Formation::create(['NomForm' => 'PNC']);
        $this->first = Groupe::create(['NomGroupe' => 'Groupe A', 'IdForm' => $formation->IdForm, 'SessionInscription' => '2026-12']);
        $this->second = Groupe::create(['NomGroupe' => 'Groupe B', 'IdForm' => $formation->IdForm, 'SessionInscription' => '2026-12']);
        $this->student = Etudiant::create([
            'nom' => 'Koné',
            'prenom' => 'Aïcha',
            'email' => 'aicha@example.test',
            'password' => 'not-used-in-this-test',
            'formation_id' => $formation->IdForm,
            'SessionInscription' => '2026-12',
        ]);
        $this->first->etudiants()->attach($this->student->id, ['DateDebut' => '2026-09-01']);
    }

    public function test_indicators_cover_the_current_group_and_former_groups_are_listed_apart(): void
    {
        $this->createGradedSubmission($this->first, 'Devoir un', 10);
        $this->createGradedSubmission($this->first, 'Devoir deux', 14);
        $this->post(route('Administrateur.deplacer-etudiant', [$this->first, $this->student]), ['IdGroupeCible' => $this->second->IdGroupe])
            ->assertSessionHas('success');
        $this->createGradedSubmission($this->second, 'Devoir trois', 16);

        $response = $this->results();

        $response->assertOk()
            ->assertSee('Moyenne actuelle')
            ->assertSee('16,00')
            ->assertDontSee('Résultat du groupe Groupe A')
            ->assertViewHas('totalHomeworks', 1)
            ->assertSeeInOrder(['Devoir trois', 'Groupes précédents', 'Groupe A', 'du 01/09/2026 au 10/12/2026', '12,0'])
            ->assertSee('Devoir un')
            ->assertSee('10,0')
            ->assertSee('Devoir deux')
            ->assertSee('14,0');
        $this->assertSame(['Devoir trois'], $response->viewData('corrected')->pluck('evaluation.TitreEval')->all());
        $this->assertSame(['Groupe B'], $response->viewData('groupCards')->pluck('group.NomGroupe')->all());
    }

    public function test_student_without_a_former_group_does_not_see_the_section(): void
    {
        $this->results()->assertOk()->assertDontSee('Groupes précédents')->assertDontSee('Aucun groupe actuel');
    }

    public function test_student_without_a_current_group_sees_a_message_and_the_former_groups(): void
    {
        $this->first->etudiants()->updateExistingPivot($this->student->id, ['DateFin' => '2026-12-01']);

        $this->results()
            ->assertOk()
            ->assertSeeInOrder(['Aucun groupe actuel', 'Groupes précédents', 'Groupe A', '—'])
            ->assertDontSee('Moyenne générale');
    }

    public function test_an_active_group_shows_one_current_average_card(): void
    {
        $this->createGradedSubmission($this->first, 'Devoir un', 12);

        $this->results()->assertOk()
            ->assertSeeInOrder(['Moyenne actuelle', '12,00', 'Groupe A'])
            ->assertSee('Les travaux non rendus dont l\'échéance est dépassée comptent 0.', false)
            ->assertDontSee('Résultat du groupe')
            ->assertDontSee('Moyenne générale');
    }

    public function test_a_finished_group_replaces_the_current_average_with_its_final_result(): void
    {
        $this->finishGroup($this->first, 5.86, 'echoue');

        $this->results()->assertOk()
            ->assertSeeInOrder(['Résultat du groupe Groupe A', '5,86 / 20', 'Échoué'])
            ->assertSee('Résultat final : toutes les évaluations comptent, une évaluation non rendue compte 0.')
            ->assertDontSee('Moyenne actuelle');
    }

    public function test_a_finished_group_without_evaluation_shows_no_evaluation_and_no_badge(): void
    {
        $this->finishGroup($this->first, null, null);

        $this->results()->assertOk()
            ->assertSeeInOrder(['Résultat du groupe Groupe A', 'Aucune évaluation'])
            ->assertDontSee('Réussi')
            ->assertDontSee('Échoué')
            ->assertDontSee('Moyenne actuelle');
    }

    public function test_two_current_groups_give_two_cards_and_no_combined_average(): void
    {
        $this->second->etudiants()->attach($this->student->id, ['DateDebut' => '2026-11-01']);
        $this->createGradedSubmission($this->first, 'Devoir un', 10);
        $this->createGradedSubmission($this->second, 'Devoir deux', 16);

        $response = $this->results()->assertOk();

        $this->assertSame(2, substr_count($response->getContent(), 'Moyenne actuelle'));
        $this->assertSame(['Groupe B', 'Groupe A'], $response->viewData('groupCards')->pluck('group.NomGroupe')->all());
        $this->assertSame([16.0, 10.0], $response->viewData('groupCards')->pluck('average')->all());
    }

    public function test_a_former_group_never_appears_in_the_top_cards(): void
    {
        $this->finishGroup($this->second, 12.0, 'reussi');

        $response = $this->results()->assertOk()
            ->assertSeeInOrder(['Moyenne actuelle', 'Groupes précédents', 'Groupe B'])
            ->assertDontSee('Résultat du groupe Groupe B');
        $this->assertSame(['Groupe A'], $response->viewData('groupCards')->pluck('group.NomGroupe')->all());
    }

    public function test_the_dashboard_shows_the_card_of_the_most_recent_current_group(): void
    {
        $this->second->etudiants()->attach($this->student->id, ['DateDebut' => '2026-11-01']);
        $this->createGradedSubmission($this->first, 'Devoir un', 10);
        $this->createGradedSubmission($this->second, 'Devoir deux', 16);

        $this->get($this->studentSpace($this->student))->assertOk()
            ->assertSeeInOrder(['Moyenne actuelle', '16,00', 'Groupe B'])
            ->assertDontSee('Moyenne Générale');

        $this->second->etudiants()->updateExistingPivot($this->student->id, ['Moyenne' => 5.86, 'Resultat' => 'echoue']);
        $this->second->update(['TermineLe' => now()]);

        $this->get($this->studentSpace($this->student))->assertOk()
            ->assertSeeInOrder(['Résultat du groupe Groupe B', '5,86 / 20', 'Échoué']);
    }

    public function test_the_expression_general_average_is_gone_from_the_student_views(): void
    {
        $matches = collect(File::allFiles(resource_path('views')))
            ->filter(fn ($file) => str_contains($file->getPathname(), 'Espace Apprenant') || str_contains($file->getPathname(), 'partials'))
            ->reject(fn ($file) => str_contains($file->getFilename(), 'bulletin'))
            ->filter(fn ($file) => stripos(file_get_contents($file->getPathname()), 'moyenne générale') !== false);

        $this->assertCount(0, $matches);
    }

    private function finishGroup(Groupe $group, ?float $average, ?string $result): void
    {
        $group->update(['TermineLe' => now()]);

        if (! $group->etudiants()->whereKey($this->student->id)->exists()) {
            $group->etudiants()->attach($this->student->id, ['DateDebut' => '2026-01-01', 'DateFin' => '2026-06-01']);
        }

        $group->etudiants()->updateExistingPivot($this->student->id, ['Moyenne' => $average, 'Resultat' => $result]);
    }

    private function results(): TestResponse
    {
        return $this->get($this->studentSpace($this->student, '/Results'));
    }

    private function createGradedSubmission(Groupe $group, string $title, int $grade): void
    {
        $evaluation = Evaluation::create(['TitreEval' => $title, 'TypeEval' => 'devoir', 'MatProf' => 1, 'IdGroupe' => $group->IdGroupe]);
        $submission = Rendu::create(['FichierRendu' => 'rendus/copie.pdf', 'MatEtud' => $this->student->id, 'CodeEval' => $evaluation->CodeEval]);
        Correction::create(['CodeRendu' => $submission->CodeRendu, 'Note' => $grade]);
    }
}
