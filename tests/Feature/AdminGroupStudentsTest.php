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
use Tests\TestCase;

class AdminGroupStudentsTest extends TestCase
{
    use RefreshDatabase;

    private Formation $formation;

    private Groupe $group;

    private Groupe $target;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-03-10');
        $this->formation = Formation::create(['NomForm' => 'PNC']);
        $this->group = $this->createGroup('PNC A', $this->formation);
        $this->target = $this->createGroup('PNC B', $this->formation);
    }

    public function test_page_lists_current_former_and_eligible_students(): void
    {
        $this->createStudent('Membre', $this->group);
        $former = $this->createStudent('Ancien', $this->group);
        $this->group->etudiants()->updateExistingPivot($former->MatEtud, ['DateFin' => '2026-02-01']);
        $this->createStudent('Retardataire');
        $this->createStudent('Ailleurs', $this->target);

        $response = $this->get(route('Administrateur.etudiants-du-groupe', $this->group));

        $response->assertOk()
            ->assertSee('Janvier 2026')
            ->assertSee('au 01/02/2026');
        $this->assertSame(['Membre'], $response->viewData('members')->pluck('NomEtud')->all());
        $this->assertSame(['Ancien'], $response->viewData('formerMembers')->pluck('NomEtud')->all());
        $this->assertSame(['Ancien', 'Retardataire'], $response->viewData('eligibleStudents')->pluck('NomEtud')->all());
        $this->get(route('Administrateur.groupes'))->assertOk()->assertSee('Effectif : 1 étudiant(s)');
    }

    public function test_admin_can_add_a_late_student(): void
    {
        $student = $this->createStudent('Retardataire');

        $response = $this->post(route('Administrateur.ajouter-etudiants', $this->group), [
            'Etudiants' => [$student->MatEtud],
        ]);

        $response->assertRedirect(route('Administrateur.etudiants-du-groupe', $this->group))
            ->assertSessionHas('success');
        $this->assertMembership($student, $this->group, '2026-03-10', null);
    }

    public function test_student_of_another_formation_or_session_cannot_be_added(): void
    {
        $otherFormation = Formation::create(['NomForm' => 'Fret']);
        $outsiders = [
            $this->createStudent('Formation', formation: $otherFormation),
            $this->createStudent('Session', session: '2026-02'),
        ];

        foreach ($outsiders as $outsider) {
            $response = $this->post(route('Administrateur.ajouter-etudiants', $this->group), [
                'Etudiants' => [$outsider->MatEtud],
            ]);

            $response->assertSessionHasErrors([
                'Etudiants.0' => 'Un étudiant sélectionné n’est pas inscrit à la formation et à la session de ce groupe.',
            ]);
        }
        $this->assertDatabaseCount('etudiant_groupe', 0);
    }

    public function test_student_already_in_a_group_cannot_be_added(): void
    {
        $student = $this->createStudent('Membre', $this->target);

        $response = $this->post(route('Administrateur.ajouter-etudiants', $this->group), [
            'Etudiants' => [$student->MatEtud],
        ]);

        $response->assertSessionHasErrors(['Etudiants.0' => 'Un étudiant sélectionné fait déjà partie d’un groupe.']);
        $this->assertDatabaseCount('etudiant_groupe', 1);
    }

    public function test_moving_a_student_keeps_history_submissions_and_grades(): void
    {
        $student = $this->createStudent('Membre', $this->group);
        $rendu = $this->createCorrectedSubmission($student);
        $submissionBefore = $rendu->fresh()->getAttributes();
        $correctionBefore = Correction::sole()->getAttributes();

        $response = $this->post(route('Administrateur.deplacer-etudiant', [$this->group, $student]), [
            'IdGroupeCible' => $this->target->IdGroupe,
        ]);

        $response->assertRedirect(route('Administrateur.etudiants-du-groupe', $this->group))
            ->assertSessionHas('success');
        $this->assertMembership($student, $this->group, '2026-01-05', '2026-03-10');
        $this->assertMembership($student, $this->target, '2026-03-10', null);
        $this->assertSame($submissionBefore, Rendu::sole()->getAttributes());
        $this->assertSame($correctionBefore, Correction::sole()->getAttributes());
    }

    public function test_student_cannot_be_moved_to_the_same_group_or_another_formation(): void
    {
        $student = $this->createStudent('Membre', $this->group);
        $foreignGroup = $this->createGroup('Fret', Formation::create(['NomForm' => 'Fret']));

        foreach ([$this->group, $foreignGroup] as $destination) {
            $response = $this->post(route('Administrateur.deplacer-etudiant', [$this->group, $student]), [
                'IdGroupeCible' => $destination->IdGroupe,
            ]);

            $response->assertSessionHasErrors('IdGroupeCible');
        }
        $this->assertMembership($student, $this->group, '2026-01-05', null);
        $this->assertDatabaseCount('etudiant_groupe', 1);
    }

    public function test_student_who_is_not_a_current_member_cannot_be_moved_or_removed(): void
    {
        $student = $this->createStudent('Ailleurs', $this->target);

        $this->post(route('Administrateur.deplacer-etudiant', [$this->group, $student]), [
            'IdGroupeCible' => $this->target->IdGroupe,
        ])->assertSessionHasErrors('etudiant');
        $this->delete(route('Administrateur.retirer-etudiant', [$this->group, $student]))
            ->assertSessionHas('error');

        $this->assertMembership($student, $this->target, '2026-01-05', null);
        $this->assertDatabaseCount('etudiant_groupe', 1);
    }

    public function test_removing_a_student_closes_the_membership_without_deleting_it(): void
    {
        $student = $this->createStudent('Membre', $this->group);
        $rendu = $this->createCorrectedSubmission($student);

        $response = $this->delete(route('Administrateur.retirer-etudiant', [$this->group, $student]));

        $response->assertRedirect(route('Administrateur.etudiants-du-groupe', $this->group))
            ->assertSessionHas('success');
        $this->assertMembership($student, $this->group, '2026-01-05', '2026-03-10');
        $this->assertModelExists($rendu);
        $this->assertDatabaseCount('corrections', 1);
    }

    public function test_returning_to_a_former_group_reactivates_the_membership(): void
    {
        $student = $this->createStudent('Revenant', $this->group);
        $this->group->etudiants()->updateExistingPivot($student->MatEtud, ['DateFin' => '2026-02-01']);

        $response = $this->post(route('Administrateur.ajouter-etudiants', $this->group), [
            'Etudiants' => [$student->MatEtud],
        ]);

        $response->assertSessionHas('success');
        $this->assertMembership($student, $this->group, '2026-03-10', null);
        $this->assertDatabaseCount('etudiant_groupe', 1);
    }

    private function createGroup(string $name, Formation $formation): Groupe
    {
        return Groupe::create(['NomGroupe' => $name, 'IdForm' => $formation->IdForm, 'SessionInscription' => '2026-01']);
    }

    private function createStudent(string $name, ?Groupe $group = null, ?Formation $formation = null, string $session = '2026-01'): Etudiant
    {
        $student = Etudiant::create([
            'NomEtud' => $name,
            'PrenomEtud' => 'Awa',
            'EmailEtud' => strtolower($name).'@example.test',
            'MdpEtud' => 'not-used-in-this-test',
            'IdForm' => ($formation ?? $this->formation)->IdForm,
            'SessionInscription' => $session,
        ]);
        $group?->etudiants()->attach($student->MatEtud, ['DateDebut' => '2026-01-05']);

        return $student;
    }

    private function createCorrectedSubmission(Etudiant $student): Rendu
    {
        $module = Module::create(['NomMod' => 'Anglais']);
        $teacher = Professeur::create([
            'NomProf' => 'Diallo',
            'PrenomProf' => 'Awa',
            'EmailProf' => 'prof@example.test',
            'MdpProf' => 'not-used-in-this-test',
            'IdMod' => $module->IdMod,
        ]);
        $course = Cours::create(['TitreCours' => 'Cours', 'TypeCours' => 'pdf', 'IdMod' => $module->IdMod, 'MatProf' => $teacher->MatProf]);
        $evaluation = Evaluation::create([
            'TitreEval' => 'Devoir',
            'TypeEval' => 'devoir',
            'NoteMaxEval' => 20,
            'IdCours' => $course->IdCours,
            'MatProf' => $teacher->MatProf,
            'IdGroupe' => $this->group->IdGroupe,
        ]);
        $rendu = Rendu::create(['FichierRendu' => 'rendus/devoir.pdf', 'MatEtud' => $student->MatEtud, 'CodeEval' => $evaluation->CodeEval]);
        Correction::create(['Note' => 15, 'Commentaire' => 'Bien', 'CodeRendu' => $rendu->CodeRendu, 'MatProf' => $teacher->MatProf]);

        return $rendu;
    }

    private function assertMembership(Etudiant $student, Groupe $group, string $start, ?string $end): void
    {
        $this->assertDatabaseHas('etudiant_groupe', [
            'MatEtud' => $student->MatEtud,
            'IdGroupe' => $group->IdGroupe,
            'DateDebut' => $start,
            'DateFin' => $end,
        ]);
    }
}
