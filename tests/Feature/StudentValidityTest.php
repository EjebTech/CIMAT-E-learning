<?php

namespace Tests\Feature;

use App\Models\Etudiant;
use App\Models\Formation;
use App\Models\Groupe;
use App\Models\Module;
use App\Models\Professeur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ConnecteAdministrateur;
use Tests\TestCase;

class StudentValidityTest extends TestCase
{
    use ConnecteAdministrateur;
    use RefreshDatabase;

    private Formation $formation;

    private Module $module;

    protected function setUp(): void
    {
        parent::setUp();

        $this->module = Module::create(['NomMod' => 'Sécurité']);
        $this->formation = Formation::create(['NomForm' => 'PNC']);
        $this->formation->modules()->attach($this->module->IdMod);
    }

    /**
     * @return array<string, array{?string, string, bool}>
     */
    public static function validityCases(): array
    {
        return [
            'dernier jour à 23:59' => ['2026-12', '2027-12-31 23:59:59', true],
            'lendemain de la limite' => ['2026-12', '2028-01-01 00:00:00', false],
            'même mois' => ['2026-12', '2026-12-20 10:00:00', true],
            'janvier : fin en janvier suivant' => ['2026-01', '2027-01-31 12:00:00', true],
            'janvier : dépassé en février' => ['2026-01', '2027-02-01 00:00:00', false],
            'sans inscription' => [null, '2040-01-01 00:00:00', true],
        ];
    }

    #[DataProvider('validityCases')]
    public function test_the_model_and_the_scope_agree_on_the_one_year_delay(?string $session, string $now, bool $isValid): void
    {
        $this->travelTo($now);
        $student = $this->createStudent('Test', $session);

        $this->assertSame($isValid, $student->estDansValidite());
        $this->assertSame($isValid, Etudiant::query()->dansValidite()->whereKey($student->MatEtud)->exists());
        $this->assertSame($isValid, $student->estDansValidite(Carbon::parse($now)));
    }

    public function test_the_deadline_is_the_last_day_of_the_month_twelve_months_later(): void
    {
        $this->assertSame('2027-12-31', $this->createStudent('A', '2026-12')->dateLimiteValidite()->toDateString());
        $this->assertSame('2028-02-29', $this->createStudent('B', '2027-02')->dateLimiteValidite()->toDateString());
        $this->assertNull($this->createStudent('C', null)->dateLimiteValidite());
    }

    public function test_the_validity_message_names_the_registration_and_the_deadline(): void
    {
        $this->assertSame(
            'Awa Dupont est inscrit(e) depuis décembre 2026 : son délai d’un an pour intégrer un groupe est dépassé (jusqu’en décembre 2027).',
            $this->createStudent('Dupont', '2026-12')->messageValidite()
        );
    }

    public function test_creation_page_leaves_out_students_past_their_delay(): void
    {
        $this->travelTo('2028-01-15');
        $valid = $this->createStudent('Valide', '2027-03');
        $this->createStudent('Expire', '2026-12');

        $students = $this->get(route('Administrateur.formulaire-creation-groupe'))->assertOk()->viewData('etudiants');

        $this->assertSame([$valid->MatEtud], $students->pluck('MatEtud')->all());
    }

    public function test_group_creation_refuses_a_student_past_their_delay(): void
    {
        $this->travelTo('2028-01-15');
        $expired = $this->createStudent('Expire', '2026-12');
        $teacher = $this->createTeacher();

        $this->post(route('Administrateur.creer-groupe'), $this->creationPayload([$expired->MatEtud], $teacher))
            ->assertSessionHasErrors(['Etudiants.0' => $expired->messageValidite()]);

        $this->assertDatabaseCount('groupes', 0);
        $this->assertDatabaseCount('etudiant_groupe', 0);
    }

    public function test_group_creation_accepts_a_student_on_the_last_day_of_the_delay(): void
    {
        $this->travelTo('2027-12-31 23:00:00');
        $student = $this->createStudent('Limite', '2026-12');
        $teacher = $this->createTeacher();

        $this->post(route('Administrateur.creer-groupe'), $this->creationPayload([$student->MatEtud], $teacher))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('etudiant_groupe', 1);
    }

    public function test_manage_students_page_leaves_out_students_past_their_delay(): void
    {
        $this->travelTo('2028-01-15');
        $group = $this->createGroup();
        $valid = $this->createStudent('Valide', '2027-03');
        $expired = $this->createStudent('Expire', '2026-12');
        $otherFormation = Formation::create(['NomForm' => 'Fret']);
        $otherValid = $this->createStudent('AutreValide', '2027-06', $otherFormation);
        $otherExpired = $this->createStudent('AutreExpire', '2026-06', $otherFormation);

        $page = $this->get(route('Administrateur.etudiants-du-groupe', $group))->assertOk();

        $this->assertSame([$valid->MatEtud], $page->viewData('eligibleStudents')->pluck('MatEtud')->all());
        $this->assertSame([$otherValid->MatEtud], $page->viewData('otherStudents')->pluck('MatEtud')->all());
        $this->assertNotContains($expired->MatEtud, $page->viewData('eligibleStudents')->pluck('MatEtud')->all());
        $this->assertNotContains($otherExpired->MatEtud, $page->viewData('otherStudents')->pluck('MatEtud')->all());
    }

    public function test_adding_students_to_a_group_is_all_or_nothing_when_one_is_past_their_delay(): void
    {
        $this->travelTo('2028-01-15');
        $group = $this->createGroup();
        $valid = $this->createStudent('Valide', '2027-03');
        $expired = $this->createStudent('Expire', '2026-12');
        $otherFormationExpired = $this->createStudent('Autre', '2026-06', Formation::create(['NomForm' => 'Fret']));

        $this->post(route('Administrateur.ajouter-etudiants', $group), ['Etudiants' => [$valid->MatEtud, $expired->MatEtud]])
            ->assertSessionHasErrors(['Etudiants.1' => $expired->messageValidite()]);
        $this->post(route('Administrateur.ajouter-etudiants', $group), ['Etudiants' => [$otherFormationExpired->MatEtud], 'AutresFormations' => 1])
            ->assertSessionHasErrors(['Etudiants.0' => $otherFormationExpired->messageValidite()]);

        $this->assertDatabaseCount('etudiant_groupe', 0);

        $this->post(route('Administrateur.ajouter-etudiants', $group), ['Etudiants' => [$valid->MatEtud]])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('etudiant_groupe', 1);
    }

    public function test_a_student_past_their_delay_can_still_be_moved_between_groups(): void
    {
        $this->travelTo('2026-03-10');
        $source = $this->createGroup('Source');
        $target = $this->createGroup('Cible');
        $student = $this->createStudent('Membre', '2026-12');
        $source->etudiants()->attach($student->MatEtud, ['DateDebut' => '2026-03-01']);

        $this->travelTo('2028-02-01');
        $this->assertFalse($student->estDansValidite());

        $this->post(route('Administrateur.deplacer-etudiant', [$source, $student]), ['IdGroupeCible' => $target->IdGroupe])
            ->assertSessionHasNoErrors();

        $this->assertSame([$target->IdGroupe], $student->groupesActuels()->pluck('groupes.IdGroupe')->all());
    }

    public function test_student_list_flags_a_student_without_group_past_their_delay(): void
    {
        $this->travelTo('2028-01-15');
        $this->createStudent('Expire', '2026-12');
        $member = $this->createStudent('MembreExpire', '2026-12');
        $this->createGroup()->etudiants()->attach($member->MatEtud, ['DateDebut' => '2026-12-01']);
        $this->createStudent('Valide', '2027-06');

        $content = $this->get(route('Administrateur.liste-etudiants'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($content, 'Délai d’inscription dépassé'));
    }

    private function createGroup(string $name = 'PNC A'): Groupe
    {
        return Groupe::create(['NomGroupe' => $name, 'IdForm' => $this->formation->IdForm, 'SessionInscription' => now()->format('Y-m')]);
    }

    private function createTeacher(): Professeur
    {
        return Professeur::create([
            'NomProf' => 'Diallo',
            'PrenomProf' => 'Awa',
            'EmailProf' => 'awa@example.test',
            'MdpProf' => 'secret123',
            'IdMod' => $this->module->IdMod,
        ]);
    }

    /**
     * @param  array<int, int>  $studentIds
     * @return array<string, mixed>
     */
    private function creationPayload(array $studentIds, Professeur $teacher): array
    {
        return [
            'NomGroupe' => 'PNC',
            'IdForm' => $this->formation->IdForm,
            'SessionMois' => now()->format('m'),
            'SessionAnnee' => now()->format('Y'),
            'SessionFinMois' => '12',
            'SessionFinAnnee' => '2031',
            'Etudiants' => $studentIds,
            'Professeurs' => [$this->module->IdMod => $teacher->MatProf],
        ];
    }

    private function createStudent(string $name, ?string $session, ?Formation $formation = null): Etudiant
    {
        return Etudiant::create([
            'NomEtud' => $name,
            'PrenomEtud' => 'Awa',
            'EmailEtud' => strtolower($name).'@example.test',
            'MdpEtud' => 'not-used-in-this-test',
            'IdForm' => ($formation ?? $this->formation)->IdForm,
            'SessionInscription' => $session,
        ]);
    }
}
