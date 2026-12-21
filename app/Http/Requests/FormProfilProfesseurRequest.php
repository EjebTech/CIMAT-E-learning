<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FormProfilProfesseurRequest extends FormRequest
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
            'PrenomProf' => ['required', 'string', 'max:255'],
            'NomProf' => ['required', 'string', 'max:255'],
            'EmailProf' => [
                'required',
                'email',
                Rule::unique('professeurs', 'EmailProf')->ignore($this->route('professeur'), 'MatProf'),
            ],
            'TelProf' => ['nullable', 'string', 'max:30'],
            'MdpProf' => ['nullable', 'string', 'min:8', 'confirmed'],
            'current_password' => ['required_with:MdpProf', 'nullable', 'current_password:prof'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'PrenomProf.required' => 'Le prénom est obligatoire.',
            'NomProf.required' => 'Le nom est obligatoire.',
            'EmailProf.required' => 'L’adresse e-mail est obligatoire.',
            'EmailProf.email' => 'L’adresse e-mail doit être valide.',
            'EmailProf.unique' => 'Cette adresse e-mail est déjà utilisée.',
            'MdpProf.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
            'MdpProf.confirmed' => 'La confirmation du mot de passe ne correspond pas.',
            'current_password.required_with' => 'Veuillez saisir votre mot de passe actuel pour le changer.',
            'current_password.current_password' => 'Le mot de passe actuel est incorrect.',
        ];
    }
}
