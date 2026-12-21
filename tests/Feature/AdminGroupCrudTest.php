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
use Tests\Concerns\ConnecteAdministrateur;
use Tests\TestCase;

class AdminGroupCrudTest extends TestCase
{
    use ConnecteAdministrateur;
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

    public function test_group_is_not_created_with_a_student_from_another_formation(): void
    {
        [$formation, $safety, $service] = $this->createFormation();
        $outsider = $this->createStudent('other-formation@example.test', Formation::create(['NomForm' => 'Fret']));

        $response = $this->post(route('Administrateur.creer-groupe'), $this->payload($formation, [
            'Etudiants' => [$outsider->MatEtud],
            'Professeurs' => [
                $safety->IdMod => $this->createTeacher('awa@example.test', $safety)->MatProf,
                $service->IdMod => $this->createTeacher('ali@example.test', $service)->MatProf,
            ],
        ]));

        $response->assertSessionHasErrors(['Etudiants.0' => 'Un étudiant sélectionné n’est pas inscrit à cette formation.']);
        $this->assertDatabaseCount('groupes', 0);
        $this->assertDatabaseCount('etudiant_groupe', 0);
    }

    public function test_creation_page_offers_every_student_of_a_formation_without_a_current_group(): void
    {
        [$formation] = $this->createFormation();
        $december = $this->createStudent('december@example.test', $formation, '2026-12');
        $older = $this->createStudent('older@example.test', $formation, '2026-03');
        $former = $this->createStudent('former@example.test', $formation);
        $member = $this->createStudent('member@example.test', $formation);
        $group = Groupe::create(['NomGroupe' => 'PNC A', 'IdForm' => $formation->IdForm, 'SessionInscription' => '2026-09']);
        $group->etudiants()->attach($former->MatEtud, ['DateDebut' => '2026-01-05', 'DateFin' => '2026-02-01']);
        $group->etudiants()->attach($member->MatEtud, ['DateDebut' => '2026-01-05']);

        $students = $this->get(route('Administrateur.formulaire-creation-groupe'))->assertOk()->viewData('etudiants');

        $this->assertEqualsCanonicalizing(
            [$december->MatEtud, $older->MatEtud, $former->MatEtud],
            $students->pluck('MatEtud')->all()
        );
        $this->assertSame('2026-12', $students->firstWhere('MatEtud', $december->MatEtud)->SessionInscription);
    }

    public function test_a_student_keeps_the_registration_date_in_groups_of_later_sessions(): void
    {
        [$formation, $safety, $service] = $this->createFormation();
        $student = $this->createStudent('one@example.test', $formation, '2026-12');
        $teachers = [
            $safety->IdMod => $this->createTeacher('awa@example.test', $safety)->MatProf,
            $service->IdMod => $this->createTeacher('ali@example.test', $service)->MatProf,
        ];

        foreach ([['03', '2027'], ['01', '2029']] as [$month, $year]) {
            $this->post(route('Administrateur.creer-groupe'), $this->payload($formation, [
                'NomGroupe' => "PNC {$year}",
                'SessionMois' => $month,
                'SessionAnnee' => $year,
                'Etudiants' => [$student->MatEtud],
                'Professeurs' => $teachers,
            ]))->assertSessionHasNoErrors();
        }

        $this->assertSame('2026-12', $student->fresh()->SessionInscription);
        $this->assertDatabaseCount('etudiant_groupe', 2);
        $this->get(route('Administrateur.liste-etudiants'))
            ->assertSee('PNC 2027 · mars 2027')
            ->assertSee('PNC 2029 · janvier 2029');
    }

    public function test_group_name_is_asked_right_after_the_start_and_end_sessions(): void
    {
        $this->get(route('Administrateur.formulaire-creation-groupe'))
            ->assertSeeInOrder([
                'id="group_formation"', 'id="group_session_year"', 'id="group_session_end_month"', 'id="group_session_end_year"',
                'id="group_name"', 'id="studentList"', 'id="group_description"',
            ], false);
    }

    public function test_end_session_is_required_and_must_not_precede_the_start(): void
    {
        [$formation, $safety, $service] = $this->createFormation();
        $student = $this->createStudent('one@example.test', $formation);
        $teachers = [
            $safety->IdMod => $this->createTeacher('awa@example.test', $safety)->MatProf,
            $service->IdMod => $this->createTeacher('ali@example.test', $service)->MatProf,
        ];
        $create = fn (array $attributes) => $this->post(route('Administrateur.creer-groupe'), $this->payload($formation, [
            'Etudiants' => [$student->MatEtud],
            'Professeurs' => $teachers,
            ...$attributes,
        ]));

        $create(['SessionFinMois' => '', 'SessionFinAnnee' => ''])->assertSessionHasErrors(['SessionFin' => 'La session de fin est invalide : choisissez un mois et une année.']);
        $create(['SessionMois' => '03', 'SessionAnnee' => '2027', 'SessionFinMois' => '02', 'SessionFinAnnee' => '2027'])
            ->assertSessionHasErrors(['SessionFin' => 'La session de fin doit être postérieure ou égale à la session de début.']);
        $this->assertDatabaseCount('groupes', 0);

        $create(['SessionMois' => '12', 'SessionAnnee' => '2026', 'SessionFinMois' => '02', 'SessionFinAnnee' => '2027'])->assertSessionHasNoErrors();
        $this->assertSame('2027-02', Groupe::sole()->SessionFin);
    }

    public function test_end_session_can_equal_the_start_session(): void
    {
        [$formation, $safety, $service] = $this->createFormation();
        $student = $this->createStudent('one@example.test', $formation);

        $this->post(route('Administrateur.creer-groupe'), $this->payload($formation, [
            'SessionFinMois' => '01',
            'SessionFinAnnee' => '2026',
            'Etudiants' => [$student->MatEtud],
            'Professeurs' => [
                $safety->IdMod => $this->createTeacher('awa@example.test', $safety)->MatProf,
                $service->IdMod => $this->createTeacher('ali@example.test', $service)->MatProf,
            ],
        ]))->assertSessionHasNoErrors();
    }

    public function test_end_session_can_be_changed_or_cleared_when_editing_a_group(): void
    {
        [$formation] = $this->createFormation();
        $group = Groupe::create(['NomGroupe' => 'Ancien', 'IdForm' => $formation->IdForm, 'SessionInscription' => '2026-12']);
        $update = fn (array $attributes) => $this->put(route('Administrateur.modifier-groupe', $group), [
            'NomGroupe' => 'Ancien',
            'IdForm' => $formation->IdForm,
            ...$attributes,
        ]);

        $update([])->assertSessionHasNoErrors();
        $this->assertNull($group->fresh()->SessionFin);

        $update(['SessionFinMois' => '02', 'SessionFinAnnee' => '2027'])->assertSessionHasNoErrors();
        $this->assertSame('2027-02', $group->fresh()->SessionFin);

        $update(['SessionFinMois' => '11', 'SessionFinAnnee' => '2026'])
            ->assertSessionHasErrors(['SessionFin' => 'La session de fin doit être postérieure ou égale à la session de début.']);
        $this->assertSame('2027-02', $group->fresh()->SessionFin);

        $update(['SessionFinMois' => '', 'SessionFinAnnee' => ''])->assertSessionHasNoErrors();
        $this->assertNull($group->fresh()->SessionFin);
    }

    public function test_period_label_shows_the_end_session_only_when_it_exists(): void
    {
        $group = new Groupe(['SessionInscription' => '2026-12', 'SessionFin' => '2027-02']);

        $this->assertSame('Décembre 2026 – février 2027', $group->periodeLibelle());
        $this->assertSame('Décembre 2026', (new Groupe(['SessionInscription' => '2026-12']))->periodeLibelle());
        $this->assertSame('Décembre 2026', (new Groupe(['SessionInscription' => '2026-12', 'SessionFin' => '2026-12']))->periodeLibelle());
        $this->assertNull((new Groupe)->periodeLibelle());
    }

    public function test_group_list_shows_the_period_and_prefills_the_end_session(): void
    {
        [$formation] = $this->createFormation();
        Groupe::create(['NomGroupe' => 'Promo', 'IdForm' => $formation->IdForm, 'SessionInscription' => '2026-12', 'SessionFin' => '2027-02']);

        $this->get(route('Administrateur.groupes'))
            ->assertSee('Décembre 2026 – février 2027')
            ->assertSee('data-session-end="2027-02"', false);
    }

    public function test_session_years_go_from_the_current_year_to_2030(): void
    {
        $this->travelTo('2026-06-15');

        foreach (['formulaire-creation-groupe', 'groupes', 'liste-etudiants'] as $page) {
            $content = $this->get(route("Administrateur.{$page}"))
                ->assertSee('<option value="2026"', false)
                ->assertSee('<option value="2030"', false)
                ->assertDontSee('<option value="2024"', false)
                ->getContent();

            // 2031 n'est proposé que pour la session de fin d'un groupe.
            $this->assertSame($page === 'liste-etudiants' ? 0 : 1, substr_count($content, '<option value="2031"'), $page);
        }

        $this->travelTo('2032-06-15');
        $this->assertSame([2032, 2033, 2034, 2035, 2036], Groupe::anneesDeSession());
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

        $space = $this->teacherSpace($teacher, '/Cours-et-ressources');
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
            'SessionFinMois' => '12',
            'SessionFinAnnee' => '2031',
            ...$attributes,
        ];
    }
}
