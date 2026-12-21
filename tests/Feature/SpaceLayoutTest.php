<?php

namespace Tests\Feature;

use App\Models\Etudiant;
use App\Models\Module;
use App\Models\Professeur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ConnecteAdministrateur;
use Tests\TestCase;

class SpaceLayoutTest extends TestCase
{
    use ConnecteAdministrateur;
    use RefreshDatabase;

    public function test_the_admin_space_shows_its_title_and_no_global_search(): void
    {
        $this->get(route('Administrateur.tableau-de-bord'))
            ->assertOk()
            ->assertSee('<p class="space_title">Espace administrateur</p>', false)
            ->assertDontSee('Recherche globale');
    }

    public function test_the_teacher_space_shows_its_title_and_no_global_search(): void
    {
        $teacher = Professeur::create([
            'NomProf' => 'Diallo',
            'PrenomProf' => 'Awa',
            'EmailProf' => 'awa@example.test',
            'MdpProf' => 'not-used-in-this-test',
            'IdMod' => Module::create(['NomMod' => 'Accueil'])->IdMod,
        ]);

        foreach (['', '/Mes-groupes', '/Cours-et-ressources', '/Devoirs-et-evaluations', '/Visioconferences', '/Profil'] as $page) {
            $this->get($this->teacherSpace($teacher, "{$page}"))
                ->assertOk()
                ->assertSee('<p class="space_title">Espace formateur</p>', false)
                ->assertDontSee('un élève, un cours, un devoir');
        }
    }

    public function test_the_student_space_shows_its_title(): void
    {
        $student = Etudiant::create([
            'NomEtud' => 'Koné',
            'PrenomEtud' => 'Aïcha',
            'EmailEtud' => 'aicha@example.test',
            'MdpEtud' => 'not-used-in-this-test',
        ]);

        $this->get($this->studentSpace($student))
            ->assertOk()
            ->assertSee('<p class="space_title">Espace apprenant</p>', false)
            ->assertDontSee('Recherche rapide');
    }
}
