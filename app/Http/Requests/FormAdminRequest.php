<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FormAdminRequest extends FormRequest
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
        // Route binding résout automatiquement l'objet Administrator via {admin}
        $admin = $this->route('admin');

        return [
            'FNameAdmin' => ['required', 'string'],
            'LNameAdmin' => ['required', 'string'],
            'EmailAdmin' => ['required', 'email', Rule::unique('administrators', 'EmailAdmin')->ignore($admin, 'MatAdmin')],
            'PhoneAdmin' => ['nullable', 'string'],
            // nullable à la modification : le contrôleur supprime le champ si vide
            'PasswordAdmin' => ['nullable', 'string'],
            'RoleAdmin' => ['required', 'string'],
        ];
    }
}
