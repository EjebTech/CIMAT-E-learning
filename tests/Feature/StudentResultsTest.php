<?php

namespace Tests\Feature;

use App\Models\Correction;
use App\Models\Etudiant;
use App\Models\Evaluation;
use App\Models\Formation;
use App\Models\Groupe;
use App\Models\Rendu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class StudentResultsTest extends TestCase
{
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
            'NomEtud' => 'Koné',
            'PrenomEtud' => 'Aïcha',
            'EmailEtud' => 'aicha@example.test',
            'MdpEtud' => 'not-used-in-this-test',
            'IdForm' => $formation->IdForm,
            'SessionInscription' => '2026-12',
        ]);
        $this->first->etudiants()->attach($this->student->MatEtud, ['DateDebut' => '2026-09-01']);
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
            ->assertViewHas('average', 16.0)
            ->assertViewHas('totalHomeworks', 1)
            ->assertSeeInOrder(['Devoir trois', 'Groupes précédents', 'Groupe A', 'du 01/09/2026 au 10/12/2026', '12,0'])
            ->assertSee('Devoir un')
            ->assertSee('10,0')
            ->assertSee('Devoir deux')
            ->assertSee('14,0');
        $this->assertSame(['Devoir trois'], $response->viewData('corrected')->pluck('evaluation.TitreEval')->all());
    }

    public function test_student_without_a_former_group_does_not_see_the_section(): void
    {
        $this->results()->assertOk()->assertDontSee('Groupes précédents')->assertDontSee('Aucun groupe actuel');
    }

    public function test_student_without_a_current_group_sees_a_message_and_the_former_groups(): void
    {
        $this->first->etudiants()->updateExistingPivot($this->student->MatEtud, ['DateFin' => '2026-12-01']);

        $this->results()
            ->assertOk()
            ->assertSeeInOrder(['Aucun groupe actuel', 'Groupes précédents', 'Groupe A', '—'])
            ->assertDontSee('Moyenne générale');
    }

    private function results(): TestResponse
    {
        return $this->get("/Student/{$this->student->MatEtud}/Results");
    }

    private function createGradedSubmission(Groupe $group, string $title, int $grade): void
    {
        $evaluation = Evaluation::create(['TitreEval' => $title, 'TypeEval' => 'devoir', 'MatProf' => 1, 'IdGroupe' => $group->IdGroupe]);
        $submission = Rendu::create(['FichierRendu' => 'rendus/copie.pdf', 'MatEtud' => $this->student->MatEtud, 'CodeEval' => $evaluation->CodeEval]);
        Correction::create(['CodeRendu' => $submission->CodeRendu, 'Note' => $grade]);
    }
}
