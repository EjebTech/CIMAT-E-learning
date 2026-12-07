<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FormProfesseurRequest extends FormRequest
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
        $teacher = $this->route('teacher');

        return [
            'NomProf' => ['required', 'string'],
            'PrenomProf' => ['required', 'string'],
            'EmailProf' => [
                'required',
                'email',
                Rule::unique('professeurs', 'EmailProf')->ignore($teacher, 'MatProf'),
            ],
            'TelProf' => ['nullable', 'string'],
            'IdMod' => ['required', 'integer', 'exists:modules,IdMod'],
            'Groupes' => ['required', 'array', 'min:1'],
            'Groupes.*' => ['integer', 'exists:groupes,IdGroupe'],
            'MdpProf' => [$teacher ? 'nullable' : 'required', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'NomProf.required' => 'Le nom du professeur est obligatoire.',
            'NomProf.string' => 'Le nom du professeur doit être une chaîne de caractères.',
            'PrenomProf.required' => 'Le prénom du professeur est obligatoire.',
            'PrenomProf.string' => 'Le prénom du professeur doit être une chaîne de caractères.',
            'EmailProf.required' => 'L’adresse e-mail est obligatoire.',
            'EmailProf.string' => 'L’adresse e-mail doit être une chaîne de caractères.',
            'EmailProf.email' => 'L’adresse e-mail doit être valide.',
            'EmailProf.unique' => 'Cette adresse e-mail est déjà utilisée.',
            'IdMod.required' => 'La spécialité du professeur est obligatoire.',
            'IdMod.exists' => 'La spécialité sélectionnée n’existe pas.',
            'Groupes.required' => 'Veuillez sélectionner au moins un groupe géré par le professeur.',
            'Groupes.min' => 'Veuillez sélectionner au moins un groupe géré par le professeur.',
            'Groupes.*.exists' => 'Un des groupes sélectionnés n’existe pas.',
            'TelProf.string' => 'Le téléphone doit être une chaîne de caractères.',
            'MdpProf.required' => 'Le mot de passe est obligatoire à la création.',
            'MdpProf.string' => 'Le mot de passe doit être une chaîne de caractères.',
        ];
    }
}
