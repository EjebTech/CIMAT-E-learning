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
            'IdGroupe' => ['required', 'integer', 'exists:groupes,IdGroupe'],
            'MdpEtud' => [$student ? 'nullable' : 'required', 'string'],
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
            'IdGroupe.required' => 'Le groupe de l’étudiant est obligatoire.',
            'IdGroupe.exists' => 'Le groupe sélectionné n’existe pas.',
            'TelEtud.string' => 'Le téléphone doit être une chaîne de caractères.',
            'MdpEtud.required' => 'Le mot de passe est obligatoire à la création.',
            'MdpEtud.string' => 'Le mot de passe doit être une chaîne de caractères.',
        ];
    }
}
