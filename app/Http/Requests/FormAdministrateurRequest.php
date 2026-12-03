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
            'NomAdmin' => ['required', 'string', 'max:255'],
            'PrenomAdmin' => ['required', 'string', 'max:255'],
            'EmailAdmin' => ['required', 'email', 'max:255', Rule::unique('administrateurs', 'EmailAdmin')->ignore($admin, 'MatAdmin')],
            'TelAdmin' => ['nullable', 'string', 'max:255'],
            'MdpAdmin' => [$this->isMethod('post') ? 'required' : 'nullable', 'string'],
            'RoleAdmin' => ['required', 'string'],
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
            'MdpAdmin.required' => 'Le mot de passe est obligatoire.',
        ];
    }
}
