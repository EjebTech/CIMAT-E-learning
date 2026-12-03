<?php

namespace Tests\Feature;

use App\Models\Cours;
use App\Models\Evaluation;
use App\Models\Module;
use App\Models\Professeur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CourseCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_list_courses_and_related_entity_options(): void
    {
        $module = Module::create(['NomMod' => 'Sécurité cabine']);
        $professeur = $this->createProfessor();
        $course = $this->createCourse($module, $professeur);

        $response = $this->get(route('Administrateur.cours'));

        $response->assertOk()
            ->assertSee('Sécurité cabine')
            ->assertSee('Awa Diallo')
            ->assertSee((string) $module->IdMod)
            ->assertSee((string) $professeur->MatProf);
        $this->assertModelExists($course);
    }

    public function test_administrator_can_create_a_course_with_an_uploaded_file(): void
    {
        Storage::fake('public');
        $module = Module::create(['NomMod' => 'Procédures']);
        $professeur = $this->createProfessor();

        $response = $this->post(route('Administrateur.creer-cours'), [
            'TitreCours' => 'Manuel PNC',
            'DescCours' => 'Procédures',
            'TypeCours' => 'pdf',
            'MatProf' => $professeur->MatProf,
            'IdMod' => $module->IdMod,
            'FichierCours' => UploadedFile::fake()->create('manuel.pdf', 100, 'application/pdf'),
        ]);

        $response->assertRedirect(route('Administrateur.cours'));
        $course = Cours::where('TitreCours', 'Manuel PNC')->firstOrFail();
        $this->assertDatabaseHas('cours', [
            'IdCours' => $course->IdCours,
            'TitreCours' => 'Manuel PNC',
            'TypeCours' => 'pdf',
            'MatProf' => $professeur->MatProf,
            'IdMod' => $module->IdMod,
        ]);
        Storage::disk('public')->assertExists($course->FichierCours);
    }

    public function test_course_file_and_url_are_optional(): void
    {
        $module = Module::create(['NomMod' => 'Culture générale']);
        $professeur = $this->createProfessor();

        $response = $this->post(route('Administrateur.creer-cours'), [
            'TitreCours' => 'Vidéo sans source',
            'TypeCours' => 'video',
            'IdMod' => $module->IdMod,
            'MatProf' => $professeur->MatProf,
        ]);

        $response->assertRedirect(route('Administrateur.cours'));
        $this->assertDatabaseHas('cours', [
            'TitreCours' => 'Vidéo sans source',
            'FichierCours' => null,
            'UrlCours' => null,
        ]);
    }

    public function test_administrator_can_update_a_course_and_remove_its_old_file(): void
    {
        Storage::fake('public');
        $oldPath = UploadedFile::fake()->create('old.mp4', 100, 'video/mp4')
            ->store('courses/video', 'public');
        $module = Module::create(['NomMod' => 'Sécurité']);
        $professeur = $this->createProfessor();
        $course = $this->createCourse($module, $professeur, [
            'TypeCours' => 'video',
            'FichierCours' => $oldPath,
        ]);

        $response = $this->post(route('Administrateur.modifier-cours', $course), [
            'TitreCours' => 'Nouvelle vidéo',
            'DescCours' => 'Description actualisée',
            'TypeCours' => 'video',
            'IdMod' => $module->IdMod,
            'MatProf' => $professeur->MatProf,
            'UrlCours' => 'https://example.test/video',
        ]);

        $response->assertRedirect(route('Administrateur.cours'));
        $course->refresh();
        $this->assertSame('Nouvelle vidéo', $course->TitreCours);
        $this->assertSame('https://example.test/video', $course->UrlCours);
        $this->assertNull($course->FichierCours);
        Storage::disk('public')->assertMissing($oldPath);
    }

    public function test_course_cannot_be_deleted_while_it_has_evaluations(): void
    {
        $module = Module::create(['NomMod' => 'Évaluation']);
        $professeur = $this->createProfessor();
        $course = $this->createCourse($module, $professeur);
        Evaluation::create([
            'TitreEval' => 'Évaluation liée',
            'TypeEval' => 'QCM',
            'NoteMaxEval' => 20,
            'IdCours' => $course->IdCours,
            'MatProf' => $professeur->MatProf,
        ]);

        $response = $this->delete(route('Administrateur.supprimer-cours', $course));

        $response->assertRedirect(route('Administrateur.cours'))
            ->assertSessionHas('error');
        $this->assertModelExists($course);
    }

    public function test_course_requires_existing_module_and_professor(): void
    {
        $response = $this->post(route('Administrateur.creer-cours'), [
            'TitreCours' => 'Cours sans références',
            'TypeCours' => 'pdf',
            'IdMod' => 999,
            'MatProf' => 999,
        ]);

        $response->assertSessionHasErrors(['IdMod', 'MatProf']);
        $this->assertDatabaseMissing('cours', ['TitreCours' => 'Cours sans références']);
    }

    private function createProfessor(): Professeur
    {
        return Professeur::create([
            'NomProf' => 'Diallo',
            'PrenomProf' => 'Awa',
            'EmailProf' => 'awa@example.test',
            'MdpProf' => 'not-used-in-this-test',
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createCourse(Module $module, Professeur $professeur, array $attributes = []): Cours
    {
        return Cours::create(array_merge([
            'TitreCours' => 'Cours de sécurité',
            'DescCours' => 'Description',
            'TypeCours' => 'pdf',
            'IdMod' => $module->IdMod,
            'MatProf' => $professeur->MatProf,
        ], $attributes));
    }
}
