<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class FormGroupeRequest extends FormRequest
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
            'NomGroupe' => ['required', 'string'],
            'DescGroupe' => ['nullable', 'string'],
            'IdForm' => ['required', 'integer', 'exists:formations,IdForm'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'NomGroupe.required' => 'Le nom du groupe est obligatoire.',
            'NomGroupe.string' => 'Le nom du groupe doit être une chaîne de caractères.',
            'DescGroupe.string' => 'La description doit être une chaîne de caractères.',
            'IdForm.required' => 'Veuillez sélectionner une formation.',
            'IdForm.integer' => 'La formation sélectionnée est invalide.',
            'IdForm.exists' => 'La formation sélectionnée n’existe pas.',
        ];
    }
}
