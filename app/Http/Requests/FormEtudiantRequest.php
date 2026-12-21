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
            'nom' => ['required', 'string'],
            'prenom' => ['required', 'string'],
            'email' => [
                'required',
                'email',
                Rule::unique('etudiants', 'email')->ignore($student, 'id'),
            ],
            'tel' => ['nullable', 'string'],
            'formation_id' => ['required', 'integer', 'exists:formations,IdForm'],
            'SessionInscription' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'password' => [$student ? 'nullable' : 'required', 'string', 'min:8'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nom.required' => 'Le nom de l’étudiant est obligatoire.',
            'nom.string' => 'Le nom de l’étudiant doit être une chaîne de caractères.',
            'prenom.required' => 'Le prénom de l’étudiant est obligatoire.',
            'prenom.string' => 'Le prénom de l’étudiant doit être une chaîne de caractères.',
            'email.required' => 'L’adresse e-mail est obligatoire.',
            'email.string' => 'L’adresse e-mail doit être une chaîne de caractères.',
            'email.email' => 'L’adresse e-mail doit être valide.',
            'email.unique' => 'Cette adresse e-mail est déjà utilisée.',
            'formation_id.required' => 'Veuillez sélectionner une formation.',
            'formation_id.integer' => 'La formation sélectionnée est invalide.',
            'formation_id.exists' => 'La formation sélectionnée n’existe pas.',
            'SessionInscription.required' => 'La session d’inscription est obligatoire.',
            'SessionInscription.regex' => 'La session d’inscription est invalide : choisissez un mois et une année.',
            'tel.string' => 'Le téléphone doit être une chaîne de caractères.',
            'password.required' => 'Le mot de passe est obligatoire à la création.',
            'password.string' => 'Le mot de passe doit être une chaîne de caractères.',
            'password.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
        ];
    }
}
