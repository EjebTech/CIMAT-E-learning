<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FormProfilEtudiantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'PrenomEtud' => ['required', 'string', 'max:255'],
            'NomEtud' => ['required', 'string', 'max:255'],
            'EmailEtud' => [
                'required',
                'email',
                Rule::unique('etudiants', 'EmailEtud')->ignore($this->route('etudiant'), 'MatEtud'),
            ],
            'TelEtud' => ['nullable', 'string', 'max:30'],
            'MdpEtud' => ['nullable', 'string', 'min:6'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'PrenomEtud.required' => 'Le prénom est obligatoire.',
            'NomEtud.required' => 'Le nom est obligatoire.',
            'EmailEtud.required' => 'L’adresse e-mail est obligatoire.',
            'EmailEtud.email' => 'L’adresse e-mail doit être valide.',
            'EmailEtud.unique' => 'Cette adresse e-mail est déjà utilisée.',
            'MdpEtud.min' => 'Le mot de passe doit contenir au moins 6 caractères.',
        ];
    }
}
