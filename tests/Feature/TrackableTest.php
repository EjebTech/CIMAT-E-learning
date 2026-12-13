<?php

namespace Tests\Feature;

use App\Models\Cours;
use App\Models\Etudiant;
use App\Models\Module;
use App\Models\Professeur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrackableTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_id_is_set_when_a_student_and_a_course_are_created(): void
    {
        $student = $this->createStudent();
        $course = $this->createCourse();

        $this->assertDatabaseHas('etudiants', ['MatEtud' => $student->MatEtud, 'user_id' => 1]);
        $this->assertDatabaseHas('cours', ['IdCours' => $course->IdCours, 'user_id' => 1]);
    }

    public function test_user_id_remains_set_when_a_student_and_a_course_are_updated(): void
    {
        $student = $this->createStudent();
        $course = $this->createCourse();

        $student->update(['NomEtud' => 'Ndiaye']);
        $course->update(['TitreCours' => 'Nouveau titre']);

        $this->assertDatabaseHas('etudiants', [
            'MatEtud' => $student->MatEtud,
            'NomEtud' => 'Ndiaye',
            'user_id' => 1,
        ]);
        $this->assertDatabaseHas('cours', [
            'IdCours' => $course->IdCours,
            'TitreCours' => 'Nouveau titre',
            'user_id' => 1,
        ]);
    }

    private function createStudent(): Etudiant
    {
        return Etudiant::create([
            'NomEtud' => 'Diallo',
            'PrenomEtud' => 'Awa',
            'EmailEtud' => 'awa@example.test',
            'MdpEtud' => 'not-used-in-this-test',
        ]);
    }

    private function createCourse(): Cours
    {
        $module = Module::create(['NomMod' => 'Sécurité cabine']);
        $professeur = Professeur::create([
            'NomProf' => 'Sow',
            'PrenomProf' => 'Moussa',
            'EmailProf' => 'moussa@example.test',
            'MdpProf' => 'not-used-in-this-test',
        ]);

        return Cours::create([
            'TitreCours' => 'Cours de sécurité',
            'TypeCours' => 'pdf',
            'IdMod' => $module->IdMod,
            'MatProf' => $professeur->MatProf,
        ]);
    }
}
