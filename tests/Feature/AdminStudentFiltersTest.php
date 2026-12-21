<?php

namespace Tests\Feature;

use App\Models\Etudiant;
use App\Models\Formation;
use App\Models\Groupe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ConnecteAdministrateur;
use Tests\TestCase;

class AdminStudentFiltersTest extends TestCase
{
    use ConnecteAdministrateur;
    use RefreshDatabase;

    private Formation $pnc;

    private Formation $escale;

    private Groupe $decemberGroup;

    private Groupe $januaryGroup;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pnc = Formation::create(['NomForm' => 'PNC']);
        $this->escale = Formation::create(['NomForm' => 'Escale']);
        $this->decemberGroup = Groupe::create(['NomGroupe' => 'Groupe Decembre', 'IdForm' => $this->pnc->IdForm, 'SessionInscription' => '2026-12']);
        $this->januaryGroup = Groupe::create(['NomGroupe' => 'Groupe Janvier', 'IdForm' => $this->escale->IdForm, 'SessionInscription' => '2027-01']);
    }

    public function test_the_list_filters_by_formation(): void
    {
        $this->createStudent('Alice', $this->pnc);
        $this->createStudent('Bob', $this->escale);

        $this->get(route('Administrateur.liste-etudiants', ['formation' => $this->escale->IdForm]))
            ->assertOk()
            ->assertSee('bob@example.test')
            ->assertDontSee('alice@example.test');
    }

    public function test_the_list_filters_by_the_session_of_the_current_group(): void
    {
        $december = $this->createStudent('Alice', $this->pnc, $this->decemberGroup);
        $this->createStudent('Bob', $this->escale, $this->januaryGroup);
        $former = $this->createStudent('Claire', $this->pnc);
        $this->januaryGroup->etudiants()->attach($former->MatEtud, ['DateDebut' => '2026-01-01', 'DateFin' => '2026-02-01']);

        $this->get(route('Administrateur.liste-etudiants', ['session' => '2026-12']))
            ->assertOk()
            ->assertSee($december->EmailEtud)
            ->assertDontSee('bob@example.test')
            ->assertDontSee('claire@example.test');
        $this->get(route('Administrateur.liste-etudiants', ['session' => '2027-01']))
            ->assertSee('bob@example.test')
            ->assertDontSee('claire@example.test');
    }

    public function test_students_without_a_current_group_can_be_listed(): void
    {
        $this->createStudent('Alice', $this->pnc, $this->decemberGroup);
        $former = $this->createStudent('Claire', $this->pnc);
        $this->decemberGroup->etudiants()->attach($former->MatEtud, ['DateDebut' => '2026-01-01', 'DateFin' => '2026-02-01']);
        $this->createStudent('Dan', $this->pnc);

        $this->get(route('Administrateur.liste-etudiants', ['session' => 'sans-groupe']))
            ->assertOk()
            ->assertSee('dan@example.test')
            ->assertSee('claire@example.test')
            ->assertDontSee('alice@example.test');
    }

    public function test_filters_combine_with_the_search_and_with_each_other(): void
    {
        $this->createStudent('Alice', $this->pnc, $this->decemberGroup);
        $this->createStudent('Alain', $this->pnc, $this->decemberGroup);
        $this->createStudent('Bob', $this->escale, $this->decemberGroup);

        $this->get(route('Administrateur.liste-etudiants', ['q' => 'Ali', 'formation' => $this->pnc->IdForm, 'session' => '2026-12']))
            ->assertOk()
            ->assertSee('alice@example.test')
            ->assertDontSee('alain@example.test')
            ->assertDontSee('bob@example.test');
        $this->get(route('Administrateur.liste-etudiants', ['formation' => $this->escale->IdForm, 'session' => '2026-12']))
            ->assertSee('bob@example.test')
            ->assertDontSee('alice@example.test');
    }

    public function test_invalid_values_are_ignored_without_error(): void
    {
        $this->createStudent('Alice', $this->pnc);
        $this->createStudent('Bob', $this->escale);

        foreach (['formation=999', 'formation=abc', 'session=nimporte', 'session=2026-13', 'formation[]=1&session[]=x'] as $query) {
            $this->get(route('Administrateur.liste-etudiants').'?'.$query)
                ->assertOk()
                ->assertSee('alice@example.test')
                ->assertSee('bob@example.test');
        }
    }

    public function test_the_filter_bar_lists_formations_and_current_sessions_and_keeps_the_selection(): void
    {
        $this->createStudent('Alice', $this->pnc, $this->decemberGroup);
        $this->createStudent('Bob', $this->escale, $this->januaryGroup);

        $page = $this->get(route('Administrateur.liste-etudiants', ['formation' => $this->pnc->IdForm, 'session' => '2026-12']))->assertOk();

        $page->assertSee('Toutes les formations')
            ->assertSee('Toutes les sessions')
            ->assertSee('Sans groupe')
            ->assertSeeInOrder(['janvier 2027', 'décembre 2026'])
            ->assertSee("value=\"{$this->pnc->IdForm}\" selected", false)
            ->assertSee('value="2026-12" selected', false)
            ->assertSee('1 résultat(s)')
            ->assertSee('Réinitialiser');
        $this->get(route('Administrateur.liste-etudiants'))->assertDontSee('Réinitialiser');
    }

    public function test_the_pagination_keeps_the_filters(): void
    {
        foreach (range(1, 12) as $index) {
            $this->createStudent("Eleve{$index}", $this->pnc, $this->decemberGroup);
        }

        $this->get(route('Administrateur.liste-etudiants', ['formation' => $this->pnc->IdForm, 'session' => '2026-12']))
            ->assertOk()
            ->assertSee('formation='.$this->pnc->IdForm.'&amp;session=2026-12&amp;page=2', false);
    }

    private function createStudent(string $name, Formation $formation, ?Groupe $group = null): Etudiant
    {
        $student = Etudiant::create([
            'NomEtud' => $name,
            'PrenomEtud' => 'Test',
            'EmailEtud' => strtolower($name).'@example.test',
            'MdpEtud' => 'not-used-in-this-test',
            'IdForm' => $formation->IdForm,
            'SessionInscription' => '2026-12',
        ]);

        $group?->etudiants()->attach($student->MatEtud, ['DateDebut' => '2026-12-01']);

        return $student;
    }
}
