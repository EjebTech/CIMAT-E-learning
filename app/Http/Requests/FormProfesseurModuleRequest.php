<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class FormProfesseurModuleRequest extends FormRequest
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
            'MatProf' => ['required', 'integer', 'exists:professeurs,MatProf'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'MatProf.required' => 'Veuillez choisir un professeur.',
            'MatProf.integer' => 'Le professeur sélectionné est invalide.',
            'MatProf.exists' => 'Le professeur sélectionné n’existe pas.',
        ];
    }
}
