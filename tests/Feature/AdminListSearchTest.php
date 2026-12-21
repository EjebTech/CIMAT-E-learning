<?php

namespace Tests\Feature;

use App\Models\Administrateur;
use App\Models\Cours;
use App\Models\Etudiant;
use App\Models\Evaluation;
use App\Models\Formation;
use App\Models\Groupe;
use App\Models\Module;
use App\Models\Professeur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\Concerns\ConnecteAdministrateur;
use Tests\TestCase;

class AdminListSearchTest extends TestCase
{
    use ConnecteAdministrateur;
    use RefreshDatabase;

    public function test_a_student_on_the_second_page_is_found_by_the_search(): void
    {
        $wanted = $this->createStudent('N’Guessan', 'Éléonore', 'eleonore@example.test');
        $this->createStudents(11);

        $this->assertNotContains($wanted->MatEtud, $this->listed('liste-etudiants', 'etudiants'));

        foreach (['Éléonore', 'eleonore', 'ELEONORE', "n'guessan", 'eleonore n’guessan', 'eleonore@'] as $term) {
            $this->assertSame([$wanted->MatEtud], $this->listed('liste-etudiants', 'etudiants', ['q' => $term]), $term);
        }
    }

    public function test_students_are_found_by_formation_and_current_group_only(): void
    {
        $group = $this->createGroup('Promo Alpha', 'Billetterie', '2026-12');
        $member = $this->createStudent('Koné', 'Awa', 'awa@example.test', $group->IdForm);
        $former = $this->createStudent('Bamba', 'Ali', 'ali@example.test');
        $group->etudiants()->attach($member->MatEtud, ['DateDebut' => '2026-12-01']);
        $group->etudiants()->attach($former->MatEtud, ['DateDebut' => '2026-09-01', 'DateFin' => '2026-10-01']);

        $this->assertSame([$member->MatEtud], $this->listed('liste-etudiants', 'etudiants', ['q' => 'billetterie']));
        $this->assertSame([$member->MatEtud], $this->listed('liste-etudiants', 'etudiants', ['q' => 'alpha']));
    }

    public function test_pagination_links_keep_the_search(): void
    {
        $this->createStudents(12);

        $this->get(route('Administrateur.liste-etudiants', ['q' => 'Dupont']))->assertSee('q=Dupont&amp;page=2', false);
        $this->assertCount(2, $this->listed('liste-etudiants', 'etudiants', ['q' => 'Dupont', 'page' => 2]));
    }

    public function test_a_search_without_result_shows_a_message_and_wildcards_are_literal(): void
    {
        $this->createStudents(2);

        foreach (['zzz', '%', '_'] as $term) {
            $this->get(route('Administrateur.liste-etudiants', ['q' => $term]))
                ->assertSee("Aucun résultat pour « {$term} »")
                ->assertSee('Réinitialiser');
        }

        $this->get(route('Administrateur.liste-etudiants'))->assertDontSee('Réinitialiser')->assertDontSee('admin-filter.js');
    }

    public function test_after_a_change_the_list_keeps_its_search_and_page(): void
    {
        $student = $this->createStudent('Koné', 'Awa', 'awa@example.test');
        $list = route('Administrateur.liste-etudiants', ['q' => 'Kon', 'page' => 2]);
        $formation = Formation::create(['NomForm' => 'PNC']);
        $payload = ['NomEtud' => 'Koné', 'PrenomEtud' => 'Awa', 'EmailEtud' => 'awa@example.test', 'IdForm' => $formation->IdForm, 'SessionMois' => '12', 'SessionAnnee' => '2026'];

        $this->from($list)->post(route('Administrateur.modifier-etudiant', $student), $payload)->assertRedirect($list);
        $this->from($list)->delete(route('Administrateur.supprimer-etudiant', $student))
            ->assertRedirect(route('Administrateur.liste-etudiants', ['q' => 'Kon']));
    }

    public function test_teachers_are_searched_by_name_email_and_specialty_across_pages(): void
    {
        $wanted = $this->createTeacher('Traoré', 'Fatou', 'fatou@example.test', 'Billetterie');

        foreach (range(1, 7) as $number) {
            $this->createTeacher("Yao {$number}", 'Kouadio', "prof{$number}@example.test", 'Anglais');
        }

        foreach (['TRAORE', 'fatou@', 'billetterie', 'fatou traore'] as $term) {
            $this->assertSame([$wanted->MatProf], $this->listed('liste-professeurs', 'professeurs', ['q' => $term]), $term);
        }

        $this->get(route('Administrateur.liste-professeurs', ['q' => 'anglais']))->assertSee('q=anglais&amp;page=2', false);
        $this->get(route('Administrateur.liste-professeurs', ['q' => 'zzz']))->assertSee('Aucun résultat pour « zzz »');
    }

    public function test_groups_are_searched_by_name_formation_and_session_across_pages(): void
    {
        $wanted = $this->createGroup('Promo Été', 'Tarification', '2027-03');

        foreach (range(1, 7) as $number) {
            $this->createGroup("Classe {$number}", "PNC {$number}", '2026-12');
        }

        foreach (['ete', 'tarification', 'mars 2027', '2027-03'] as $term) {
            $this->assertSame([$wanted->IdGroupe], $this->listed('groupes', 'group_list', ['q' => $term]), $term);
        }

        $this->get(route('Administrateur.groupes', ['q' => 'decembre']))->assertSee('q=decembre&amp;page=2', false);
        $this->get(route('Administrateur.groupes', ['q' => 'zzz']))->assertSee('Aucun résultat pour « zzz »');
    }

    public function test_courses_combine_the_type_filter_and_the_search(): void
    {
        $teacher = $this->createTeacher('Irie', 'Jacobs', 'jacobs@example.test', 'Anglais');
        $pdf = $this->createCourse('Accueil en cabine', 'pdf', $teacher);
        $video = $this->createCourse('Accueil au sol', 'video', $teacher);
        $this->createCourse('Tableur', 'video', $teacher);

        $this->assertSame([$video->IdCours], $this->listed('cours', 'courses', ['q' => 'accueil', 'filtre' => 'video']));
        $this->assertSame([$pdf->IdCours], $this->listed('cours', 'courses', ['q' => 'jacobs', 'filtre' => 'pdf']));
        $this->assertCount(3, $this->listed('cours', 'courses', ['q' => 'anglais']));
        $this->assertCount(3, $this->listed('cours', 'courses', ['filtre' => 'inconnu']));
        $this->get(route('Administrateur.cours', ['q' => 'accueil', 'filtre' => 'video']))
            ->assertSee('q=accueil&amp;filtre=pdf', false)
            ->assertSee('<input type="hidden" name="filtre" value="video">', false);
    }

    public function test_administrators_are_searched_by_name_and_role(): void
    {
        $super = Administrateur::create(['NomAdmin' => 'Kouamé', 'PrenomAdmin' => 'Serge', 'EmailAdmin' => 'serge@example.test', 'MdpAdmin' => 'secret123', 'RoleAdmin' => 'super_admin']);
        Administrateur::create(['NomAdmin' => 'Bakayoko', 'PrenomAdmin' => 'Mariam', 'EmailAdmin' => 'mariam@example.test', 'MdpAdmin' => 'secret123', 'RoleAdmin' => 'admin']);

        $this->assertSame([$super->MatAdmin], $this->listed('liste-administrateurs', 'Administrators', ['q' => 'kouame']));
        $this->assertSame([$super->MatAdmin], $this->listed('liste-administrateurs', 'Administrators', ['q' => 'super administrateur']));
    }

    public function test_formations_are_searched_by_name(): void
    {
        $wanted = Formation::create(['NomForm' => 'Sûreté']);
        Formation::create(['NomForm' => 'Fret']);

        $this->assertSame([$wanted->IdForm], $this->listed('formations', 'formations', ['q' => 'surete']));
    }

    public function test_modules_are_searched_by_name(): void
    {
        $wanted = Module::create(['NomMod' => 'Sécurité']);
        Module::create(['NomMod' => 'Anglais']);

        $this->assertSame([$wanted->IdMod], $this->listed('modules', 'modules', ['q' => 'SECURITE']));
    }

    public function test_evaluations_are_searched_by_title_module_group_and_teacher(): void
    {
        $teacher = $this->createTeacher('Irie', 'Jacobs', 'jacobs@example.test', 'Anglais');
        $group = $this->createGroup('Promo Alpha', 'PNC', '2026-12');
        $wanted = Evaluation::create(['TitreEval' => 'Devoir d’écoute', 'TypeEval' => 'devoir', 'IdMod' => $teacher->IdMod, 'MatProf' => $teacher->MatProf, 'IdGroupe' => $group->IdGroupe]);
        Evaluation::create(['TitreEval' => 'Autre', 'TypeEval' => 'devoir', 'MatProf' => 999]);

        foreach (["d'ecoute", 'anglais', 'alpha', 'jacobs irie'] as $term) {
            $this->assertSame([$wanted->CodeEval], $this->listed('liste-evaluations', 'evaluations', ['q' => $term]), $term);
        }
    }

    /**
     * Identifiants des éléments affichés par une liste.
     *
     * @param  array<string, mixed>  $query
     * @return array<int, int>
     */
    private function listed(string $route, string $variable, array $query = []): array
    {
        $items = $this->get(route("Administrateur.{$route}", $query))->assertOk()->viewData($variable);

        return Collection::make($items->items())->map(fn ($item) => $item->getKey())->all();
    }

    public function test_student_list_shows_the_formation_alone_and_the_session_of_each_current_group(): void
    {
        $formation = Formation::create(['NomForm' => 'Billetterie']);
        $member = $this->createStudent('Koné', 'Awa', 'awa@example.test', $formation->IdForm);
        foreach ([['Billetterie A', '2027-03'], ['Sans date', null]] as [$name, $session]) {
            Groupe::create(['NomGroupe' => $name, 'IdForm' => $formation->IdForm, 'SessionInscription' => $session])
                ->etudiants()->attach($member->MatEtud, ['DateDebut' => '2026-12-01']);
        }
        $member->update(['SessionInscription' => '2026-12']);

        $this->get(route('Administrateur.liste-etudiants'))
            ->assertOk()
            ->assertSeeInOrder(['<th>Formation</th>', '<th>Groupe / Session</th>'], false)
            ->assertDontSee('Formation / Session')
            ->assertSee('<td>Billetterie</td>', false)
            ->assertSee('<div>Billetterie A · mars 2027</div>', false)
            ->assertSee('<div>Sans date</div>', false)
            ->assertDontSee('décembre 2026')
            ->assertDontSee('Décembre 2026')
            ->assertDontSee('Aucun groupe');
    }

    public function test_student_without_a_current_group_is_shown_as_such(): void
    {
        $this->createStudent('Koné', 'Awa', 'awa@example.test');

        $this->get(route('Administrateur.liste-etudiants'))->assertSee('Aucun groupe');
    }

    public function test_students_are_found_by_the_session_of_their_current_group(): void
    {
        $formation = Formation::create(['NomForm' => 'PNC']);
        $march = Groupe::create(['NomGroupe' => 'Alpha', 'IdForm' => $formation->IdForm, 'SessionInscription' => '2027-03']);
        $member = $this->createStudent('Koné', 'Awa', 'awa@example.test', $formation->IdForm);
        $former = $this->createStudent('Bamba', 'Ali', 'ali@example.test', $formation->IdForm);
        $march->etudiants()->attach($member->MatEtud, ['DateDebut' => '2026-12-01']);
        $march->etudiants()->attach($former->MatEtud, ['DateDebut' => '2026-09-01', 'DateFin' => '2026-10-01']);

        foreach (['mars 2027', 'MARS', '2027-03'] as $term) {
            $this->assertSame([$member->MatEtud], $this->listed('liste-etudiants', 'etudiants', ['q' => $term]), $term);
        }
        $this->assertSame([], $this->listed('liste-etudiants', 'etudiants', ['q' => 'avril 2027']));
    }

    private function createStudents(int $count): void
    {
        foreach (range(1, $count) as $number) {
            $this->createStudent('Dupont', "Jean {$number}", "jean{$number}@example.test");
        }
    }

    private function createStudent(string $lastName, string $firstName, string $email, ?int $formationId = null): Etudiant
    {
        return Etudiant::create([
            'NomEtud' => $lastName,
            'PrenomEtud' => $firstName,
            'EmailEtud' => $email,
            'MdpEtud' => 'not-used-in-this-test',
            'IdForm' => $formationId,
        ]);
    }

    private function createTeacher(string $lastName, string $firstName, string $email, string $moduleName): Professeur
    {
        return Professeur::create([
            'NomProf' => $lastName,
            'PrenomProf' => $firstName,
            'EmailProf' => $email,
            'MdpProf' => 'not-used-in-this-test',
            'IdMod' => Module::firstOrCreate(['NomMod' => $moduleName])->IdMod,
        ]);
    }

    private function createGroup(string $name, string $formationName, string $session): Groupe
    {
        $formation = Formation::create(['NomForm' => $formationName]);

        return Groupe::create(['NomGroupe' => $name, 'IdForm' => $formation->IdForm, 'SessionInscription' => $session]);
    }

    private function createCourse(string $title, string $type, Professeur $teacher): Cours
    {
        return Cours::create(['TitreCours' => $title, 'TypeCours' => $type, 'IdMod' => $teacher->IdMod, 'MatProf' => $teacher->MatProf]);
    }
}
