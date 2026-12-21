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
use Tests\Concerns\ConnecteSelonEspace;
use Tests\TestCase;

class TeacherPaginationTest extends TestCase
{
    use ConnecteSelonEspace;
    use RefreshDatabase;

    private Professeur $teacher;

    private Groupe $group;

    private Module $module;

    protected function setUp(): void
    {
        parent::setUp();

        $formation = Formation::create(['NomForm' => 'PNC']);
        $this->group = Groupe::create(['NomGroupe' => 'PNC 1', 'IdForm' => $formation->IdForm, 'SessionInscription' => now()->format('Y-m')]);
        $this->module = Module::create(['NomMod' => 'Sécurité']);
        $this->teacher = Professeur::create([
            'NomProf' => 'Diallo',
            'PrenomProf' => 'Awa',
            'EmailProf' => 'awa@example.test',
            'MdpProf' => 'secret123',
            'IdMod' => $this->module->IdMod,
        ]);
        $this->teacher->groupes()->attach($this->group->IdGroupe, ['IdMod' => $this->module->IdMod]);
    }

    public function test_courses_are_paginated_and_filtered_on_the_server(): void
    {
        foreach (range(1, 7) as $number) {
            $this->createCourse("Support {$number}", 'pdf');
        }
        $this->createCourse('Vidéo unique', 'video');

        $page = $this->get($this->url('/Cours-et-ressources'))->assertOk();
        $this->assertCount(6, $page->viewData('courses'));
        $this->assertSame(['all' => 8, 'pdf' => 7, 'video' => 1], $page->viewData('courseCounts'));
        $page->assertSee('class="space_pagination"', false);

        $this->assertCount(2, $this->get($this->url('/Cours-et-ressources?page=2'))->viewData('courses'));
        $this->assertSame(['Vidéo unique'], $this->get($this->url('/Cours-et-ressources?type=video'))->viewData('courses')->pluck('TitreCours')->all());
        $this->assertSame(['Support 3'], $this->get($this->url('/Cours-et-ressources?q=support+3'))->viewData('courses')->pluck('TitreCours')->all());
        $this->get($this->url('/Cours-et-ressources?type=pdf'))->assertSee('type=pdf&amp;page=2', false);
    }

    public function test_evaluations_page_is_paginated_and_does_not_list_submissions(): void
    {
        foreach (range(1, 7) as $number) {
            $this->createEvaluation("Exercice {$number}", 'exercice');
        }
        $devoir = $this->createEvaluation('Devoir unique', 'devoir');
        $this->createSubmission($devoir, 'Marie', 'Traoré');

        $page = $this->get($this->url('/Devoirs-et-evaluations'))->assertOk()
            ->assertDontSee('Travaux rendus</h2>', false)
            ->assertDontSee('Marie Traoré')
            ->assertDontSee('grading_form', false)
            ->assertSee('class="space_pagination"', false);

        $this->assertCount(6, $page->viewData('evaluations'));
        $this->assertSame(8, $page->viewData('evaluationsCount'));
        $this->assertSame(1, $page->viewData('pendingCount'));
        $this->assertSame(['Devoir unique'], $this->get($this->url('/Devoirs-et-evaluations?type=devoir'))->viewData('evaluations')->pluck('TitreEval')->all());
        $this->assertSame(7, $this->get($this->url('/Devoirs-et-evaluations?type=exercice'))->viewData('evaluations')->total());
        $this->assertSame(['Exercice 5'], $this->get($this->url('/Devoirs-et-evaluations?q=exercice+5'))->viewData('evaluations')->pluck('TitreEval')->all());
    }

    public function test_submissions_have_their_own_paginated_and_filtered_page(): void
    {
        $exercise = $this->createEvaluation('Exercice A', 'exercice');
        $homework = $this->createEvaluation('Devoir B', 'devoir');
        foreach (range(1, 6) as $number) {
            $this->createSubmission($exercise, "Élève{$number}", 'Test');
        }
        $graded = $this->createSubmission($homework, 'Marie', 'Traoré');
        Correction::create(['Note' => 12, 'CodeRendu' => $graded->CodeRendu, 'MatProf' => $this->teacher->MatProf]);

        $page = $this->get($this->url('/Travaux-rendus'))->assertOk()
            ->assertSee('Travaux rendus')
            ->assertSee('grading_form', false)
            ->assertDontSee('Créer un exercice')
            ->assertDontSee('Exercices et devoirs</h2>', false)
            ->assertSee('class="space_pagination"', false);

        $this->assertSame(7, $page->viewData('submissions')->total());
        $this->assertCount(6, $page->viewData('submissions'));
        $this->assertSame(6, $page->viewData('pendingCount'));
        $this->assertSame(1, $page->viewData('correctedCount'));

        $this->assertSame(1, $this->get($this->url('/Travaux-rendus?statut=corrected'))->viewData('submissions')->total());
        $this->assertSame(6, $this->get($this->url('/Travaux-rendus?statut=pending'))->viewData('submissions')->total());
        $this->assertSame(1, $this->get($this->url('/Travaux-rendus?type=devoir'))->viewData('submissions')->total());
        $this->assertSame(1, $this->get($this->url('/Travaux-rendus?q=traoré'))->viewData('submissions')->total());
        $this->assertSame(6, $this->get($this->url('/Travaux-rendus?q=exercice+a'))->viewData('submissions')->total());
        $this->get($this->url('/Travaux-rendus?q=a'))->assertSee('q=a&amp;page=2', false);
    }

    public function test_submissions_page_only_shows_the_work_of_the_selected_group(): void
    {
        $otherGroup = Groupe::create(['NomGroupe' => 'Fret', 'IdForm' => $this->group->IdForm, 'SessionInscription' => now()->format('Y-m')]);
        $this->teacher->groupes()->attach($otherGroup->IdGroupe, ['IdMod' => $this->module->IdMod]);
        $this->createSubmission($this->createEvaluation('Devoir PNC', 'devoir'), 'Marie', 'Traoré');
        $this->createSubmission($this->createEvaluation('Devoir Fret', 'devoir', $otherGroup), 'Paul', 'Kouassi');

        $this->get($this->url('/Travaux-rendus?groupe='.$otherGroup->IdGroupe))
            ->assertSee('Paul Kouassi')
            ->assertDontSee('Marie Traoré');
    }

    public function test_teacher_menu_separates_evaluations_from_submitted_work(): void
    {
        $this->get($this->url('/Devoirs-et-evaluations'))
            ->assertSee('href="'.route('Professeur.rendus', $this->teacher).'"', false)
            ->assertSee('Travaux rendus');
    }

    public function test_teacher_pages_show_the_group_period(): void
    {
        $this->group->update(['SessionInscription' => '2026-12', 'SessionFin' => '2027-02']);

        foreach (['/Devoirs-et-evaluations', '/Mes-groupes'] as $page) {
            $this->get($this->url($page))->assertSee('Décembre 2026 – février 2027');
        }
    }

    public function test_grading_from_the_submissions_page_returns_to_that_page(): void
    {
        $rendu = $this->createSubmission($this->createEvaluation('Devoir', 'devoir'), 'Marie', 'Traoré');

        $this->post($this->url("/Rendus/{$rendu->CodeRendu}/Correction"), ['Note' => 14])
            ->assertRedirect($this->url('/Travaux-rendus'));
    }

    private function createCourse(string $title, string $type): Cours
    {
        return Cours::create(['TitreCours' => $title, 'TypeCours' => $type, 'IdMod' => $this->module->IdMod, 'MatProf' => $this->teacher->MatProf]);
    }

    private function createEvaluation(string $title, string $type, ?Groupe $group = null): Evaluation
    {
        return Evaluation::create([
            'TitreEval' => $title,
            'TypeEval' => $type,
            'IdMod' => $this->module->IdMod,
            'MatProf' => $this->teacher->MatProf,
            'IdGroupe' => ($group ?? $this->group)->IdGroupe,
        ]);
    }

    private function createSubmission(Evaluation $evaluation, string $firstName, string $lastName): Rendu
    {
        $student = Etudiant::create([
            'NomEtud' => $lastName,
            'PrenomEtud' => $firstName,
            'EmailEtud' => 'eleve'.Etudiant::count().'@example.test',
            'MdpEtud' => 'secret123',
        ]);
        $student->groupes()->attach($evaluation->IdGroupe, ['DateDebut' => now()->toDateString()]);

        return Rendu::create(['FichierRendu' => 'rendus/devoir.pdf', 'MatEtud' => $student->MatEtud, 'CodeEval' => $evaluation->CodeEval]);
    }

    private function url(string $path): string
    {
        return "/Teacher/{$this->teacher->MatProf}{$path}";
    }
}
