<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class FormExerciseRequest extends FormRequest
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
        return [
            'title' => ['required', 'string', 'max:255'],
            'module' => ['required', 'string', 'max:100'],
            'target_group' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:homework,exam,qcm'],
            'deadline' => ['required', 'date'],
            'max_score' => ['required', 'numeric', 'min:1', 'max:100'],
            'teacher_name' => ['required', 'string', 'max:255'],
            'instructions' => ['nullable', 'string'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,doc,docx,ppt,pptx,txt,zip', 'max:10240'],
        ];
    }
}
