<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'MatProf' => [
                'bail',
                'required',
                'integer',
                'exists:professeurs,MatProf',
                Rule::exists('professeurs', 'MatProf')->where('IdMod', $this->route('module')->IdMod),
            ],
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
            'MatProf.exists' => 'Le professeur sélectionné n’existe pas ou n’a pas ce module pour spécialité.',
        ];
    }
}
