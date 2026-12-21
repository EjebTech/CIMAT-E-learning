<?php

namespace Tests\Feature;

use App\Models\Etudiant;
use App\Models\Formation;
use App\Models\Groupe;
use App\Models\Module;
use App\Models\Professeur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ConnecteAdministrateur;
use Tests\TestCase;

class StudentEligibilityTest extends TestCase
{
    use ConnecteAdministrateur;
    use RefreshDatabase;

    private Formation $formation;

    private Module $module;

    private Professeur $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-10');
        $this->module = Module::create(['NomMod' => 'Sécurité']);
        $this->formation = Formation::create(['NomForm' => 'PNC']);
        $this->formation->modules()->attach($this->module->IdMod);
        $this->teacher = Professeur::create([
            'NomProf' => 'Diallo',
            'PrenomProf' => 'Awa',
            'EmailProf' => 'awa@example.test',
            'MdpProf' => 'secret123',
            'IdMod' => $this->module->IdMod,
        ]);
    }

    public function test_a_student_who_passed_the_formation_is_neither_offered_nor_accepted(): void
    {
        $passed = $this->createStudent('Reussi');
        $this->createClosedGroupFor($passed, '2026-03', 'reussi');
        $target = $this->createGroup('Cible', '2027-01');

        $this->assertNotContains($passed->MatEtud, $this->creationList());
        $page = $this->get(route('Administrateur.etudiants-du-groupe', $target))->assertOk();
        $this->assertNotContains($passed->MatEtud, $page->viewData('eligibleStudents')->pluck('MatEtud')->all());

        $this->post(route('Administrateur.creer-groupe'), $this->creationPayload([$passed->MatEtud], '01', '2027'))
            ->assertSessionHasErrors(['Etudiants.0' => $passed->messageDejaReussi()]);
        $this->post(route('Administrateur.ajouter-etudiants', $target), ['Etudiants' => [$passed->MatEtud]])
            ->assertSessionHasErrors(['Etudiants.0' => 'Awa Reussi a déjà réussi cette formation.']);
        $this->assertDatabaseCount('groupes', 2);
    }

    public function test_a_student_who_passed_another_formation_stays_available(): void
    {
        $other = Formation::create(['NomForm' => 'Fret']);
        $student = $this->createStudent('AutreFormation');
        $this->createClosedGroupFor($student, '2026-03', 'reussi', $other);

        $this->assertContains($student->MatEtud, $this->creationList());
    }

    public function test_a_student_who_failed_is_offered_but_refused_for_the_same_session_only(): void
    {
        $failed = $this->createStudent('Echoue');
        $failedGroup = $this->createClosedGroupFor($failed, '2027-01', 'echoue');
        $failedGroup->etudiants()->updateExistingPivot($failed->MatEtud, ['DateFin' => '2027-01-31']);
        $sameSession = $this->createGroup('Meme session', '2027-01');
        $otherSession = $this->createGroup('Autre session', '2027-06');

        $this->assertContains($failed->MatEtud, $this->creationList());
        $this->assertContains($failed->MatEtud, $this->get(route('Administrateur.etudiants-du-groupe', $otherSession))->viewData('eligibleStudents')->pluck('MatEtud')->all());

        $message = 'Awa Echoue a échoué à la session janvier 2027 de cette formation : il/elle doit rejoindre une autre session.';
        $this->post(route('Administrateur.creer-groupe'), $this->creationPayload([$failed->MatEtud], '01', '2027'))
            ->assertSessionHasErrors(['Etudiants.0' => $message]);
        $this->post(route('Administrateur.ajouter-etudiants', $sameSession), ['Etudiants' => [$failed->MatEtud]])
            ->assertSessionHasErrors(['Etudiants.0' => $message]);

        $this->post(route('Administrateur.ajouter-etudiants', $otherSession), ['Etudiants' => [$failed->MatEtud]])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('etudiant_groupe', ['MatEtud' => $failed->MatEtud, 'IdGroupe' => $otherSession->IdGroupe, 'DateFin' => null]);
    }

    public function test_a_failed_student_can_create_a_group_of_another_session(): void
    {
        $failed = $this->createStudent('Echoue');
        $this->createClosedGroupFor($failed, '2027-01', 'echoue')->etudiants()->updateExistingPivot($failed->MatEtud, ['DateFin' => '2027-01-31']);

        $this->post(route('Administrateur.creer-groupe'), $this->creationPayload([$failed->MatEtud], '06', '2027'))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('groupes', ['NomGroupe' => 'PNC', 'SessionInscription' => '2027-06']);
    }

    public function test_the_creation_form_receives_the_failed_sessions_of_each_student(): void
    {
        $failed = $this->createStudent('Echoue');
        $this->createClosedGroupFor($failed, '2027-01', 'echoue');

        $students = $this->get(route('Administrateur.formulaire-creation-groupe'))->assertOk()->viewData('etudiants');

        $this->assertSame(['2027-01'], $students->firstWhere('MatEtud', $failed->MatEtud)->SessionsEchouees->all());
    }

    public function test_a_student_whose_only_group_is_finished_is_offered_again(): void
    {
        $student = $this->createStudent('Libre');
        $this->createClosedGroupFor($student, '2026-03', null, closed: true);
        $active = $this->createStudent('Occupe');
        $this->createGroup('Actif', '2026-12')->etudiants()->attach($active->MatEtud, ['DateDebut' => '2026-12-01']);
        $target = $this->createGroup('Cible', '2027-06');

        $list = $this->creationList();
        $this->assertContains($student->MatEtud, $list);
        $this->assertNotContains($active->MatEtud, $list);
        $this->assertContains($student->MatEtud, $this->get(route('Administrateur.etudiants-du-groupe', $target))->viewData('eligibleStudents')->pluck('MatEtud')->all());

        $this->post(route('Administrateur.ajouter-etudiants', $target), ['Etudiants' => [$student->MatEtud]])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('etudiant_groupe', ['MatEtud' => $student->MatEtud, 'IdGroupe' => $target->IdGroupe, 'DateFin' => null]);
    }

    public function test_the_student_list_and_path_show_the_finished_group_and_its_result(): void
    {
        $student = $this->createStudent('Parcours');
        $group = $this->createClosedGroupFor($student, '2026-03', 'reussi', closed: true);
        $group->etudiants()->updateExistingPivot($student->MatEtud, ['Moyenne' => 12.5]);

        $this->get(route('Administrateur.liste-etudiants'))->assertSee('Groupe PNC (terminé)', false);
        $this->get(route('Administrateur.parcours-etudiant', $student))->assertSee('12,50 / 20')->assertSee('Réussi');
        $this->get(route('Administrateur.groupes'))->assertSee('Terminé')->assertSee('1/1 formateurs ont terminé');
    }

    /**
     * @return array<int, int>
     */
    private function creationList(): array
    {
        return $this->get(route('Administrateur.formulaire-creation-groupe'))->assertOk()->viewData('etudiants')->pluck('MatEtud')->all();
    }

    /**
     * @param  array<int, int>  $studentIds
     * @return array<string, mixed>
     */
    private function creationPayload(array $studentIds, string $month, string $year, string $name = 'PNC'): array
    {
        return [
            'NomGroupe' => $name,
            'IdForm' => $this->formation->IdForm,
            'SessionMois' => $month,
            'SessionAnnee' => $year,
            'SessionFinMois' => '12',
            'SessionFinAnnee' => '2031',
            'Etudiants' => $studentIds,
            'Professeurs' => [$this->module->IdMod => $this->teacher->MatProf],
        ];
    }

    private function createGroup(string $name, string $session, ?Formation $formation = null): Groupe
    {
        return Groupe::create(['NomGroupe' => $name, 'IdForm' => ($formation ?? $this->formation)->IdForm, 'SessionInscription' => $session]);
    }

    private function createClosedGroupFor(Etudiant $student, string $session, ?string $result, ?Formation $formation = null, bool $closed = false): Groupe
    {
        $group = $this->createGroup('Groupe PNC', $session, $formation);
        $group->etudiants()->attach($student->MatEtud, ['DateDebut' => '2026-01-01', 'Resultat' => $result, 'Moyenne' => $result === null ? null : 10]);

        if ($result !== null || $closed) {
            $group->professeurs()->attach($this->teacher->MatProf, ['IdMod' => $this->module->IdMod, 'TermineLe' => now()]);
            $group->update(['TermineLe' => now()]);
        }

        return $group;
    }

    private function createStudent(string $name): Etudiant
    {
        return Etudiant::create([
            'NomEtud' => $name,
            'PrenomEtud' => 'Awa',
            'EmailEtud' => strtolower($name).'@example.test',
            'MdpEtud' => 'not-used-in-this-test',
            'IdForm' => $this->formation->IdForm,
            'SessionInscription' => '2026-06',
        ]);
    }
}
