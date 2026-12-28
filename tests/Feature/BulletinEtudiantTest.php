<?php

namespace Tests\Feature;

use App\Models\Correction;
use App\Models\Etudiant;
use App\Models\Evaluation;
use App\Models\Formation;
use App\Models\Groupe;
use App\Models\Module;
use App\Models\Professeur;
use App\Models\Rendu;
use App\Services\MoyenneEtudiant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ConnecteAdministrateur;
use Tests\TestCase;

class BulletinEtudiantTest extends TestCase
{
    use ConnecteAdministrateur;
    use RefreshDatabase;

    private Module $english;

    private Module $pnc;

    private Professeur $englishTeacher;

    private Professeur $pncTeacher;

    private Groupe $group;

    private Etudiant $alice;

    protected function setUp(): void
    {
        parent::setUp();

        $this->english = Module::create(['NomMod' => 'Anglais']);
        $this->pnc = Module::create(['NomMod' => 'PNC']);
        $formation = Formation::create(['NomForm' => 'Personnel Navigant']);
        $formation->modules()->attach([$this->english->IdMod, $this->pnc->IdMod]);
        $this->englishTeacher = $this->createTeacher('Paul', 'Durand', $this->english);
        $this->pncTeacher = $this->createTeacher('Awa', 'Diallo', $this->pnc);
        $this->group = Groupe::create(['NomGroupe' => 'PNC A', 'IdForm' => $formation->IdForm, 'SessionInscription' => '2026-12']);
        $this->group->professeurs()->attach($this->englishTeacher->MatProf, ['IdMod' => $this->english->IdMod]);
        $this->group->professeurs()->attach($this->pncTeacher->MatProf, ['IdMod' => $this->pnc->IdMod]);
        $this->alice = $this->createStudent('Koné', 'Aïcha', 'alice@example.test');
        $this->group->etudiants()->attach($this->alice->id, ['DateDebut' => '2026-09-01']);
    }

    public function test_the_general_average_is_the_average_of_the_module_averages(): void
    {
        foreach ([10, 10, 10] as $rang => $note) {
            $this->gradeFor($this->alice, $this->evaluation($this->english, "Anglais {$rang}"), $note);
        }
        $this->gradeFor($this->alice, $this->evaluation($this->pnc, 'Examen PNC'), 18);
        $this->evaluation($this->createModuleWithoutCountedEvaluation(), 'Futur', now()->addMonth());

        $this->assertSame(14.0, app(MoyenneEtudiant::class)->dansGroupe($this->alice, $this->group));

        Evaluation::where('TitreEval', 'Futur')->delete();
        $this->terminer();

        $pivot = $this->group->etudiants()->whereKey($this->alice->id)->first()->pivot;
        $this->assertEquals(14, $pivot->Moyenne);
        $this->assertSame('reussi', $pivot->Resultat);
    }

    public function test_module_averages_are_rounded_before_the_general_average(): void
    {
        $this->gradeFor($this->alice, $this->evaluation($this->english, 'A'), 10);
        $this->gradeFor($this->alice, $this->evaluation($this->english, 'B'), 10);
        $this->gradeFor($this->alice, $this->evaluation($this->english, 'C'), 11);
        $this->gradeFor($this->alice, $this->evaluation($this->pnc, 'D'), 10);

        $this->assertSame(10.17, app(MoyenneEtudiant::class)->dansGroupe($this->alice, $this->group));
    }

    public function test_a_member_sees_the_report_with_every_evaluation_and_the_stored_average(): void
    {
        $graded = $this->evaluation($this->english, 'Dictée');
        $this->gradeFor($this->alice, $graded, 12);
        $unmarked = $this->evaluation($this->english, 'Oral');
        $this->evaluation($this->english, 'Rédaction');
        $this->terminer();
        Rendu::create(['FichierRendu' => 'rendus/oral.pdf', 'MatEtud' => $this->alice->id, 'CodeEval' => $unmarked->CodeEval]);
        $this->group->etudiants()->updateExistingPivot($this->alice->id, ['Moyenne' => 13.37, 'Resultat' => 'reussi']);

        $this->get($this->studentSpace($this->alice, "/Results/Bulletins/{$this->group->IdGroupe}"))
            ->assertOk()
            ->assertSeeInOrder(['CIMAT', 'Koné', 'Aïcha', 'Personnel Navigant', 'PNC A', 'Décembre 2026', $this->group->fresh()->TermineLe->format('d/m/Y')])
            ->assertSeeInOrder(['Anglais', 'Formateur : Paul Durand', 'Dictée', '12,00', 'Oral', '0,00', '(Non corrigé)', 'Rédaction', '0,00', '(Non rendu)', 'Moyenne du module', '4,00'])
            ->assertSeeInOrder(['PNC', 'Formateur : Awa Diallo', 'Aucune évaluation', 'Moyenne du module', '—'])
            ->assertSeeInOrder(['Moyenne générale', '13,37 / 20', 'Résultat', 'Réussi'])
            ->assertSee('Télécharger en PDF')
            ->assertSee('/Pdf', false);
    }

    public function test_access_is_refused_to_non_members_unfinished_groups_and_members_who_left_before_the_closure(): void
    {
        $stranger = $this->createStudent('Autre', 'Eve', 'eve@example.test');
        $leaver = $this->createStudent('Parti', 'Tom', 'tom@example.test');
        $late = $this->createStudent('Tard', 'Léa', 'lea@example.test');
        $this->group->etudiants()->attach($leaver->id, ['DateDebut' => '2026-09-01', 'DateFin' => '2026-10-01']);
        $this->group->etudiants()->attach($late->id, ['DateDebut' => '2026-09-01']);

        $url = fn (Etudiant $student, string $suffix = ''): string => $this->studentSpace($student, "/Results/Bulletins/{$this->group->IdGroupe}{$suffix}");

        $this->get($url($this->alice))->assertNotFound();
        $this->get($url($this->alice, '/Pdf'))->assertNotFound();

        $this->terminer();
        $this->group->etudiants()->updateExistingPivot($late->id, ['DateFin' => '2026-12-20', 'Moyenne' => 8, 'Resultat' => 'echoue']);

        $this->get($url($this->alice))->assertOk();
        $this->get($url($stranger))->assertNotFound();
        $this->get($url($stranger, '/Pdf'))->assertNotFound();
        $this->get($url($leaver))->assertNotFound();
        $this->get($url($late))->assertOk();
    }

    public function test_the_pdf_is_downloaded_with_the_expected_file_name(): void
    {
        $this->gradeFor($this->alice, $this->evaluation($this->english, 'Dictée'), 12);
        $this->terminer();

        $response = $this->get($this->studentSpace($this->alice, "/Results/Bulletins/{$this->group->IdGroupe}/Pdf"));

        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('bulletin-kone-aicha-pnc-a.pdf', $response->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_the_results_page_links_to_the_report_of_finished_groups_only(): void
    {
        $this->get($this->studentSpace($this->alice, '/Results'))->assertOk()->assertDontSee('Voir mon bulletin');

        $this->terminer();

        $this->get($this->studentSpace($this->alice, '/Results'))->assertOk()
            ->assertSee('Voir mon bulletin')
            ->assertSee("/Results/Bulletins/{$this->group->IdGroupe}", false);

        $this->group->etudiants()->updateExistingPivot($this->alice->id, ['DateFin' => '2026-12-20', 'Moyenne' => 8, 'Resultat' => 'echoue']);

        $this->get($this->studentSpace($this->alice, '/Results'))->assertOk()
            ->assertSee('Groupes précédents')
            ->assertSee('Voir mon bulletin');
    }

    private function terminer(): void
    {
        foreach ($this->group->professeurs()->get() as $teacher) {
            $this->post($this->teacherSpace($teacher, "/Mes-groupes/{$this->group->IdGroupe}/Terminer"));
        }

        $this->assertTrue($this->group->fresh()->estTermine());
    }

    private function createModuleWithoutCountedEvaluation(): Module
    {
        $module = Module::create(['NomMod' => 'Futur']);
        $teacher = $this->createTeacher('Luc', 'Martin', $module);
        $this->group->professeurs()->attach($teacher->MatProf, ['IdMod' => $module->IdMod]);

        return $module;
    }

    private function evaluation(Module $module, string $title, mixed $deadline = null): Evaluation
    {
        return Evaluation::create([
            'TitreEval' => $title, 'TypeEval' => 'devoir', 'IdMod' => $module->IdMod,
            'MatProf' => $module->is($this->english) ? $this->englishTeacher->MatProf : $this->pncTeacher->MatProf,
            'IdGroupe' => $this->group->IdGroupe, 'DateEcheance' => $deadline ?? now()->subDay(),
        ]);
    }

    private function gradeFor(Etudiant $student, Evaluation $evaluation, float $note): void
    {
        $rendu = Rendu::create(['FichierRendu' => 'rendus/a.pdf', 'MatEtud' => $student->id, 'CodeEval' => $evaluation->CodeEval]);
        Correction::create(['Note' => $note, 'CodeRendu' => $rendu->CodeRendu, 'MatProf' => $evaluation->MatProf]);
    }

    private function createTeacher(string $firstName, string $lastName, Module $module): Professeur
    {
        return Professeur::create([
            'NomProf' => $lastName, 'PrenomProf' => $firstName, 'EmailProf' => strtolower($firstName).'@example.test',
            'MdpProf' => 'secret123', 'IdMod' => $module->IdMod,
        ]);
    }

    private function createStudent(string $lastName, string $firstName, string $email): Etudiant
    {
        return Etudiant::forceCreate([
            'nom' => $lastName, 'prenom' => $firstName, 'email' => $email, 'password' => 'x',
            'formation_id' => $this->group->IdForm, 'SessionInscription' => '2026-12',
        ]);
    }
}
