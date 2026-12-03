<?php

namespace Tests\Feature;

use App\Models\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CourseCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_list_courses(): void
    {
        Course::create([
            'TitleCourse' => 'Sécurité cabine',
            'DescCourse' => 'Description',
            'TypeCourse' => 'pdf',
            'FileCourse' => 'courses/pdf/manual.pdf',
        ]);

        $response = $this->get(route('Admin.courses'));

        $response->assertOk();
        $response->assertSee('Sécurité cabine');
        $response->assertSee('ID formation');
        $response->assertSee('Matricule formateur');
    }

    public function test_administrator_can_create_pdf_course(): void
    {
        Storage::fake('public');

        $response = $this->post(route('Admin.create-course'), [
            'TitleCourse' => 'Manuel PNC',
            'DescCourse' => 'Procédures',
            'TypeCourse' => 'pdf',
            'MatTeacher' => 731,
            'IdFormation' => 4122,
            'FileCourse' => UploadedFile::fake()->create('manuel.pdf', 100, 'application/pdf'),
        ]);

        $response->assertRedirect(route('Admin.courses'));
        $this->assertDatabaseHas('courses', [
            'TitleCourse' => 'Manuel PNC',
            'TypeCourse' => 'pdf',
            'MatTeacher' => 731,
            'IdFormation' => 4122,
        ]);
        Storage::disk('public')->assertExists(Course::where('TitleCourse', 'Manuel PNC')->firstOrFail()->FileCourse);
    }

    public function test_video_course_requires_url_or_uploaded_file(): void
    {
        $response = $this->post(route('Admin.create-course'), [
            'TitleCourse' => 'Vidéo sans source',
            'TypeCourse' => 'video',
        ]);

        $response->assertSessionHasErrors(['VideoCourse']);
        $this->assertDatabaseMissing('courses', ['TitleCourse' => 'Vidéo sans source']);
    }

    public function test_administrator_can_update_and_delete_course(): void
    {
        Storage::fake('public');
        $oldPath = UploadedFile::fake()->create('old.mp4', 100, 'video/mp4')
            ->store('courses/video', 'public');

        $course = Course::create([
            'TitleCourse' => 'Ancien titre',
            'DescCourse' => 'Ancienne description',
            'TypeCourse' => 'video',
            'FileCourse' => $oldPath,
        ]);

        $response = $this->post(route('Admin.update-course', $course), [
            'TitleCourse' => 'Nouvelle vidéo',
            'DescCourse' => 'Nouvelle description',
            'TypeCourse' => 'video',
            'UrlCourse' => 'https://www.youtube.com/watch?v=example',
        ]);

        $response->assertRedirect(route('Admin.courses'));
        $course->refresh();
        $this->assertSame('Nouvelle vidéo', $course->TitleCourse);
        $this->assertSame('https://www.youtube.com/watch?v=example', $course->UrlCourse);
        $this->assertNull($course->FileCourse);
        Storage::disk('public')->assertMissing($oldPath);

        $deleteResponse = $this->delete(route('Admin.delete-course', $course));

        $deleteResponse->assertRedirect(route('Admin.courses'));
        $this->assertModelMissing($course);
    }
}
