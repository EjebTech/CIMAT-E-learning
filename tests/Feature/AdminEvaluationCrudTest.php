<?php

namespace Tests\Feature;

use App\Models\Cours;
use App\Models\Evaluation;
use App\Models\Formation;
use App\Models\Groupe;
use App\Models\Module;
use App\Models\Professeur;
use App\Models\Rendu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminEvaluationCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_evaluations(): void
    {
        Evaluation::factory()->create(['TitreEval' => 'Évaluation de sécurité']);

        $response = $this->get(route('Administrateur.liste-evaluations'));

        $response->assertOk()
            ->assertSee('Évaluation de sécurité')
            ->assertSee('Gestion des évaluations');
    }

    public function test_admin_can_create_an_evaluation_with_an_attachment(): void
    {
        Storage::fake('public');
        [$course, $professeur] = $this->createCourseAndProfessor();

        $response = $this->post(route('Administrateur.creer-evaluation'), [
            'TitreEval' => 'Évaluation de sécurité',
            'TypeEval' => 'Examen',
            'NoteMaxEval' => 25,
            'Instructions' => 'Répondre aux questions.',
            'IdCours' => $course->IdCours,
            'MatProf' => $professeur->MatProf,
            'IdGroupe' => $this->createGroup()->IdGroupe,
            'FichierEval' => UploadedFile::fake()->create('sujet.pdf', 100, 'application/pdf'),
        ]);

        $response->assertRedirect(route('Administrateur.liste-evaluations'));
        $evaluation = Evaluation::where('TitreEval', 'Évaluation de sécurité')->firstOrFail();
        $this->assertDatabaseHas('evaluations', [
            'CodeEval' => $evaluation->CodeEval,
            'TypeEval' => 'Examen',
            'NoteMaxEval' => 25,
            'IdCours' => $course->IdCours,
            'MatProf' => $professeur->MatProf,
        ]);
        Storage::disk('public')->assertExists($evaluation->FichierEval);
    }

    public function test_admin_can_update_and_delete_an_evaluation_file(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('evaluations/old.pdf', 'old file');
        [$course, $professeur] = $this->createCourseAndProfessor();
        $evaluation = Evaluation::create([
            'TitreEval' => 'Ancien titre',
            'TypeEval' => 'Devoir',
            'NoteMaxEval' => 20,
            'FichierEval' => 'evaluations/old.pdf',
            'IdCours' => $course->IdCours,
            'MatProf' => $professeur->MatProf,
        ]);

        $response = $this->put(route('Administrateur.modifier-evaluation', $evaluation), [
            'TitreEval' => 'Nouveau titre',
            'TypeEval' => 'Examen',
            'NoteMaxEval' => 30,
            'IdCours' => $course->IdCours,
            'MatProf' => $professeur->MatProf,
            'IdGroupe' => $this->createGroup()->IdGroupe,
            'FichierEval' => UploadedFile::fake()->create('nouveau-sujet.pdf', 100, 'application/pdf'),
        ]);

        $response->assertRedirect(route('Administrateur.liste-evaluations'));
        $evaluation->refresh();
        $this->assertSame('Nouveau titre', $evaluation->TitreEval);
        $this->assertEquals(30, (float) $evaluation->NoteMaxEval);
        Storage::disk('public')->assertMissing('evaluations/old.pdf');
        Storage::disk('public')->assertExists($evaluation->FichierEval);

        $deleteResponse = $this->delete(route('Administrateur.supprimer-evaluation', $evaluation));

        $deleteResponse->assertRedirect(route('Administrateur.liste-evaluations'));
        $this->assertModelMissing($evaluation);
        Storage::disk('public')->assertMissing($evaluation->FichierEval);
    }

    public function test_negative_maximum_score_is_rejected_with_a_french_message(): void
    {
        [$course, $professeur] = $this->createCourseAndProfessor();

        $response = $this->post(route('Administrateur.creer-evaluation'), [
            'TitreEval' => 'Note invalide',
            'TypeEval' => 'Examen',
            'NoteMaxEval' => -1,
            'IdCours' => $course->IdCours,
            'MatProf' => $professeur->MatProf,
            'IdGroupe' => $this->createGroup()->IdGroupe,
        ]);

        $response->assertSessionHasErrors(['NoteMaxEval' => 'La note maximale ne peut pas être négative.']);
        $this->assertDatabaseMissing('evaluations', ['TitreEval' => 'Note invalide']);
    }

    public function test_evaluation_cannot_be_deleted_while_it_has_rendus(): void
    {
        [$course, $professeur] = $this->createCourseAndProfessor();
        $evaluation = Evaluation::create([
            'TitreEval' => 'Évaluation avec rendu',
            'TypeEval' => 'Examen',
            'NoteMaxEval' => 20,
            'IdCours' => $course->IdCours,
            'MatProf' => $professeur->MatProf,
        ]);
        Rendu::create([
            'FichierRendu' => 'rendus/copied.pdf',
            'MatEtud' => 100,
            'CodeEval' => $evaluation->CodeEval,
        ]);

        $response = $this->delete(route('Administrateur.supprimer-evaluation', $evaluation));

        $response->assertRedirect(route('Administrateur.liste-evaluations'))
            ->assertSessionHas('error');
        $this->assertModelExists($evaluation);
    }

    /**
     * @return array{0: Cours, 1: Professeur}
     */
    private function createCourseAndProfessor(): array
    {
        $module = Module::create(['NomMod' => 'Sécurité']);
        $professeur = Professeur::create([
            'NomProf' => 'Diallo',
            'PrenomProf' => 'Awa',
            'EmailProf' => 'awa@example.test',
            'MdpProf' => 'password',
        ]);
        $course = Cours::create([
            'TitreCours' => 'Cours de sécurité',
            'DescCours' => null,
            'TypeCours' => 'pdf',
            'IdMod' => $module->IdMod,
            'MatProf' => $professeur->MatProf,
        ]);

        return [$course, $professeur];
    }

    private function createGroup(): Groupe
    {
        $formation = Formation::create(['NomForm' => 'PNC']);

        return Groupe::create(['NomGroupe' => 'Groupe '.Groupe::count(), 'IdForm' => $formation->IdForm]);
    }
}
