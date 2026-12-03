<?php

namespace Tests\Feature;

use App\Models\Cours;
use App\Models\Etudiant;
use App\Models\Evaluation;
use App\Models\Formation;
use App\Models\Module;
use App\Models\Professeur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_counts_and_recent_students_come_from_the_database(): void
    {
        Etudiant::create([
            'NomEtud' => 'Ancien',
            'PrenomEtud' => 'Apprenant',
            'EmailEtud' => 'ancien@example.test',
            'MdpEtud' => 'password',
            'created_at' => now()->subDays(2),
        ]);
        Etudiant::create([
            'NomEtud' => 'Récent',
            'PrenomEtud' => 'Apprenant',
            'EmailEtud' => 'recent@example.test',
            'MdpEtud' => 'password',
            'created_at' => now(),
        ]);
        $professeur = Professeur::create([
            'NomProf' => 'Diallo',
            'PrenomProf' => 'Awa',
            'EmailProf' => 'awa@example.test',
            'MdpProf' => 'password',
        ]);
        $module = Module::create(['NomMod' => 'Sécurité']);
        $course = Cours::create([
            'TitreCours' => 'Cours sécurité',
            'DescCours' => 'Description',
            'TypeCours' => 'pdf',
            'IdMod' => $module->IdMod,
            'MatProf' => $professeur->MatProf,
        ]);
        Formation::create([
            'NomForm' => 'PNC',
            'DescForm' => 'Formation PNC',
        ]);
        Evaluation::factory()->create([
            'TitreEval' => 'Évaluation sécurité',
            'IdCours' => $course->IdCours,
            'MatProf' => $professeur->MatProf,
        ]);

        $response = $this->get(route('Administrateur.tableau-de-bord'));

        $response->assertOk()
            ->assertViewHas('total_etudiants', 2)
            ->assertViewHas('total_professeurs', 1)
            ->assertViewHas('total_cours', 1)
            ->assertViewHas('total_formations', 1)
            ->assertViewHas('total_evaluations', 1)
            ->assertSee('recent@example.test')
            ->assertSee('ancien@example.test');

        $this->assertSame(
            ['recent@example.test', 'ancien@example.test'],
            $response->viewData('etudiants')->pluck('EmailEtud')->all()
        );
    }

    public function test_admin_evaluation_list_displays_course_and_professor_identifiers(): void
    {
        $professeur = Professeur::create([
            'NomProf' => 'Diallo',
            'PrenomProf' => 'Awa',
            'EmailProf' => 'awa@example.test',
            'MdpProf' => 'password',
        ]);
        $module = Module::create(['NomMod' => 'Sécurité']);
        $course = Cours::create([
            'TitreCours' => 'Cours de sécurité',
            'TypeCours' => 'pdf',
            'IdMod' => $module->IdMod,
            'MatProf' => $professeur->MatProf,
        ]);
        Evaluation::create([
            'TitreEval' => 'Évaluation de sécurité',
            'TypeEval' => 'Examen',
            'NoteMaxEval' => 20,
            'IdCours' => $course->IdCours,
            'MatProf' => $professeur->MatProf,
        ]);

        $response = $this->get(route('Administrateur.liste-evaluations'));

        $response->assertOk()
            ->assertSee('Évaluation de sécurité')
            ->assertSee((string) $course->IdCours)
            ->assertSee((string) $professeur->MatProf);
    }
}
