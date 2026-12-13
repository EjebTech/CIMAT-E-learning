<?php

namespace Tests\Feature;

use App\Models\Cours;
use App\Models\Etudiant;
use App\Models\Evaluation;
use App\Models\Formation;
use App\Models\Groupe;
use App\Models\Module;
use App\Models\Professeur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminGroupCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_display_the_group_creation_page(): void
    {
        [$formation, $safety] = $this->createFormation();
        $this->createStudent('aicha@example.test', $formation);
        $this->createTeacher('awa@example.test', $safety);

        $response = $this->get(route('Administrateur.formulaire-creation-groupe'));

        $response->assertOk()
            ->assertSee('Professeur de chaque module')
            ->assertSee('Formation PNC')
            ->assertSee('Janvier')
            ->assertDontSee('aicha@example.test')
            ->assertDontSee('awa@example.test');
    }

    public function test_admin_can_create_a_group_with_its_students_and_teachers(): void
    {
        $this->travelTo('2026-02-10');
        [$formation, $safety, $service] = $this->createFormation();
        $first = $this->createStudent('one@example.test', $formation);
        $second = $this->createStudent('two@example.test', $formation);
        $safetyTeacher = $this->createTeacher('awa@example.test', $safety);
        $serviceTeacher = $this->createTeacher('ali@example.test', $service);

        $response = $this->post(route('Administrateur.creer-groupe'), $this->payload($formation, [
            'Etudiants' => [$first->MatEtud, $second->MatEtud],
            'Professeurs' => [$safety->IdMod => $safetyTeacher->MatProf, $service->IdMod => $serviceTeacher->MatProf],
        ]));

        $response->assertRedirect(route('Administrateur.groupes'))
            ->assertSessionHas('success', 'Le groupe PNC – Janvier 2026 a été créé : 2 étudiants et 2 professeurs affectés.');
        $group = Groupe::sole();
        $this->assertSame('2026-01', $group->SessionInscription);
        $this->assertSame($formation->IdForm, $group->IdForm);
        foreach ([$first, $second] as $student) {
            $this->assertDatabaseHas('etudiant_groupe', [
                'IdGroupe' => $group->IdGroupe,
                'MatEtud' => $student->MatEtud,
                'DateDebut' => '2026-02-10',
            ]);
        }
        foreach ([[$safetyTeacher, $safety], [$serviceTeacher, $service]] as [$teacher, $module]) {
            $this->assertDatabaseHas('groupe_professeur', [
                'IdGroupe' => $group->IdGroupe,
                'MatProf' => $teacher->MatProf,
                'IdMod' => $module->IdMod,
            ]);
        }
        $this->get(route('Administrateur.groupes'))
            ->assertOk()
            ->assertSee('Formation : Formation PNC · Janvier 2026');
    }

    public function test_group_is_not_created_with_a_student_already_in_a_group_of_the_same_session(): void
    {
        [$formation, $safety, $service] = $this->createFormation();
        $student = $this->createStudent('one@example.test', $formation);
        $current = Groupe::create(['NomGroupe' => 'Billetterie – Janvier 2026', 'IdForm' => $formation->IdForm, 'SessionInscription' => '2026-01']);
        $current->etudiants()->attach($student->MatEtud, ['DateDebut' => '2026-01-05']);

        $page = $this->get(route('Administrateur.formulaire-creation-groupe'));
        $response = $this->post(route('Administrateur.creer-groupe'), $this->payload($formation, [
            'Etudiants' => [$student->MatEtud],
            'Professeurs' => [
                $safety->IdMod => $this->createTeacher('awa@example.test', $safety)->MatProf,
                $service->IdMod => $this->createTeacher('ali@example.test', $service)->MatProf,
            ],
        ]));

        $this->assertSame([], $page->viewData('etudiants')->all());
        $response->assertSessionHasErrors([
            'Etudiants.0' => 'Aïcha Koné est déjà dans le groupe « Billetterie – Janvier 2026 » sur la même période.',
        ]);
        $this->assertDatabaseCount('groupes', 1);
        $this->assertDatabaseCount('etudiant_groupe', 1);
    }

    public function test_group_can_be_created_with_a_student_of_a_group_from_another_session(): void
    {
        [$formation, $safety, $service] = $this->createFormation();
        $student = $this->createStudent('one@example.test', $formation);
        $september = Groupe::create(['NomGroupe' => 'PNC – Septembre 2026', 'IdForm' => $formation->IdForm, 'SessionInscription' => '2026-09']);
        $september->etudiants()->attach($student->MatEtud, ['DateDebut' => '2026-01-05']);

        $response = $this->post(route('Administrateur.creer-groupe'), $this->payload($formation, [
            'Etudiants' => [$student->MatEtud],
            'Professeurs' => [
                $safety->IdMod => $this->createTeacher('awa@example.test', $safety)->MatProf,
                $service->IdMod => $this->createTeacher('ali@example.test', $service)->MatProf,
            ],
        ]));

        $response->assertSessionHas('success');
        $this->assertDatabaseCount('etudiant_groupe', 2);
    }

    public function test_group_is_not_created_when_a_module_has_no_teacher(): void
    {
        [$formation, $safety, $service] = $this->createFormation();
        $student = $this->createStudent('one@example.test', $formation);
        $teacher = $this->createTeacher('awa@example.test', $safety);

        $response = $this->post(route('Administrateur.creer-groupe'), $this->payload($formation, [
            'Etudiants' => [$student->MatEtud],
            'Professeurs' => [$safety->IdMod => $teacher->MatProf, $service->IdMod => ''],
        ]));

        $response->assertSessionHasErrors([
            "Professeurs.{$service->IdMod}" => 'Veuillez choisir un professeur pour le module « Service à bord ».',
        ]);
        $this->assertDatabaseCount('groupes', 0);
    }

    public function test_group_is_not_created_with_a_teacher_of_another_specialty(): void
    {
        [$formation, $safety, $service] = $this->createFormation();

        $response = $this->post(route('Administrateur.creer-groupe'), $this->payload($formation, [
            'Etudiants' => [$this->createStudent('one@example.test', $formation)->MatEtud],
            'Professeurs' => [
                $safety->IdMod => $this->createTeacher('awa@example.test', $safety)->MatProf,
                $service->IdMod => $this->createTeacher('ali@example.test', $safety)->MatProf,
            ],
        ]));

        $response->assertSessionHasErrors([
            "Professeurs.{$service->IdMod}" => 'Le professeur choisi pour le module « Service à bord » n’a pas ce module pour spécialité.',
        ]);
        $this->assertDatabaseCount('groupes', 0);
    }

    public function test_group_is_not_created_with_a_module_outside_the_formation(): void
    {
        [$formation, $safety, $service] = $this->createFormation();
        $foreignModule = Module::create(['NomMod' => 'Fret']);
        $student = $this->createStudent('one@example.test', $formation);

        $response = $this->post(route('Administrateur.creer-groupe'), $this->payload($formation, [
            'Etudiants' => [$student->MatEtud],
            'Professeurs' => [
                $safety->IdMod => $this->createTeacher('awa@example.test', $safety)->MatProf,
                $service->IdMod => $this->createTeacher('ali@example.test', $service)->MatProf,
                $foreignModule->IdMod => $this->createTeacher('eve@example.test', $foreignModule)->MatProf,
            ],
        ]));

        $response->assertSessionHasErrors(['Professeurs' => 'Un des modules envoyés ne fait pas partie de la formation.']);
        $this->assertDatabaseCount('groupes', 0);
    }

    public function test_group_is_not_created_with_a_student_from_another_formation_or_session(): void
    {
        [$formation, $safety, $service] = $this->createFormation();
        $otherFormation = Formation::create(['NomForm' => 'Fret']);
        $outsiders = [
            $this->createStudent('other-formation@example.test', $otherFormation),
            $this->createStudent('other-session@example.test', $formation, '2026-02'),
        ];
        $teachers = [
            $safety->IdMod => $this->createTeacher('awa@example.test', $safety)->MatProf,
            $service->IdMod => $this->createTeacher('ali@example.test', $service)->MatProf,
        ];

        foreach ($outsiders as $outsider) {
            $response = $this->post(route('Administrateur.creer-groupe'), $this->payload($formation, [
                'Etudiants' => [$outsider->MatEtud],
                'Professeurs' => $teachers,
            ]));

            $response->assertSessionHasErrors([
                'Etudiants.0' => 'Un étudiant sélectionné n’est pas inscrit à cette formation pour cette session.',
            ]);
        }
        $this->assertDatabaseCount('groupes', 0);
        $this->assertDatabaseCount('etudiant_groupe', 0);
    }

    public function test_group_is_not_created_when_a_teacher_is_chosen_for_two_modules(): void
    {
        [$formation, $safety, $service] = $this->createFormation();
        $student = $this->createStudent('one@example.test', $formation);
        $teacher = $this->createTeacher('awa@example.test', $safety);

        $response = $this->post(route('Administrateur.creer-groupe'), $this->payload($formation, [
            'Etudiants' => [$student->MatEtud],
            'Professeurs' => [$safety->IdMod => $teacher->MatProf, $service->IdMod => $teacher->MatProf],
        ]));

        $response->assertSessionHasErrors([
            "Professeurs.{$safety->IdMod}" => 'Un même professeur ne peut pas être choisi pour deux modules.',
        ]);
        $this->assertDatabaseCount('groupes', 0);
    }

    public function test_group_requires_an_existing_formation_and_at_least_one_student(): void
    {
        $response = $this->post(route('Administrateur.creer-groupe'), [
            'NomGroupe' => 'Groupe invalide',
            'IdForm' => 999,
            'SessionMois' => '01',
            'SessionAnnee' => '2026',
        ]);

        $response->assertSessionHasErrors([
            'IdForm' => 'La formation sélectionnée n’existe pas.',
            'Etudiants' => 'Veuillez sélectionner au moins un étudiant.',
        ]);
        $this->assertDatabaseCount('groupes', 0);
    }

    public function test_admin_can_update_and_delete_an_empty_group(): void
    {
        [$formation] = $this->createFormation();
        $group = Groupe::create(['NomGroupe' => 'Promotion 2026', 'IdForm' => $formation->IdForm]);

        $updateResponse = $this->put(route('Administrateur.modifier-groupe', $group), [
            'NomGroupe' => 'Promotion 2026 modifiée',
            'DescGroupe' => null,
            'IdForm' => $formation->IdForm,
        ]);

        $updateResponse->assertRedirect(route('Administrateur.groupes'));
        $this->assertSame('Promotion 2026 modifiée', $group->refresh()->NomGroupe);

        $deleteResponse = $this->delete(route('Administrateur.supprimer-groupe', $group));

        $deleteResponse->assertRedirect(route('Administrateur.groupes'));
        $this->assertModelMissing($group);
    }

    public function test_deleting_a_group_removes_its_links_and_keeps_students_teachers_and_courses(): void
    {
        [$group, $student, $teacher, $course] = $this->createPopulatedGroup();

        $this->get(route('Administrateur.groupes'))
            ->assertSee('Professeurs affect', false)
            ->assertSee('seul leur lien avec ce groupe dispara', false);
        $response = $this->delete(route('Administrateur.supprimer-groupe', $group));

        $response->assertRedirect(route('Administrateur.groupes'))->assertSessionHas('success');
        $this->assertModelMissing($group);
        $this->assertDatabaseCount('groupe_professeur', 0);
        $this->assertDatabaseCount('cours_groupe', 0);
        $this->assertDatabaseCount('etudiant_groupe', 0);
        $this->assertModelExists($student);
        $this->assertModelExists($teacher);
        $this->assertModelExists($course);
    }

    public function test_group_with_an_evaluation_cannot_be_deleted(): void
    {
        [$group, , $teacher] = $this->createPopulatedGroup();
        Evaluation::create([
            'TitreEval' => 'Devoir noté',
            'TypeEval' => 'devoir',
            'IdMod' => $teacher->IdMod,
            'MatProf' => $teacher->MatProf,
            'IdGroupe' => $group->IdGroupe,
        ]);

        $page = $this->get(route('Administrateur.groupes'));
        $response = $this->delete(route('Administrateur.supprimer-groupe', $group));

        $page->assertSee('Suppression impossible')->assertDontSee('seul leur lien avec ce groupe', false);
        $response->assertSessionHas('error', 'Ce groupe a des évaluations, il ne peut pas être supprimé car des notes y sont attachées.');
        $this->assertModelExists($group);
        $this->assertDatabaseCount('groupe_professeur', 1);
        $this->assertDatabaseCount('cours_groupe', 1);
        $this->assertDatabaseCount('etudiant_groupe', 1);
    }

    public function test_course_left_without_a_group_is_shown_and_can_be_linked_again(): void
    {
        [$group, , $teacher, $course] = $this->createPopulatedGroup();
        $other = Groupe::create(['NomGroupe' => 'PNC B', 'IdForm' => $group->IdForm]);
        $other->professeurs()->attach($teacher->MatProf, ['IdMod' => $teacher->IdMod]);

        $this->delete(route('Administrateur.supprimer-groupe', $group));

        $space = "/Teacher/{$teacher->MatProf}/Cours-et-ressources";
        $this->get($space)->assertSee('Cours conservé')->assertSee('Aucun groupe')->assertSee('Modifier Cours conservé');
        $this->get(route('Administrateur.cours'))->assertSee('Cours conservé')->assertSee('Aucun groupe');

        $this->put("{$space}/{$course->IdCours}", [
            'TitreCours' => 'Cours conservé',
            'TypeCours' => 'pdf',
            'Groupes' => [$other->IdGroupe],
        ])->assertSessionHas('success');

        $this->assertSame([$other->IdGroupe], $course->groupes()->pluck('groupes.IdGroupe')->all());
    }

    /**
     * @return array{Groupe, Etudiant, Professeur, Cours}
     */
    private function createPopulatedGroup(): array
    {
        [$formation, $safety] = $this->createFormation();
        $group = Groupe::create(['NomGroupe' => 'PNC A', 'IdForm' => $formation->IdForm]);
        $student = $this->createStudent('one@example.test', $formation);
        $teacher = $this->createTeacher('awa@example.test', $safety);
        $course = Cours::create([
            'TitreCours' => 'Cours conservé',
            'TypeCours' => 'pdf',
            'IdMod' => $safety->IdMod,
            'MatProf' => $teacher->MatProf,
        ]);
        $group->etudiants()->attach($student->MatEtud, ['DateDebut' => '2026-01-05']);
        $group->professeurs()->attach($teacher->MatProf, ['IdMod' => $safety->IdMod]);
        $group->cours()->attach($course->IdCours);

        return [$group, $student, $teacher, $course];
    }

    /**
     * @return array{Formation, Module, Module}
     */
    private function createFormation(): array
    {
        $formation = Formation::create(['NomForm' => 'Formation PNC']);
        $safety = Module::create(['NomMod' => 'Sécurité cabine']);
        $service = Module::create(['NomMod' => 'Service à bord']);
        $formation->modules()->attach([$safety->IdMod, $service->IdMod]);

        return [$formation, $safety, $service];
    }

    private function createStudent(string $email, Formation $formation, string $session = '2026-01'): Etudiant
    {
        return Etudiant::create([
            'NomEtud' => 'Koné',
            'PrenomEtud' => 'Aïcha',
            'EmailEtud' => $email,
            'MdpEtud' => 'not-used-in-this-test',
            'IdForm' => $formation->IdForm,
            'SessionInscription' => $session,
        ]);
    }

    private function createTeacher(string $email, Module $module): Professeur
    {
        return Professeur::create([
            'NomProf' => 'Diallo',
            'PrenomProf' => 'Awa',
            'EmailProf' => $email,
            'MdpProf' => 'not-used-in-this-test',
            'IdMod' => $module->IdMod,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function payload(Formation $formation, array $attributes): array
    {
        return [
            'NomGroupe' => 'PNC – Janvier 2026',
            'IdForm' => $formation->IdForm,
            'SessionMois' => '01',
            'SessionAnnee' => '2026',
            ...$attributes,
        ];
    }
}
