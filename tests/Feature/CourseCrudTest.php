<?php

namespace Tests\Feature;

use App\Models\Cours;
use App\Models\Evaluation;
use App\Models\Formation;
use App\Models\Groupe;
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
            'Groupes' => [$this->createGroup($professeur)->IdGroupe],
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
            'Groupes' => [$this->createGroup($professeur)->IdGroupe],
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
            'Groupes' => [$this->createGroup($professeur)->IdGroupe],
        ]);

        $response->assertRedirect(route('Administrateur.cours'));
        $course->refresh();
        $this->assertSame('Nouvelle vidéo', $course->TitreCours);
        $this->assertSame('https://example.test/video', $course->UrlCours);
        $this->assertNull($course->FichierCours);
        Storage::disk('public')->assertMissing($oldPath);
    }

    public function test_course_is_sent_to_the_chosen_group(): void
    {
        $module = Module::create(['NomMod' => 'Sécurité']);
        $professeur = $this->createProfessor();
        $group = $this->createGroup($professeur, 'PNC A');
        $this->createGroup($professeur, 'PNC B');

        $response = $this->post(route('Administrateur.creer-cours'), $this->coursePayload($module, $professeur, [$group->IdGroupe]));

        $response->assertRedirect(route('Administrateur.cours'));
        $this->assertSame([$group->IdGroupe], Cours::firstOrFail()->groupes->pluck('IdGroupe')->all());
        $this->get(route('Administrateur.cours'))->assertSee('PNC A');
    }

    public function test_course_can_be_sent_to_two_groups(): void
    {
        $module = Module::create(['NomMod' => 'Sécurité']);
        $professeur = $this->createProfessor();
        $groupIds = [$this->createGroup($professeur, 'PNC A')->IdGroupe, $this->createGroup($professeur, 'PNC B')->IdGroupe];

        $response = $this->post(route('Administrateur.creer-cours'), $this->coursePayload($module, $professeur, $groupIds));

        $response->assertRedirect(route('Administrateur.cours'));
        $this->assertDatabaseCount('cours_groupe', 2);
        $this->assertEqualsCanonicalizing($groupIds, Cours::firstOrFail()->groupes->pluck('IdGroupe')->all());
    }

    public function test_course_cannot_be_created_without_a_group(): void
    {
        $module = Module::create(['NomMod' => 'Sécurité']);
        $professeur = $this->createProfessor();
        $this->createGroup($professeur);

        $response = $this->post(route('Administrateur.creer-cours'), $this->coursePayload($module, $professeur, []));

        $response->assertSessionHasErrors(['Groupes' => 'Veuillez choisir au moins un groupe.']);
        $this->assertDatabaseCount('cours', 0);
    }

    public function test_course_cannot_be_sent_to_a_group_the_professor_does_not_manage(): void
    {
        $module = Module::create(['NomMod' => 'Sécurité']);
        $professeur = $this->createProfessor();
        $managed = $this->createGroup($professeur, 'PNC A');
        $foreign = $this->createGroupWithoutProfessor('PNC B');

        $response = $this->post(route('Administrateur.creer-cours'), $this->coursePayload($module, $professeur, [$managed->IdGroupe, $foreign->IdGroupe]));

        $response->assertSessionHasErrors(['Groupes.1' => 'Un des groupes ne fait pas partie des groupes de ce professeur.']);
        $this->assertDatabaseCount('cours', 0);
    }

    public function test_updating_a_course_keeps_the_groups_its_professor_no_longer_manages(): void
    {
        $module = Module::create(['NomMod' => 'Sécurité']);
        $professeur = $this->createProfessor();
        $former = $this->createGroup($professeur, 'PNC A');
        $removed = $this->createGroup($professeur, 'PNC B');
        $added = $this->createGroup($professeur, 'PNC C');
        $course = $this->createCourse($module, $professeur);
        $course->groupes()->attach([$former->IdGroupe, $removed->IdGroupe]);
        $former->professeurs()->detach($professeur->MatProf);

        $response = $this->post(route('Administrateur.modifier-cours', $course), $this->coursePayload($module, $professeur, [$added->IdGroupe]));

        $response->assertRedirect(route('Administrateur.cours'));
        $this->assertEqualsCanonicalizing([$former->IdGroupe, $added->IdGroupe], $course->groupes()->pluck('groupes.IdGroupe')->all());
    }

    public function test_course_can_be_deleted_even_when_its_module_has_evaluations(): void
    {
        $module = Module::create(['NomMod' => 'Évaluation']);
        $professeur = $this->createProfessor();
        $course = $this->createCourse($module, $professeur);
        $evaluation = Evaluation::create([
            'TitreEval' => 'Évaluation du module',
            'TypeEval' => 'QCM',
            'IdMod' => $module->IdMod,
            'MatProf' => $professeur->MatProf,
        ]);

        $response = $this->delete(route('Administrateur.supprimer-cours', $course));

        $response->assertRedirect(route('Administrateur.cours'))
            ->assertSessionHas('success');
        $this->assertModelMissing($course);
        $this->assertModelExists($evaluation);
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

    /**
     * @param  array<int, int>  $groupIds
     * @return array<string, mixed>
     */
    private function coursePayload(Module $module, Professeur $professeur, array $groupIds): array
    {
        return [
            'TitreCours' => 'Issues de secours',
            'TypeCours' => 'pdf',
            'IdMod' => $module->IdMod,
            'MatProf' => $professeur->MatProf,
            'Groupes' => $groupIds,
        ];
    }

    private function createGroup(Professeur $professeur, string $name = 'PNC A'): Groupe
    {
        $group = $this->createGroupWithoutProfessor($name);
        $group->professeurs()->attach($professeur->MatProf);

        return $group;
    }

    private function createGroupWithoutProfessor(string $name): Groupe
    {
        $formation = Formation::firstOrCreate(['NomForm' => 'PNC']);

        return Groupe::create(['NomGroupe' => $name, 'IdForm' => $formation->IdForm]);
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
