<?php

namespace Tests\Feature;

use App\Models\Cours;
use App\Models\Evaluation;
use App\Models\Formation;
use App\Models\Groupe;
use App\Models\Module;
use App\Models\Professeur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ConnecteAdministrateur;
use Tests\TestCase;

class GroupeEnCoursTest extends TestCase
{
    use ConnecteAdministrateur;
    use RefreshDatabase;

    private Module $module;

    private Professeur $teacher;

    private Formation $formation;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-15');
        $this->module = Module::create(['NomMod' => 'Anglais']);
        $this->formation = Formation::create(['NomForm' => 'PNC']);
        $this->teacher = Professeur::create(['NomProf' => 'Durand', 'PrenomProf' => 'Paul', 'EmailProf' => 'paul@example.test', 'MdpProf' => 'secret123', 'IdMod' => $this->module->IdMod]);
    }

    public function test_a_group_is_in_progress_from_its_start_month_until_it_is_finished(): void
    {
        $this->assertFalse($this->group('Futur', '2027-01')->estDemarre());
        $this->assertFalse($this->group('Futur 2', '2027-01')->estEnCours());
        $this->assertTrue($this->group('Mois de début', '2026-12')->estEnCours());
        $this->assertTrue($this->group('Mois suivant', '2026-11', '2026-12')->estEnCours());
        $this->assertTrue($this->group('Après SessionFin', '2026-08', '2026-10')->estEnCours());
        $this->assertFalse($this->group('Terminé', '2026-08', null, now())->estEnCours());

        $this->assertEqualsCanonicalizing(['Mois de début', 'Mois suivant', 'Après SessionFin'], Groupe::enCours()->pluck('NomGroupe')->all());
        $this->assertEqualsCanonicalizing(['Mois de début', 'Mois suivant', 'Après SessionFin', 'Terminé'], Groupe::demarres()->pluck('NomGroupe')->all());
    }

    public function test_the_teacher_groups_page_shows_started_and_finished_groups_but_never_a_future_one(): void
    {
        foreach ([['Futur', '2027-01', null, null], ['Début', '2026-12', null, null], ['Dépassé', '2026-08', '2026-10', null], ['Fini', '2026-06', '2026-08', now()]] as [$nom, $debut, $fin, $termine]) {
            $this->assign($this->group($nom, $debut, $fin, $termine));
        }

        $response = $this->get($this->teacherSpace($this->teacher, '/Mes-groupes'))->assertOk();

        $this->assertEqualsCanonicalizing(['Dépassé', 'Début', 'Fini'], $response->viewData('groupes')->pluck('NomGroupe')->all());
    }

    public function test_a_future_group_stays_out_of_the_dashboard_evaluations_and_courses(): void
    {
        $futur = $this->assign($this->group('Futur', '2027-01'));
        $courant = $this->assign($this->group('Courant', '2026-10', '2026-11'));
        $this->evaluation($futur, 'Devoir futur');
        $this->evaluation($courant, 'Devoir courant');
        $cours = Cours::create(['TitreCours' => 'Cours', 'TypeCours' => 'pdf', 'FichierCours' => 'cours/a.pdf', 'MatProf' => $this->teacher->MatProf, 'IdMod' => $this->module->IdMod]);
        $cours->groupes()->attach($futur->IdGroupe);

        $dashboard = $this->get($this->teacherSpace($this->teacher, '/'))->assertOk();
        $this->assertSame(['Courant'], $dashboard->viewData('groupes')->pluck('NomGroupe')->all());
        $this->assertSame(1, $dashboard->viewData('totalEvaluations'));
        $this->assertSame(0, $dashboard->viewData('totalCourses'));

        $evaluations = $this->get($this->teacherSpace($this->teacher, '/Devoirs-et-evaluations'))->assertOk();
        $this->assertSame(['Courant'], $evaluations->viewData('groupes')->pluck('NomGroupe')->all());
        $this->assertSame(['Courant'], $evaluations->viewData('createGroups')->pluck('NomGroupe')->all());
        $this->assertSame(['Devoir courant'], $evaluations->viewData('evaluations')->pluck('TitreEval')->all());

        $courses = $this->get($this->teacherSpace($this->teacher, '/Cours-et-ressources'))->assertOk();
        $this->assertSame(['Courant'], $courses->viewData('createGroups')->pluck('NomGroupe')->all());
        $this->assertSame(['Courant'], $courses->viewData('groupes')->pluck('NomGroupe')->all());
    }

    public function test_the_month_after_the_start_and_after_session_end_still_allow_creating_evaluations_and_courses(): void
    {
        $this->assign($this->group('Mois suivant', '2026-11', '2026-12'));
        $this->assign($this->group('Après fin', '2026-08', '2026-10'));
        $this->assign($this->group('Terminé', '2026-08', '2026-10', now()));

        $evaluations = $this->get($this->teacherSpace($this->teacher, '/Devoirs-et-evaluations'))->assertOk();
        $this->assertEqualsCanonicalizing(['Mois suivant', 'Après fin'], $evaluations->viewData('createGroups')->pluck('NomGroupe')->all());

        $courses = $this->get($this->teacherSpace($this->teacher, '/Cours-et-ressources'))->assertOk();
        $this->assertEqualsCanonicalizing(['Mois suivant', 'Après fin'], $courses->viewData('createGroups')->pluck('NomGroupe')->all());
    }

    private function group(string $name, string $start, ?string $end = null, mixed $finishedAt = null): Groupe
    {
        $group = Groupe::create(['NomGroupe' => $name, 'IdForm' => $this->formation->IdForm, 'SessionInscription' => $start, 'SessionFin' => $end]);

        if ($finishedAt !== null) {
            $group->forceFill(['TermineLe' => $finishedAt])->save();
        }

        return $group;
    }

    private function assign(Groupe $group): Groupe
    {
        $group->professeurs()->attach($this->teacher->MatProf, ['IdMod' => $this->module->IdMod]);

        return $group;
    }

    private function evaluation(Groupe $group, string $title): Evaluation
    {
        return Evaluation::create([
            'TitreEval' => $title, 'TypeEval' => 'devoir', 'IdMod' => $this->module->IdMod, 'MatProf' => $this->teacher->MatProf,
            'IdGroupe' => $group->IdGroupe, 'DateEcheance' => now()->addMonth(),
        ]);
    }
}
