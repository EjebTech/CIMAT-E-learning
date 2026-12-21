<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FormAdministrateurRequest extends FormRequest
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
        // Route binding résout automatiquement l'objet Administrateur via {admin}
        $admin = $this->route('admin');

        return [
            'nom' => ['required', 'string', 'max:255'],
            'prenom' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('admins', 'email')->ignore($admin, 'id')],
            'numero' => ['nullable', 'string', 'max:255'],
            'password' => [$this->isMethod('post') ? 'required' : 'nullable', 'string', 'min:8'],
            // Un administrateur qui change son propre mot de passe confirme l'actuel.
            'current_password' => [$this->editsOwnPassword() ? 'required' : 'nullable', 'current_password:admin'],
            'role' => ['required', 'string', 'in:admin,super_admin'],
        ];
    }

    /**
     * Get the validation messages that apply to the request.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'password.required' => 'Le mot de passe est obligatoire.',
            'password.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
            'current_password.required' => 'Veuillez saisir votre mot de passe actuel.',
            'current_password.current_password' => 'Le mot de passe actuel est incorrect.',
            'role.in' => 'Le rôle doit être Administrateur ou Super Administrateur.',
        ];
    }

    private function editsOwnPassword(): bool
    {
        $admin = $this->route('admin');

        return $admin !== null
            && $this->filled('password')
            && (int) $admin->getKey() === (int) auth('admin')->id();
    }
}
