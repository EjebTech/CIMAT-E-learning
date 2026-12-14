<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FormEtudiantRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Assemble le mois et l'année saisis au format « YYYY-MM ».
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'SessionInscription' => $this->input('SessionAnnee').'-'.$this->input('SessionMois'),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $student = $this->route('student'); // récuperer le paramètre student dans l'URL actuelle de la réquête

        return [
            'NomEtud' => ['required', 'string'],
            'PrenomEtud' => ['required', 'string'],
            'EmailEtud' => [
                'required',
                'email',
                Rule::unique('etudiants', 'EmailEtud')->ignore($student, 'MatEtud'),
            ],
            'TelEtud' => ['nullable', 'string'],
            'IdForm' => ['required', 'integer', 'exists:formations,IdForm'],
            'SessionInscription' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'MdpEtud' => [$student ? 'nullable' : 'required', 'string', 'min:8'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'NomEtud.required' => 'Le nom de l’étudiant est obligatoire.',
            'NomEtud.string' => 'Le nom de l’étudiant doit être une chaîne de caractères.',
            'PrenomEtud.required' => 'Le prénom de l’étudiant est obligatoire.',
            'PrenomEtud.string' => 'Le prénom de l’étudiant doit être une chaîne de caractères.',
            'EmailEtud.required' => 'L’adresse e-mail est obligatoire.',
            'EmailEtud.string' => 'L’adresse e-mail doit être une chaîne de caractères.',
            'EmailEtud.email' => 'L’adresse e-mail doit être valide.',
            'EmailEtud.unique' => 'Cette adresse e-mail est déjà utilisée.',
            'IdForm.required' => 'Veuillez sélectionner une formation.',
            'IdForm.integer' => 'La formation sélectionnée est invalide.',
            'IdForm.exists' => 'La formation sélectionnée n’existe pas.',
            'SessionInscription.required' => 'La session d’inscription est obligatoire.',
            'SessionInscription.regex' => 'La session d’inscription est invalide : choisissez un mois et une année.',
            'TelEtud.string' => 'Le téléphone doit être une chaîne de caractères.',
            'MdpEtud.required' => 'Le mot de passe est obligatoire à la création.',
            'MdpEtud.string' => 'Le mot de passe doit être une chaîne de caractères.',
            'MdpEtud.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
        ];
    }
}
