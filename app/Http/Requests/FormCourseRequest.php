<?php

namespace App\Http\Requests;

use App\Models\Course;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class FormCourseRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isPdf = $this->input('TypeCourse') === 'pdf';
        $isVideo = $this->input('TypeCourse') === 'video';

        return [
            'TitleCourse' => ['required', 'string', 'max:255'],
            'TypeCourse' => ['required', 'in:pdf,video'],
            'DescCourse' => ['nullable', 'string'],
            'AuthorCourse' => ['nullable', 'string', 'max:255'],
            'ProgramCourse' => ['nullable', 'string', 'max:255'],
            // PDF : fichier requis à la création, optionnel à la modification
            'FileCourse' => [
                $isPdf && $this->isMethod('post') && ! $this->route('course') ? 'required' : 'nullable',
                'file',
                'mimes:pdf',
                'max:20480', // 20 Mo
            ],
            // Vidéo : fichier local OU URL externe
            'VideoCourse' => [
                'nullable',
                'file',
                'mimes:mp4,webm,ogg,avi,mov',
                'max:512000', // 500 Mo
            ],
            'UrlCourse' => ['nullable', 'url', 'max:500'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->input('TypeCourse') !== 'video') {
                    return;
                }

                $course = $this->route('course');
                $hasUrl = $this->filled('UrlCourse');
                $hasFile = $this->hasFile('VideoCourse');
                $hasExistingFile = $course instanceof Course
                    && $course->FileCourse !== null;
                $hasExistingUrl = $course instanceof Course
                    && $course->UrlCourse !== null;

                if (! $hasUrl && ! $hasFile && ! $hasExistingFile && ! $hasExistingUrl) {
                    $validator->errors()->add(
                        'VideoCourse',
                        'Ajoutez un lien vidéo ou téléversez un fichier vidéo.'
                    );
                }

                if ($this->exists('UrlCourse') && ! $hasUrl && ! $hasFile && $hasExistingUrl) {
                    $validator->errors()->add(
                        'UrlCourse',
                        'Ajoutez un lien vidéo ou téléversez un fichier vidéo.'
                    );
                }
            },
        ];
    }
}
