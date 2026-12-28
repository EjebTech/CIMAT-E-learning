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

class TeacherGroupChoicesTest extends TestCase
{
    use ConnecteAdministrateur;
    use RefreshDatabase;

    private Module $module;

    private Professeur $teacher;

    private Groupe $current;

    private Groupe $former;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-10');
        $this->module = Module::create(['NomMod' => 'Tarification']);
        $this->teacher = Professeur::create([
            'NomProf' => 'Diallo',
            'PrenomProf' => 'Awa',
            'EmailProf' => 'awa@example.test',
            'MdpProf' => 'not-used-in-this-test',
            'IdMod' => $this->module->IdMod,
        ]);
        $this->current = $this->createGroup('Promo Décembre', '2026-12');
        $this->former = $this->createGroup('Promo Mars', '2026-03');
    }

    public function test_creation_forms_only_offer_started_groups_that_are_not_finished(): void
    {
        $this->createGroup('Promo Janvier', '2027-01');
        $this->createGroup('Promo Terminée', '2026-01')->forceFill(['TermineLe' => now()])->save();
        $this->actingAsTeacher($this->teacher);

        foreach (['cours-et-ressources', 'evaluations'] as $page) {
            $this->assertEqualsCanonicalizing(
                [$this->current->IdGroupe, $this->former->IdGroupe],
                $this->get(route("Professeur.{$page}"))->viewData('createGroups')->modelKeys()
            );
        }
    }

    public function test_server_refuses_creation_for_a_group_that_is_not_current(): void
    {
        $message = 'Ce groupe n’est pas un groupe de la session en cours.';
        $this->former = $this->createGroup('Promo Janvier', '2027-01');

        $this->post($this->teacherSpace($this->teacher, '/Cours-et-ressources'), [
            'TitreCours' => 'Cours',
            'TypeCours' => 'video',
            'Groupes' => [$this->former->IdGroupe],
        ])->assertSessionHasErrors(['Groupes.0' => $message]);
        $this->post($this->teacherSpace($this->teacher, '/Devoirs-et-evaluations'), [
            'TitreEval' => 'Devoir',
            'TypeEval' => 'devoir',
            'IdMod' => $this->module->IdMod,
            'IdGroupe' => $this->former->IdGroupe,
        ])->assertSessionHasErrors(['IdGroupe' => $message]);

        $this->assertDatabaseCount('cours', 0);
        $this->assertDatabaseCount('evaluations', 0);
    }

    public function test_list_filters_offer_every_group_with_its_session(): void
    {
        $course = $this->createCourse('Ancien cours', $this->former);
        $this->createCourse('Nouveau cours', $this->current);
        Evaluation::create([
            'TitreEval' => 'Ancien devoir',
            'TypeEval' => 'devoir',
            'IdMod' => $this->module->IdMod,
            'MatProf' => $this->teacher->MatProf,
            'IdGroupe' => $this->former->IdGroupe,
        ]);

        $this->actingAsTeacher($this->teacher);

        foreach (['cours-et-ressources', 'evaluations'] as $page) {
            $this->get(route("Professeur.{$page}", ['groupe' => $this->former->IdGroupe]))
                ->assertSee('Promo Mars · Mars 2026')
                ->assertSee('Promo Décembre · Décembre 2026');
        }

        $filtered = $this->get(route('Professeur.cours-et-ressources', ['groupe' => $this->former->IdGroupe]));
        $this->assertSame([$course->IdCours], $filtered->viewData('courses')->modelKeys());
    }

    public function test_updating_a_course_keeps_its_former_group(): void
    {
        $course = $this->createCourse('Ancien cours', $this->former);

        $this->actingAsTeacher($this->teacher);
        $page = $this->get(route('Professeur.cours-et-ressources'));
        $page->assertSee('data-groups="'.$this->former->IdGroupe.'"', false);
        $this->assertContains($this->former->IdGroupe, $page->viewData('editGroups')->modelKeys());

        $this->put($this->teacherSpace($this->teacher, "/Cours-et-ressources/{$course->IdCours}"), [
            'TitreCours' => 'Cours mis à jour',
            'TypeCours' => 'video',
            'Groupes' => [$this->former->IdGroupe, $this->current->IdGroupe],
        ])->assertSessionHasNoErrors();

        $this->assertEqualsCanonicalizing(
            [$this->former->IdGroupe, $this->current->IdGroupe],
            $course->groupes()->pluck('groupes.IdGroupe')->all()
        );
    }

    private function createGroup(string $name, string $session): Groupe
    {
        $formation = Formation::create(['NomForm' => "Formation {$name}"]);
        $group = Groupe::create(['NomGroupe' => $name, 'IdForm' => $formation->IdForm, 'SessionInscription' => $session]);
        $group->professeurs()->attach($this->teacher->MatProf, ['IdMod' => $this->module->IdMod]);

        return $group;
    }

    private function createCourse(string $title, Groupe $group): Cours
    {
        $course = Cours::create([
            'TitreCours' => $title,
            'TypeCours' => 'video',
            'IdMod' => $this->module->IdMod,
            'MatProf' => $this->teacher->MatProf,
        ]);
        $group->cours()->attach($course->IdCours);

        return $course;
    }
}
