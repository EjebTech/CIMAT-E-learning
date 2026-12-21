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
            'MdpEtud' => ['nullable', 'string', 'min:8', 'confirmed'],
            'current_password' => ['required_with:MdpEtud', 'nullable', 'current_password:etudiant'],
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
            'MdpEtud.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
            'MdpEtud.confirmed' => 'La confirmation du mot de passe ne correspond pas.',
            'current_password.required_with' => 'Veuillez saisir votre mot de passe actuel pour le changer.',
            'current_password.current_password' => 'Le mot de passe actuel est incorrect.',
        ];
    }
}
