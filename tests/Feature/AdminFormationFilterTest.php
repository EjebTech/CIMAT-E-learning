<?php

namespace Tests\Feature;

use App\Models\Formation;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminFormationFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_filter_buttons_come_from_formations_without_model_relations(): void
    {
        Formation::create([
            'NameFormation' => 'BILLETERIE',
            'DescFormation' => 'Formation en billetterie',
        ]);
        Student::create([
            'LNameStud' => 'Diallo',
            'FNameStud' => 'Awa',
            'EmailStud' => 'awa@example.test',
            'PasswordStud' => 'password',
        ]);

        $response = $this->get(route('Admin.list-student'));

        $response
            ->assertOk()
            ->assertSee('data-admin-filter="billeterie"', false)
            ->assertSee('data-category="pnc"', false);
    }

    public function test_teacher_filter_buttons_come_from_formations_and_match_speciality(): void
    {
        Formation::create([
            'NameFormation' => 'TARIFICATION',
            'DescFormation' => 'Formation en tarification',
        ]);
        Teacher::create([
            'FNameTeacher' => 'Moussa',
            'LNameTeacher' => 'Koné',
            'EmailTeacher' => 'moussa@example.test',
            'PhoneTeacher' => '+22500000000',
            'PasswordTeacher' => 'password',
            'SpecTeacher' => 'TARIFICATION aérienne',
        ]);

        $response = $this->get(route('Admin.list-teacher'));

        $response
            ->assertOk()
            ->assertSee('data-admin-filter="tarification"', false)
            ->assertSee('data-category="tarification"', false);
    }
}
