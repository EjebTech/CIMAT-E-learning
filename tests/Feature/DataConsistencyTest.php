<?php

namespace Tests\Feature;

use App\Models\Correction;
use App\Models\Cours;
use App\Models\Etudiant;
use App\Models\Evaluation;
use App\Models\Formation;
use App\Models\Groupe;
use App\Models\Module;
use App\Models\Professeur;
use App\Models\Rendu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\ConnecteAdministrateur;
use Tests\TestCase;

class DataConsistencyTest extends TestCase
{
    use ConnecteAdministrateur;
    use RefreshDatabase;

    private Formation $formation;

    private Module $module;

    private Professeur $teacher;

    private Etudiant $student;

    private Groupe $group;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-10');
        $this->formation = Formation::create(['NomForm' => 'PNC']);
        $this->module = Module::create(['NomMod' => 'Sécurité']);
        $this->formation->modules()->attach($this->module->IdMod);
        $this->teacher = Professeur::create([
            'NomProf' => 'Diallo',
            'PrenomProf' => 'Awa',
            'EmailProf' => 'awa@example.test',
            'MdpProf' => 'not-used-in-this-test',
            'IdMod' => $this->module->IdMod,
        ]);
        $this->student = Etudiant::create([
            'nom' => 'Koné',
            'prenom' => 'Aïcha',
            'email' => 'aicha@example.test',
            'password' => 'not-used-in-this-test',
        ]);
        $this->group = $this->createGroup('Promo Décembre', '2026-12');
        $this->group->professeurs()->attach($this->teacher->MatProf, ['IdMod' => $this->module->IdMod]);
        $this->group->etudiants()->attach($this->student->id, ['DateDebut' => '2026-12-01']);
    }

    public function test_module_used_as_a_specialty_or_taught_in_a_group_cannot_be_deleted(): void
    {
        $this->formation->modules()->detach();
        $taught = Module::create(['NomMod' => 'Service']);
        $colleague = Professeur::create(['NomProf' => 'Kouassi', 'PrenomProf' => 'Paul', 'EmailProf' => 'paul@example.test', 'MdpProf' => 'not-used-in-this-test']);
        $this->group->professeurs()->attach($colleague->MatProf, ['IdMod' => $taught->IdMod]);

        foreach ([$this->module, $taught] as $module) {
            $this->delete(route('Administrateur.supprimer-module', $module))->assertSessionHas(
                'error',
                'Impossible de supprimer ce module : des professeurs l’ont pour spécialité ou l’enseignent dans un groupe.'
            );
            $this->assertModelExists($module);
        }
    }

    public function test_formation_of_a_used_group_cannot_change(): void
    {
        $other = Formation::create(['NomForm' => 'Fret']);
        $payload = ['NomGroupe' => 'Renommé', 'IdForm' => $other->IdForm];

        $this->put(route('Administrateur.modifier-groupe', $this->group), $payload)->assertSessionHasErrors('IdForm');
        $this->assertSame($this->formation->IdForm, $this->group->fresh()->IdForm);

        $empty = $this->createGroup('Vide', '2026-12');

        $this->put(route('Administrateur.modifier-groupe', $empty), $payload)->assertSessionHasNoErrors();
        $this->assertSame($other->IdForm, $empty->fresh()->IdForm);
    }

    public function test_session_of_an_old_group_can_be_filled_only_once(): void
    {
        $group = $this->createGroup('Ancien', null);
        $payload = ['NomGroupe' => 'Ancien', 'IdForm' => $this->formation->IdForm];
        $update = route('Administrateur.modifier-groupe', $group);

        $this->put($update, [...$payload, 'SessionMois' => '13', 'SessionAnnee' => '2026'])
            ->assertSessionHasErrors('SessionInscription');
        $this->put($update, [...$payload, 'SessionMois' => '03', 'SessionAnnee' => '2026'])->assertSessionHasNoErrors();
        $this->assertSame('2026-03', $group->fresh()->SessionInscription);

        $this->put($update, [...$payload, 'SessionMois' => '04', 'SessionAnnee' => '2026'])
            ->assertSessionHasErrors('SessionInscription');
        $this->put($update, $payload)->assertSessionHasNoErrors();
        $this->assertSame('2026-03', $group->fresh()->SessionInscription);
    }

    public function test_group_and_module_are_frozen_once_work_has_been_submitted(): void
    {
        $evaluation = $this->createEvaluation();
        $this->createSubmission($evaluation);
        $other = $this->createGroup('Promo Bis', '2026-12');
        $other->professeurs()->attach($this->teacher->MatProf, ['IdMod' => $this->module->IdMod]);
        $payload = ['TitreEval' => 'Modifié', 'TypeEval' => 'devoir', 'IdMod' => $this->module->IdMod, 'MatProf' => $this->teacher->MatProf];
        $routes = [
            route('Administrateur.modifier-evaluation', $evaluation),
            $this->teacherSpace($this->teacher, "/Devoirs-et-evaluations/{$evaluation->CodeEval}"),
        ];

        foreach ($routes as $route) {
            $this->put($route, [...$payload, 'IdGroupe' => $other->IdGroupe])->assertSessionHasErrors('IdGroupe');
        }

        $this->assertSame($this->group->IdGroupe, $evaluation->fresh()->IdGroupe);

        foreach ($routes as $route) {
            $this->put($route, [...$payload, 'IdGroupe' => $this->group->IdGroupe])->assertSessionHasNoErrors();
        }
    }

    public function test_evaluation_type_is_limited_to_exercise_and_homework(): void
    {
        $this->post(route('Administrateur.creer-evaluation'), [
            'TitreEval' => 'Quiz',
            'TypeEval' => 'QCM',
            'IdMod' => $this->module->IdMod,
            'MatProf' => $this->teacher->MatProf,
            'IdGroupe' => $this->group->IdGroupe,
        ])->assertSessionHasErrors(['TypeEval' => 'Le type de l’évaluation doit être « exercice » ou « devoir ».']);

        $this->assertDatabaseCount('evaluations', 0);
    }

    public function test_simultaneous_submission_and_correction_are_refused_cleanly(): void
    {
        Storage::fake('public');
        $evaluation = $this->createEvaluation();
        Rendu::creating(fn (Rendu $rendu) => DB::table('rendus')->insert($rendu->only(['FichierRendu', 'MatEtud', 'CodeEval'])));

        $this->post($this->studentSpace($this->student, "/Homework/{$evaluation->CodeEval}/Submission"), [
            'FichierRendu' => UploadedFile::fake()->create('travail.pdf', 10, 'application/pdf'),
        ])->assertSessionHas('error', 'Vous avez déjà rendu ce travail. Modifiez ou supprimez votre rendu existant.');
        $this->assertSame([], Storage::disk('public')->allFiles('rendus'));

        Rendu::flushEventListeners();
        // La ligne concurrente est restée en base : c’est le rendu à corriger.
        $submission = Rendu::firstOrFail();
        Correction::creating(fn (Correction $correction) => DB::table('corrections')->insert($correction->only(['CodeRendu', 'Note'])));

        $this->post($this->teacherSpace($this->teacher, "/Rendus/{$submission->CodeRendu}/Correction"), ['Note' => 12])
            ->assertSessionHas('error');
        $this->post(route('Administrateur.enregistrer-correction', $submission), ['Note' => 12])
            ->assertSessionHas('error');
        Correction::flushEventListeners();
    }

    public function test_teacher_dashboard_only_counts_current_groups(): void
    {
        $former = $this->createGroup('Promo Mars', '2026-03');
        $former->forceFill(['TermineLe' => now()])->save();
        $former->professeurs()->attach($this->teacher->MatProf, ['IdMod' => $this->module->IdMod]);
        $formerStudent = Etudiant::create([
            'nom' => 'Traoré',
            'prenom' => 'Binta',
            'email' => 'binta@example.test',
            'password' => 'not-used-in-this-test',
        ]);
        $former->etudiants()->attach($formerStudent->id, ['DateDebut' => '2026-03-01']);

        foreach ([$this->group, $former] as $group) {
            Cours::create(['TitreCours' => $group->NomGroupe, 'TypeCours' => 'video', 'IdMod' => $this->module->IdMod, 'MatProf' => $this->teacher->MatProf])
                ->groupes()->attach($group->IdGroupe);
        }

        $this->actingAsTeacher($this->teacher);
        $this->get(route('Professeur.tableau-de-bord'))
            ->assertViewHas('effectif', 1)
            ->assertViewHas('totalCourses', 1);
    }

    public function test_the_migration_keeps_the_latest_duplicate_and_its_grade(): void
    {
        $migration = require database_path('migrations/2026_12_13_230636_add_unique_indexes_to_rendus_and_corrections.php');
        $migration->down();
        $evaluation = $this->createEvaluation();
        $older = $this->createSubmission($evaluation, '2026-12-01');
        $latest = $this->createSubmission($evaluation, '2026-12-05');
        Correction::create(['CodeRendu' => $older->CodeRendu, 'Note' => 8]);
        Correction::query()->update(['updated_at' => '2026-12-02']);
        Correction::create(['CodeRendu' => $older->CodeRendu, 'Note' => 15]);

        $migration->up();

        $this->assertSame([$latest->CodeRendu], Rendu::pluck('CodeRendu')->all());
        $this->assertSame([[$latest->CodeRendu, 15]], Correction::all()->map(fn (Correction $correction) => [$correction->CodeRendu, (int) $correction->Note])->all());
    }

    private function createGroup(string $name, ?string $session): Groupe
    {
        return Groupe::create(['NomGroupe' => $name, 'IdForm' => $this->formation->IdForm, 'SessionInscription' => $session]);
    }

    private function createEvaluation(): Evaluation
    {
        return Evaluation::create([
            'TitreEval' => 'Devoir',
            'TypeEval' => 'devoir',
            'IdMod' => $this->module->IdMod,
            'MatProf' => $this->teacher->MatProf,
            'IdGroupe' => $this->group->IdGroupe,
        ]);
    }

    private function createSubmission(Evaluation $evaluation, string $date = '2026-12-05'): Rendu
    {
        $this->travelTo($date);

        return Rendu::create([
            'FichierRendu' => 'rendus/copie.pdf',
            'MatEtud' => $this->student->id,
            'CodeEval' => $evaluation->CodeEval,
        ]);
    }
}
