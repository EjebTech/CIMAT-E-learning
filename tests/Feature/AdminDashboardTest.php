<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Exercise;
use App\Models\Formation;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_counts_and_recent_students_come_from_the_database(): void
    {
        Student::create([
            'LNameStud' => 'Ancien',
            'FNameStud' => 'Apprenant',
            'EmailStud' => 'ancien@example.test',
            'PasswordStud' => 'password',
            'created_at' => now()->subDays(2),
        ]);
        Student::create([
            'LNameStud' => 'Récent',
            'FNameStud' => 'Apprenant',
            'EmailStud' => 'recent@example.test',
            'PasswordStud' => 'password',
            'created_at' => now(),
        ]);
        Teacher::create([
            'FNameTeacher' => 'Awa',
            'LNameTeacher' => 'Diallo',
            'EmailTeacher' => 'awa@example.test',
            'PhoneTeacher' => '+22500000000',
            'PasswordTeacher' => 'password',
            'SpecTeacher' => 'Sécurité',
        ]);
        Course::create([
            'TitleCourse' => 'Cours sécurité',
            'DescCourse' => 'Description',
            'TypeCourse' => 'pdf',
        ]);
        Formation::create([
            'NameFormation' => 'PNC',
            'DescFormation' => 'Formation PNC',
        ]);
        Exercise::factory()->create(['title' => 'Évaluation sécurité']);

        $response = $this->get(route('Admin.dashboard'));

        $response->assertOk()
            ->assertViewHas('total_students', 2)
            ->assertViewHas('total_teachers', 1)
            ->assertViewHas('total_courses', 1)
            ->assertViewHas('total_formations', 1)
            ->assertViewHas('total_evaluations', 1)
            ->assertSee('recent@example.test')
            ->assertSee('ancien@example.test')
            ->assertDontSee('edmond.barou@example.com');

        $this->assertSame(
            ['recent@example.test', 'ancien@example.test'],
            $response->viewData('students')->pluck('EmailStud')->all()
        );
    }

    public function test_admin_exercise_list_displays_the_responsible_teacher(): void
    {
        Exercise::factory()->create([
            'title' => 'Évaluation de sécurité',
            'teacher_name' => 'Professeur Diallo',
        ]);

        $response = $this->get(route('Admin.list-exercise'));

        $response->assertOk()
            ->assertSee('Professeur')
            ->assertSee('Professeur Diallo');
    }
}
