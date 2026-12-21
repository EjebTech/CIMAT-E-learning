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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ConnecteAdministrateur;
use Tests\TestCase;

class EvaluationDeadlineTest extends TestCase
{
    use ConnecteAdministrateur;
    use RefreshDatabase;

    private const NOW = '2026-12-17 10:00:00';

    private Module $module;

    private Professeur $teacher;

    private Groupe $group;

    private Etudiant $student;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(self::NOW);
        Storage::fake('public');

        $formation = Formation::create(['NomForm' => 'PNC']);
        $this->module = Module::create(['NomMod' => 'Sécurité']);
        $formation->modules()->attach($this->module->IdMod);
        $this->group = Groupe::create(['NomGroupe' => 'PNC A', 'IdForm' => $formation->IdForm, 'SessionInscription' => '2026-12']);
        $this->teacher = Professeur::create([
            'NomProf' => 'Diallo',
            'PrenomProf' => 'Awa',
            'EmailProf' => 'awa@example.test',
            'MdpProf' => 'not-used-in-this-test',
            'IdMod' => $this->module->IdMod,
        ]);
        $this->group->professeurs()->attach($this->teacher->MatProf, ['IdMod' => $this->module->IdMod]);
        $this->student = Etudiant::create([
            'NomEtud' => 'Dupont',
            'PrenomEtud' => 'Jean',
            'EmailEtud' => 'jean@example.test',
            'MdpEtud' => 'not-used-in-this-test',
        ]);
        $this->student->groupes()->attach($this->group->IdGroupe, ['DateDebut' => '2026-12-01']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_the_application_runs_on_the_abidjan_timezone(): void
    {
        $this->assertSame('Africa/Abidjan', config('app.timezone'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function spaces(): array
    {
        return ['administrateur' => ['admin'], 'formateur' => ['teacher']];
    }

    #[DataProvider('spaces')]
    public function test_the_deadline_is_required_and_must_be_in_the_future_at_creation(string $space): void
    {
        $this->post(...$this->creation($space, ['DateEcheance' => null]))
            ->assertSessionHasErrors(['DateEcheance' => "La date d'échéance est obligatoire."]);
        $this->post(...$this->creation($space, ['DateEcheance' => '2026-12-17T09:00']))
            ->assertSessionHasErrors(['DateEcheance' => "La date d'échéance doit être postérieure à maintenant."]);
        $this->post(...$this->creation($space, ['DateEcheance' => 'pas une date']))
            ->assertSessionHasErrors('DateEcheance');
        $this->assertDatabaseCount('evaluations', 0);

        $this->post(...$this->creation($space, ['DateEcheance' => '2026-12-20T18:00']))
            ->assertSessionHasNoErrors();

        $this->assertSame('2026-12-20 18:00:00', Evaluation::sole()->DateEcheance->format('Y-m-d H:i:s'));
    }

    #[DataProvider('spaces')]
    public function test_the_deadline_can_be_extended_or_reopened_and_an_overdue_title_can_change(string $space): void
    {
        $evaluation = $this->createEvaluation('2026-12-16 18:00:00');
        $this->assertTrue($evaluation->estEchue());

        $this->put(...$this->update($space, $evaluation, [
            'TitreEval' => 'Nouveau titre',
            'DateEcheance' => '2026-12-16T18:00',
        ]))->assertSessionHasNoErrors();
        $evaluation->refresh();
        $this->assertSame('Nouveau titre', $evaluation->TitreEval);
        $this->assertSame('2026-12-16 18:00:00', $evaluation->DateEcheance->format('Y-m-d H:i:s'));

        $this->put(...$this->update($space, $evaluation, ['DateEcheance' => '2026-12-31T08:30']))->assertSessionHasNoErrors();
        $evaluation->refresh();
        $this->assertSame('2026-12-31 08:30:00', $evaluation->DateEcheance->format('Y-m-d H:i:s'));
        $this->assertFalse($evaluation->estEchue());

        $this->put(...$this->update($space, $evaluation, ['DateEcheance' => 'invalide']))->assertSessionHasErrors('DateEcheance');
        $this->put(...$this->update($space, $evaluation, ['DateEcheance' => '']))
            ->assertSessionHasErrors(['DateEcheance' => "La date d'échéance est obligatoire."]);
    }

    #[DataProvider('spaces')]
    public function test_an_evaluation_without_deadline_can_be_edited_with_an_empty_field(string $space): void
    {
        $evaluation = $this->createEvaluation(null);

        $this->put(...$this->update($space, $evaluation, ['TitreEval' => 'Sans échéance', 'DateEcheance' => '']))
            ->assertSessionHasNoErrors();

        $this->assertSame('Sans échéance', $evaluation->fresh()->TitreEval);
        $this->assertNull($evaluation->fresh()->DateEcheance);
        $this->assertFalse($evaluation->fresh()->estEchue());
    }

    public function test_the_forms_offer_the_deadline_and_the_lists_show_it(): void
    {
        $overdue = $this->createEvaluation('2026-12-16 18:30:00');

        $admin = $this->get(route('Administrateur.liste-evaluations'))->assertOk();
        $admin->assertSee('name="DateEcheance"', false)
            ->assertSee('Échéance : 16/12/2026 à 18:30', false)
            ->assertSee('Échue')
            ->assertSee('data-deadline="2026-12-16T18:30"', false);
        $this->assertSame(2, substr_count($admin->getContent(), 'name="DateEcheance"'));

        $teacher = $this->get($this->teacherSpace($this->teacher, '/Devoirs-et-evaluations'))->assertOk();
        $teacher->assertSee('Échéance : 16/12/2026 à 18:30', false)
            ->assertSee('Échue')
            ->assertSee('data-deadline="2026-12-16T18:30"', false);
        $this->assertSame(3, substr_count($teacher->getContent(), 'name="DateEcheance"'));
        $this->assertTrue($overdue->estEchue());
    }

    public function test_a_student_can_submit_before_the_deadline_or_when_there_is_none(): void
    {
        $open = $this->createEvaluation('2026-12-17 10:01:00');
        $noDeadline = $this->createEvaluation(null);

        foreach ([$open, $noDeadline] as $evaluation) {
            $this->post($this->submissionUrl($evaluation), ['FichierRendu' => UploadedFile::fake()->create('rendu.pdf', 10, 'application/pdf')])
                ->assertSessionHas('success');
        }

        $this->assertDatabaseCount('rendus', 2);
    }

    public function test_a_student_cannot_submit_replace_or_delete_after_the_deadline(): void
    {
        $evaluation = $this->createEvaluation('2026-12-17 10:30:00');
        $this->student->refresh();
        $page = $this->get($this->studentUrl('/Homework&Corrections'))->assertOk();
        $this->assertSame(1, substr_count($page->getContent(), 'onclick="openSubmissionForm('));

        $rendu = Rendu::create(['FichierRendu' => 'rendus/ancien.pdf', 'MatEtud' => $this->student->MatEtud, 'CodeEval' => $evaluation->CodeEval]);
        Storage::disk('public')->put('rendus/ancien.pdf', 'contenu');

        // L'étudiant a ouvert la page avant l'échéance : le serveur refuse un envoi fait après.
        Carbon::setTestNow('2026-12-17 10:31:00');

        $this->put($this->studentUrl("/Submissions/{$rendu->CodeRendu}"), ['FichierRendu' => UploadedFile::fake()->create('nouveau.pdf', 10, 'application/pdf')])
            ->assertSessionHas('error', 'Le délai de rendu est dépassé pour cette évaluation.');
        $this->delete($this->studentUrl("/Submissions/{$rendu->CodeRendu}"))
            ->assertSessionHas('error', 'Le délai de rendu est dépassé pour cette évaluation.');

        $this->assertSame('rendus/ancien.pdf', $rendu->fresh()->FichierRendu);
        Storage::disk('public')->assertExists('rendus/ancien.pdf');
        $this->assertSame(['rendus/ancien.pdf'], Storage::disk('public')->allFiles('rendus'));

        $rendu->delete();
        Storage::disk('public')->delete('rendus/ancien.pdf');
        $this->post($this->submissionUrl($evaluation), ['FichierRendu' => UploadedFile::fake()->create('tardif.pdf', 10, 'application/pdf')])
            ->assertSessionHas('error', 'Le délai de rendu est dépassé pour cette évaluation.');

        $this->assertDatabaseCount('rendus', 0);
        $this->assertSame([], Storage::disk('public')->allFiles('rendus'));
    }

    public function test_the_teacher_can_still_grade_after_the_deadline(): void
    {
        $evaluation = $this->createEvaluation('2026-12-16 18:00:00');
        $rendu = Rendu::create(['FichierRendu' => 'rendus/a.pdf', 'MatEtud' => $this->student->MatEtud, 'CodeEval' => $evaluation->CodeEval]);

        $this->post($this->teacherSpace($this->teacher, "/Rendus/{$rendu->CodeRendu}/Correction"), ['Note' => 14])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Correction::count());
    }

    public function test_student_page_shows_the_deadline_and_the_submit_button_before_it(): void
    {
        $this->createEvaluation('2026-12-20 18:00:00');
        $soon = $this->createEvaluation('2026-12-18 09:00:00', 'Bientôt');

        $page = $this->get($this->studentUrl('/Homework&Corrections'))->assertOk();

        $page->assertSee('À rendre avant le 20/12/2026 à 18:00', false)
            ->assertSee('À rendre avant le 18/12/2026 à 09:00', false)
            ->assertSee('<i class="fa-solid fa-upload"></i> Soumettre', false)
            ->assertDontSee("Vous n'avez pas rendu le corrigé à temps.", false);
        $this->assertSame(2, substr_count($page->getContent(), 'onclick="openSubmissionForm('));
        $this->assertSame(1, substr_count($page->getContent(), 'deadline_badge warning'));
        $this->assertFalse($soon->estEchue());
    }

    public function test_student_page_after_the_deadline_without_a_submission(): void
    {
        $this->createEvaluation('2026-12-16 18:00:00');

        $page = $this->get($this->studentUrl('/Homework&Corrections'))->assertOk();

        $page->assertSee("Vous n'avez pas rendu le corrigé à temps.", false)
            ->assertDontSee('<i class="fa-solid fa-upload"></i> Soumettre', false)
            ->assertDontSee('onclick="openSubmissionForm(', false)
            ->assertDontSee('À rendre avant', false);
        $this->assertSame(0, substr_count($page->getContent(), 'deadline_badge urgent"><i class="fa-regular fa-clock"></i> À rendre'));
    }

    public function test_student_page_after_the_deadline_with_a_submission(): void
    {
        $evaluation = $this->createEvaluation('2026-12-16 18:00:00');
        Rendu::create(['FichierRendu' => 'rendus/a.pdf', 'MatEtud' => $this->student->MatEtud, 'CodeEval' => $evaluation->CodeEval]);

        $this->get($this->studentUrl('/Homework&Corrections'))
            ->assertOk()
            ->assertSee('Mon rendu')
            ->assertSee('Délai dépassé')
            ->assertDontSee('<i class="fa-solid fa-upload"></i> Remplacer', false)
            ->assertDontSee('<i class="fa-solid fa-trash"></i> Supprimer', false)
            ->assertDontSee("Vous n'avez pas rendu le corrigé à temps.", false);
    }

    public function test_student_page_without_deadline_is_unchanged(): void
    {
        $this->createEvaluation(null);

        $this->get($this->studentUrl('/Homework&Corrections'))
            ->assertOk()
            ->assertSee('<i class="fa-solid fa-upload"></i> Soumettre', false)
            ->assertSee('deadline_badge urgent"><i class="fa-regular fa-clock"></i> À rendre', false)
            ->assertDontSee('À rendre avant', false)
            ->assertDontSee('Délai dépassé');
    }

    private function createEvaluation(?string $deadline, string $title = 'Devoir'): Evaluation
    {
        return Evaluation::create([
            'TitreEval' => $title,
            'TypeEval' => 'devoir',
            'IdMod' => $this->module->IdMod,
            'MatProf' => $this->teacher->MatProf,
            'IdGroupe' => $this->group->IdGroupe,
            'DateEcheance' => $deadline,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array{string, array<string, mixed>}
     */
    private function creation(string $space, array $attributes): array
    {
        $data = [
            'TitreEval' => 'Devoir de secours',
            'TypeEval' => 'devoir',
            'Instructions' => 'Répondez.',
            'IdGroupe' => $this->group->IdGroupe,
            'IdMod' => $this->module->IdMod,
            'MatProf' => $this->teacher->MatProf,
            ...$attributes,
        ];

        return [
            $space === 'admin' ? route('Administrateur.creer-evaluation') : $this->teacherSpace($this->teacher, '/Devoirs-et-evaluations'),
            $data,
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array{string, array<string, mixed>}
     */
    private function update(string $space, Evaluation $evaluation, array $attributes): array
    {
        [, $data] = $this->creation($space, [
            'TitreEval' => $evaluation->TitreEval,
            'DateEcheance' => $evaluation->DateEcheance?->format('Y-m-d\TH:i'),
            ...$attributes,
        ]);

        return [
            $space === 'admin'
                ? route('Administrateur.modifier-evaluation', $evaluation)
                : $this->teacherSpace($this->teacher, "/Devoirs-et-evaluations/{$evaluation->CodeEval}"),
            $data,
        ];
    }

    private function studentUrl(string $path): string
    {
        return $this->studentSpace($this->student, "{$path}");
    }

    private function submissionUrl(Evaluation $evaluation): string
    {
        return $this->studentUrl("/Homework/{$evaluation->CodeEval}/Submission");
    }
}
