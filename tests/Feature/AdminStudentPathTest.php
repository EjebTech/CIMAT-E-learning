<?php

namespace Tests\Feature;

use App\Models\Correction;
use App\Models\Etudiant;
use App\Models\Evaluation;
use App\Models\Formation;
use App\Models\Groupe;
use App\Models\Rendu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminStudentPathTest extends TestCase
{
    use RefreshDatabase;

    public function test_path_shows_each_group_with_its_status_and_average(): void
    {
        $this->travelTo('2026-12-10');
        $ticketing = $this->createGroup('BILLETTERIE', 'Groupe Billetterie');
        $pricing = $this->createGroup('Tarification', 'Groupe Tarification');
        $student = $this->createStudent();
        $student->groupes()->attach($ticketing->IdGroupe, ['DateDebut' => '2026-09-01']);
        $this->createGradedSubmission($student, $ticketing, 12);
        $this->createGradedSubmission($student, $ticketing, 15);
        $this->post(route('Administrateur.deplacer-etudiant', [$ticketing, $student]), ['IdGroupeCible' => $pricing->IdGroupe])
            ->assertSessionHas('success');

        $response = $this->get(route('Administrateur.parcours-etudiant', $student));

        $response->assertOk()->assertSeeInOrder([
            'Groupe Tarification', '10/12/2026', 'Actuel', '—',
            'Groupe Billetterie', '01/09/2026', '10/12/2026', 'Terminé', '13.5',
        ]);
        $this->assertSame(2, $response->viewData('groups')->count());
    }

    public function test_student_without_a_group_sees_an_empty_message(): void
    {
        $student = $this->createStudent();

        $this->get(route('Administrateur.parcours-etudiant', $student))
            ->assertOk()
            ->assertSee('Aucun groupe pour le moment.');
    }

    public function test_student_list_links_to_the_path(): void
    {
        $student = $this->createStudent();

        $this->get(route('Administrateur.liste-etudiants'))
            ->assertSee(route('Administrateur.parcours-etudiant', $student), false);
    }

    private function createStudent(): Etudiant
    {
        return Etudiant::create([
            'NomEtud' => 'Koné',
            'PrenomEtud' => 'Aïcha',
            'EmailEtud' => 'aicha@example.test',
            'MdpEtud' => 'not-used-in-this-test',
        ]);
    }

    private function createGroup(string $formationName, string $name): Groupe
    {
        $formation = Formation::create(['NomForm' => $formationName]);

        return Groupe::create(['NomGroupe' => $name, 'IdForm' => $formation->IdForm, 'SessionInscription' => '2026-12']);
    }

    private function createGradedSubmission(Etudiant $student, Groupe $group, int $grade): void
    {
        $evaluation = Evaluation::create(['TitreEval' => 'Devoir', 'TypeEval' => 'devoir', 'MatProf' => 1, 'IdGroupe' => $group->IdGroupe]);
        $submission = Rendu::create(['FichierRendu' => 'rendus/copie.pdf', 'MatEtud' => $student->MatEtud, 'CodeEval' => $evaluation->CodeEval]);
        Correction::create(['CodeRendu' => $submission->CodeRendu, 'Note' => $grade]);
    }
}
