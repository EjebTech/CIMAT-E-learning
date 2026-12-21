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
use Illuminate\Support\Facades\DB;
use Tests\Concerns\ConnecteAdministrateur;
use Tests\TestCase;

class AdminGroupStudentsTest extends TestCase
{
    use ConnecteAdministrateur;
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
        $this->assertSame([], $response->viewData('otherStudents')->pluck('NomEtud')->all());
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

    public function test_student_of_another_formation_cannot_be_added_by_default(): void
    {
        $outsider = $this->createStudent('Formation', formation: Formation::create(['NomForm' => 'Fret']));

        $this->post(route('Administrateur.ajouter-etudiants', $this->group), ['Etudiants' => [$outsider->MatEtud]])
            ->assertSessionHasErrors(['Etudiants.0' => 'Un étudiant sélectionné n’est pas inscrit à la formation de ce groupe.']);
        $this->assertDatabaseCount('etudiant_groupe', 0);
    }

    public function test_a_late_student_joins_a_later_group_and_keeps_the_registration_date(): void
    {
        $march = $this->createGroup('PNC Mars', $this->formation, '2027-03');
        $student = $this->createStudent('Retardataire', session: '2026-12');

        $page = $this->get(route('Administrateur.etudiants-du-groupe', $march));
        $this->assertSame(['Retardataire'], $page->viewData('eligibleStudents')->pluck('NomEtud')->all());
        $this->post(route('Administrateur.ajouter-etudiants', $march), ['Etudiants' => [$student->MatEtud]])
            ->assertSessionHasNoErrors();

        $this->assertMembership($student, $march, '2026-03-10', null);
        $this->assertEnrollment($student, $this->formation, '2026-12');
    }

    public function test_student_in_a_group_of_the_same_session_cannot_be_added(): void
    {
        $student = $this->createStudent('Membre', $this->target);

        $response = $this->post(route('Administrateur.ajouter-etudiants', $this->group), [
            'Etudiants' => [$student->MatEtud],
        ]);

        $response->assertSessionHasErrors(['Etudiants.0' => 'Awa Membre est déjà dans le groupe « PNC B » sur la même période.']);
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

    public function test_student_cannot_be_moved_to_the_same_or_an_unknown_group(): void
    {
        $student = $this->createStudent('Membre', $this->group);

        foreach ([$this->group->IdGroupe, 999] as $destination) {
            $response = $this->post(route('Administrateur.deplacer-etudiant', [$this->group, $student]), [
                'IdGroupeCible' => $destination,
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

    public function test_moving_to_another_formation_updates_the_student_and_keeps_grades(): void
    {
        $student = $this->createStudent('Membre', $this->group);
        $rendu = $this->createCorrectedSubmission($student);
        $submissionBefore = $rendu->fresh()->getAttributes();
        $correctionBefore = Correction::sole()->getAttributes();
        $freight = Formation::create(['NomForm' => 'Fret']);
        $foreignGroup = $this->createGroup('Fret A', $freight, '2026-02');

        $response = $this->post(route('Administrateur.deplacer-etudiant', [$this->group, $student]), [
            'IdGroupeCible' => $foreignGroup->IdGroupe,
        ]);

        $response->assertSessionHas('success');
        $this->assertEnrollment($student, $freight, '2026-02');
        $this->assertMembership($student, $this->group, '2026-01-05', '2026-03-10');
        $this->assertMembership($student, $foreignGroup, '2026-03-10', null);
        $this->assertSame($submissionBefore, Rendu::sole()->getAttributes());
        $this->assertSame($correctionBefore, Correction::sole()->getAttributes());
    }

    public function test_moving_to_another_session_of_the_same_formation_keeps_the_enrollment_and_grades(): void
    {
        $this->travelTo('2026-12-10');
        $group = $this->group;
        $group->update(['SessionInscription' => '2026-12']);
        $target = $this->createGroup('PNC Mars', $this->formation, '2027-03');
        $student = $this->createStudent('Membre', $group, session: '2026-12');
        $this->createCorrectedSubmission($student);
        $rowsBefore = [DB::table('rendus')->get()->all(), DB::table('corrections')->get()->all()];

        $this->post(route('Administrateur.deplacer-etudiant', [$group, $student]), ['IdGroupeCible' => $target->IdGroupe])
            ->assertSessionHas('success');

        $this->assertEnrollment($student, $this->formation, '2026-12');
        $this->assertMembership($student, $group, '2026-01-05', '2026-12-10');
        $this->assertMembership($student, $target, '2026-12-10', null);
        $this->assertEquals($rowsBefore, [DB::table('rendus')->get()->all(), DB::table('corrections')->get()->all()]);
    }

    public function test_student_of_another_formation_can_be_added_when_all_students_are_shown(): void
    {
        $outsider = $this->createStudent('Formation', formation: Formation::create(['NomForm' => 'Fret']), session: '2026-02');
        $page = $this->get(route('Administrateur.etudiants-du-groupe', $this->group));
        $page->assertSee('Aucun étudiant sans groupe pour cette formation.')->assertSee('Inscrit en février 2026');
        $this->assertSame(['Formation'], $page->viewData('otherStudents')->pluck('NomEtud')->all());

        $response = $this->post(route('Administrateur.ajouter-etudiants', $this->group), [
            'AutresFormations' => '1',
            'Etudiants' => [$outsider->MatEtud],
        ]);

        $response->assertSessionHas('success');
        $this->assertEnrollment($outsider, $this->formation, '2026-01');
        $this->assertMembership($outsider, $this->group, '2026-03-10', null);
    }

    public function test_session_conflict_also_applies_when_all_students_are_shown(): void
    {
        $freight = Formation::create(['NomForm' => 'Fret']);
        $student = $this->createStudent('Membre', $this->createGroup('Fret A', $freight), formation: $freight);

        $response = $this->post(route('Administrateur.ajouter-etudiants', $this->group), [
            'AutresFormations' => '1',
            'Etudiants' => [$student->MatEtud],
        ]);

        $response->assertSessionHasErrors(['Etudiants.0' => 'Awa Membre est déjà dans le groupe « Fret A » sur la même période.']);
        $this->assertEnrollment($student, $freight, '2026-01');
        $this->assertDatabaseCount('etudiant_groupe', 1);
    }

    public function test_student_already_in_a_group_of_another_session_is_neither_offered_nor_added(): void
    {
        $september = $this->createGroup('PNC Septembre', $this->formation, '2026-09');
        $this->createStudent('Membre', $september);
        $freight = Formation::create(['NomForm' => 'Fret']);
        $this->createStudent('Ailleurs', $this->createGroup('Fret Septembre', $freight, '2026-09'), $freight);
        $page = $this->get(route('Administrateur.etudiants-du-groupe', $this->group));

        $this->assertSame([], $page->viewData('eligibleStudents')->all());
        $this->assertSame([], $page->viewData('otherStudents')->all());
        $this->post(route('Administrateur.ajouter-etudiants', $this->group), ['Etudiants' => [Etudiant::where('NomEtud', 'Membre')->sole()->MatEtud]])
            ->assertSessionHasErrors(['Etudiants.0' => 'Awa Membre est déjà dans le groupe « PNC Septembre » : utilisez « Déplacer » depuis ce groupe.']);
        $this->assertDatabaseCount('etudiant_groupe', 2);
    }

    public function test_student_can_join_a_group_of_the_same_session_after_leaving_the_former_one(): void
    {
        $student = $this->createStudent('Membre', $this->target);
        $this->target->etudiants()->updateExistingPivot($student->MatEtud, ['DateFin' => '2026-02-01']);

        $response = $this->post(route('Administrateur.ajouter-etudiants', $this->group), [
            'Etudiants' => [$student->MatEtud],
        ]);

        $response->assertSessionHas('success');
        $this->assertMembership($student, $this->group, '2026-03-10', null);
    }

    public function test_a_group_without_session_conflicts_with_any_other_group(): void
    {
        $undated = Groupe::create(['NomGroupe' => 'Sans session', 'IdForm' => $this->formation->IdForm]);
        $member = $this->createStudent('Membre', $undated);
        $other = $this->createStudent('Autre', $this->createGroup('PNC Septembre', $this->formation, '2026-09'));

        $this->post(route('Administrateur.ajouter-etudiants', $this->group), ['Etudiants' => [$member->MatEtud]])
            ->assertSessionHasErrors(['Etudiants.0' => 'Awa Membre est déjà dans le groupe « Sans session » sur la même période.']);
        $this->post(route('Administrateur.ajouter-etudiants', $undated), ['Etudiants' => [$other->MatEtud], 'AutresFormations' => '1'])
            ->assertSessionHasErrors(['Etudiants.0' => 'Awa Autre est déjà dans le groupe « PNC Septembre » sur la même période.']);
        $this->assertDatabaseCount('etudiant_groupe', 2);
    }

    public function test_move_is_checked_against_the_other_current_groups_only(): void
    {
        $student = $this->createStudent('Membre', $this->group);
        $september = $this->createGroup('PNC Septembre', $this->formation, '2026-09');
        $september->etudiants()->attach($student->MatEtud, ['DateDebut' => '2026-01-05']);
        $otherSeptember = $this->createGroup('Fret Septembre', $this->formation, '2026-09');
        $url = route('Administrateur.deplacer-etudiant', [$this->group, $student]);

        $this->post($url, ['IdGroupeCible' => $otherSeptember->IdGroupe])
            ->assertSessionHasErrors(['IdGroupeCible' => 'Awa Membre est déjà dans le groupe « PNC Septembre » sur la même période.']);
        $this->assertMembership($student, $this->group, '2026-01-05', null);

        $this->post($url, ['IdGroupeCible' => $this->target->IdGroupe])->assertSessionHas('success');
        $this->assertMembership($student, $this->target, '2026-03-10', null);
    }

    public function test_group_students_page_shows_names_without_matricules(): void
    {
        $student = $this->createStudent('Membre');
        $student->forceFill(['MatEtud' => 987654])->save();
        $this->group->etudiants()->attach($student->MatEtud, ['DateDebut' => '2026-01-05']);

        $this->get(route('Administrateur.etudiants-du-groupe', $this->group))
            ->assertOk()
            ->assertSeeText('Awa Membre')
            ->assertDontSeeText('987654')
            ->assertDontSeeText('Matricule');
    }

    private function createGroup(string $name, Formation $formation, string $session = '2026-01'): Groupe
    {
        return Groupe::create(['NomGroupe' => $name, 'IdForm' => $formation->IdForm, 'SessionInscription' => $session]);
    }

    private function assertEnrollment(Etudiant $student, Formation $formation, string $session): void
    {
        $this->assertDatabaseHas('etudiants', [
            'MatEtud' => $student->MatEtud,
            'IdForm' => $formation->IdForm,
            'SessionInscription' => $session,
        ]);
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
            'IdMod' => $course->IdMod,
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
