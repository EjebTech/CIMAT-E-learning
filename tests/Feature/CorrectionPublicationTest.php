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
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ConnecteAdministrateur;
use Tests\TestCase;

class CorrectionPublicationTest extends TestCase
{
    use ConnecteAdministrateur;
    use RefreshDatabase;

    private Module $module;

    private Professeur $teacher;

    private Groupe $group;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $formation = Formation::create(['NomForm' => 'PNC']);
        $this->module = Module::create(['NomMod' => 'Sécurité']);
        $formation->modules()->attach($this->module->IdMod);
        $this->group = Groupe::create(['NomGroupe' => 'PNC A', 'IdForm' => $formation->IdForm, 'SessionInscription' => now()->format('Y-m')]);
        $this->teacher = Professeur::create([
            'NomProf' => 'Diallo',
            'PrenomProf' => 'Awa',
            'EmailProf' => 'awa@example.test',
            'MdpProf' => 'not-used-in-this-test',
            'IdMod' => $this->module->IdMod,
        ]);
        $this->group->professeurs()->attach($this->teacher->MatProf, ['IdMod' => $this->module->IdMod]);
    }

    public function test_correction_file_published_by_a_teacher_is_visible_to_the_group_only(): void
    {
        $student = $this->createStudent('jean@example.test', $this->group);
        $otherGroup = Groupe::create(['NomGroupe' => 'PNC B', 'IdForm' => $this->group->IdForm]);
        $outsider = $this->createStudent('paul@example.test', $otherGroup);

        $evaluation = $this->createEvaluation();

        $this->put($this->teacherSpace($this->teacher, "/Devoirs-et-evaluations/{$evaluation->CodeEval}"), $this->payload([
            'FichierCorrection' => UploadedFile::fake()->create('corrige.pdf', 100, 'application/pdf'),
        ]))->assertSessionHasNoErrors();

        $path = $evaluation->refresh()->FichierCorrection;
        $this->assertStringStartsWith('corrections/', $path);
        Storage::disk('public')->assertExists($path);
        foreach (['Published-Solutions', 'Homework&Corrections'] as $page) {
            $this->get($this->studentSpace($student, "/{$page}"))->assertOk()->assertSee(Storage::disk('public')->url($path));
            $this->get($this->studentSpace($outsider, "/{$page}"))->assertOk()->assertDontSee(Storage::disk('public')->url($path));
        }
    }

    public function test_correction_file_can_be_replaced_then_removed(): void
    {
        $evaluation = $this->createEvaluation('corrections/ancien.pdf');
        $url = route('Administrateur.modifier-evaluation', $evaluation);

        $this->put($url, $this->payload([
            'MatProf' => $this->teacher->MatProf,
            'FichierCorrection' => UploadedFile::fake()->create('nouveau.docx', 100, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ]))->assertSessionHasNoErrors();

        $replacement = $evaluation->refresh()->FichierCorrection;
        Storage::disk('public')->assertMissing('corrections/ancien.pdf');
        Storage::disk('public')->assertExists($replacement);

        $this->put($url, $this->payload(['MatProf' => $this->teacher->MatProf]))->assertSessionHasNoErrors();
        $this->assertSame($replacement, $evaluation->refresh()->FichierCorrection);

        $this->put($url, $this->payload(['MatProf' => $this->teacher->MatProf, 'SupprimerFichierCorrection' => '1']))
            ->assertSessionHasNoErrors();

        $this->assertNull($evaluation->refresh()->FichierCorrection);
        Storage::disk('public')->assertMissing($replacement);
    }

    public function test_deleting_an_evaluation_deletes_its_correction_file(): void
    {
        $evaluation = $this->createEvaluation('corrections/ancien.pdf');

        $this->delete($this->teacherSpace($this->teacher, "/Devoirs-et-evaluations/{$evaluation->CodeEval}"))
            ->assertSessionHas('success');

        $this->assertModelMissing($evaluation);
        Storage::disk('public')->assertMissing('corrections/ancien.pdf');
    }

    public function test_correction_file_must_be_a_pdf_or_word_document(): void
    {
        $evaluation = $this->createEvaluation();

        $response = $this->put(route('Administrateur.modifier-evaluation', $evaluation), $this->payload([
            'MatProf' => $this->teacher->MatProf,
            'FichierCorrection' => UploadedFile::fake()->create('corrige.exe', 100, 'application/x-msdownload'),
        ]));

        $response->assertSessionHasErrors(['FichierCorrection' => 'Le fichier de correction doit être un document PDF ou Word.']);
        $this->assertNull($evaluation->refresh()->FichierCorrection);
    }

    #[DataProvider('spaces')]
    public function test_a_correction_file_sent_at_creation_is_ignored(string $space, string $filename): void
    {
        $url = $space === 'admin'
            ? route('Administrateur.creer-evaluation')
            : $this->teacherSpace($this->teacher, '/Devoirs-et-evaluations');

        $this->post($url, $this->payload([
            'MatProf' => $this->teacher->MatProf,
            'FichierCorrection' => UploadedFile::fake()->create($filename, 100),
            'SupprimerFichierCorrection' => '1',
        ]))->assertSessionHasNoErrors();

        $this->assertNull(Evaluation::sole()->FichierCorrection);
        $this->assertSame([], Storage::disk('public')->allFiles('corrections'));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function spaces(): array
    {
        return [
            'administrateur, fichier valide' => ['admin', 'corrige.pdf'],
            'administrateur, fichier refusé à la modification' => ['admin', 'corrige.exe'],
            'formateur, fichier valide' => ['teacher', 'corrige.pdf'],
            'formateur, fichier refusé à la modification' => ['teacher', 'corrige.exe'],
        ];
    }

    public function test_only_the_edit_forms_offer_a_correction_file(): void
    {
        $this->createEvaluation();

        $admin = $this->get(route('Administrateur.liste-evaluations'))->assertOk()->getContent();
        $this->assertSame(1, substr_count($admin, 'name="FichierCorrection"'));
        $this->assertStringContainsString('id="edit_evaluation_correction"', $admin);

        // Côté formateur : le modal de modification, plus l'envoi rapide sur l'évaluation d'un collègue.
        $colleague = Professeur::create([
            'NomProf' => 'Koné',
            'PrenomProf' => 'Ali',
            'EmailProf' => 'ali@example.test',
            'MdpProf' => 'not-used-in-this-test',
            'IdMod' => $this->module->IdMod,
        ]);
        Evaluation::create($this->payload(['MatProf' => $colleague->MatProf]));
        $teacher = $this->get($this->teacherSpace($this->teacher, '/Devoirs-et-evaluations'))->assertOk()->getContent();
        $this->assertSame(2, substr_count($teacher, 'name="FichierCorrection"'));
        foreach (['exerciseModal', 'homeworkModal'] as $modal) {
            $start = strpos($teacher, 'id="'.$modal.'"');
            $this->assertStringNotContainsString('name="FichierCorrection"', substr($teacher, $start, strpos($teacher, '</form>', $start) - $start));
        }
    }

    public function test_admin_can_grade_a_submission_then_change_the_grade(): void
    {
        $student = $this->createStudent('jean@example.test', $this->group);
        $rendu = Rendu::create([
            'FichierRendu' => 'rendus/devoir.pdf',
            'MatEtud' => $student->MatEtud,
            'CodeEval' => $this->createEvaluation()->CodeEval,
        ]);
        $url = route('Administrateur.enregistrer-correction', $rendu);

        $this->post($url, ['Note' => 12, 'Commentaire' => 'Correct'])
            ->assertRedirect(route('Administrateur.liste-corrections'))
            ->assertSessionHas('success');
        $this->post($url, ['Note' => 14.5, 'Commentaire' => 'Après relecture'])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('corrections', 1);
        $this->assertDatabaseHas('corrections', ['CodeRendu' => $rendu->CodeRendu, 'Note' => 14.5, 'MatProf' => null, 'MatAdmin' => 1]);
        $this->get(route('Administrateur.liste-corrections'))->assertSee('Corrigé par l’administration');
        $this->get($this->studentSpace($student, '/Homework&Corrections'))->assertSee('Après relecture')->assertSee('Corrigé par l’administration');
    }

    public function test_teacher_grade_replaces_the_administration_as_corrector(): void
    {
        $student = $this->createStudent('jean@example.test', $this->group);
        $rendu = Rendu::create([
            'FichierRendu' => 'rendus/devoir.pdf',
            'MatEtud' => $student->MatEtud,
            'CodeEval' => $this->createEvaluation()->CodeEval,
        ]);
        Correction::create(['Note' => 10, 'CodeRendu' => $rendu->CodeRendu, 'MatAdmin' => 1]);

        $this->post($this->teacherSpace($this->teacher, "/Rendus/{$rendu->CodeRendu}/Correction"), ['Note' => 11])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('corrections', ['CodeRendu' => $rendu->CodeRendu, 'MatProf' => $this->teacher->MatProf, 'MatAdmin' => null]);
        $this->get($this->studentSpace($student, '/Homework&Corrections'))->assertSee('Corrigé par Awa Diallo');
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function payload(array $attributes = []): array
    {
        return array_merge([
            'TitreEval' => 'Devoir issues de secours',
            'TypeEval' => 'devoir',
            'DateEcheance' => now()->addWeek()->format('Y-m-d\TH:i'),
            'IdGroupe' => $this->group->IdGroupe,
            'IdMod' => $this->module->IdMod,
        ], $attributes);
    }

    private function createEvaluation(?string $correctionFile = null): Evaluation
    {
        if ($correctionFile) {
            Storage::disk('public')->put($correctionFile, 'corrigé');
        }

        return Evaluation::create($this->payload([
            'MatProf' => $this->teacher->MatProf,
            'FichierCorrection' => $correctionFile,
        ]));
    }

    private function createStudent(string $email, Groupe $group): Etudiant
    {
        $student = Etudiant::create([
            'NomEtud' => 'Dupont',
            'PrenomEtud' => 'Jean',
            'EmailEtud' => $email,
            'MdpEtud' => 'not-used-in-this-test',
        ]);
        $student->groupes()->attach($group->IdGroupe, ['DateDebut' => '2026-01-05']);

        return $student;
    }
}
