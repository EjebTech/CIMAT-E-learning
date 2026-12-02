<?php

namespace Tests\Feature;

use App\Models\Exercise;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminExerciseCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_exercises(): void
    {
        Exercise::factory()->create(['title' => 'Évaluation de sécurité']);

        $response = $this->get(route('Admin.list-exercise'));

        $response
            ->assertOk()
            ->assertSee('Évaluation de sécurité');
    }

    public function test_admin_can_create_an_exercise_with_an_attachment(): void
    {
        Storage::fake('public');

        $response = $this->post(route('Admin.create-exercise'), [
            'title' => 'Devoir de sécurité',
            'module' => 'PNC',
            'target_group' => 'Promotion 2026-A',
            'type' => 'homework',
            'deadline' => today()->addDays(7)->toDateString(),
            'max_score' => 20,
            'teacher_name' => 'M. Kouassi',
            'instructions' => 'Répondre aux questions.',
            'attachment' => UploadedFile::fake()->create('sujet.pdf', 100, 'application/pdf'),
        ]);

        $response->assertRedirect(route('Admin.list-exercise'));

        $exercise = Exercise::where('title', 'Devoir de sécurité')->firstOrFail();
        $this->assertDatabaseHas('exercises', [
            'title' => 'Devoir de sécurité',
            'type' => 'homework',
            'target_group' => 'Promotion 2026-A',
        ]);
        Storage::disk('public')->assertExists($exercise->attachment_path);
    }

    public function test_admin_can_update_an_exercise_and_replace_its_attachment(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('exercises/old.pdf', 'old file');

        $exercise = Exercise::factory()->create([
            'title' => 'Ancien titre',
            'attachment_path' => 'exercises/old.pdf',
        ]);

        $response = $this->put(route('Admin.update-exercise', $exercise), [
            'title' => 'Nouveau titre',
            'module' => 'Tarification',
            'target_group' => 'Groupe B',
            'type' => 'exam',
            'deadline' => today()->addDays(14)->toDateString(),
            'max_score' => 30,
            'teacher_name' => 'Mme Diop',
            'instructions' => 'Durée : une heure.',
            'attachment' => UploadedFile::fake()->create('nouveau-sujet.pdf', 100, 'application/pdf'),
        ]);

        $response->assertRedirect(route('Admin.list-exercise'));

        $exercise->refresh();
        $this->assertSame('Nouveau titre', $exercise->title);
        $this->assertSame('exam', $exercise->type);
        Storage::disk('public')->assertMissing('exercises/old.pdf');
        Storage::disk('public')->assertExists($exercise->attachment_path);
    }

    public function test_admin_can_delete_an_exercise_and_its_attachment(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('exercises/delete-me.pdf', 'file');

        $exercise = Exercise::factory()->create([
            'attachment_path' => 'exercises/delete-me.pdf',
        ]);

        $response = $this->delete(route('Admin.delete-exercise', $exercise));

        $response->assertRedirect(route('Admin.list-exercise'));
        $this->assertModelMissing($exercise);
        Storage::disk('public')->assertMissing('exercises/delete-me.pdf');
    }

    public function test_invalid_exercise_type_is_rejected_without_creating_a_record(): void
    {
        $response = $this->post(route('Admin.create-exercise'), [
            'title' => 'Type invalide',
            'module' => 'PNC',
            'target_group' => 'Promotion 2026-A',
            'type' => 'unknown',
            'deadline' => today()->addDays(7)->toDateString(),
            'max_score' => 20,
            'teacher_name' => 'M. Kouassi',
        ]);

        $response
            ->assertSessionHasErrors(['type' => 'The selected type is invalid.']);
        $this->assertDatabaseMissing('exercises', ['title' => 'Type invalide']);
    }
}
