<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class FormFormationRequest extends FormRequest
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
        return [
            'NomForm' => ['required', 'string', 'max:255'],
            'DescForm' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'NomForm.required' => 'Le nom de la formation est obligatoire.',
            'NomForm.string' => 'Le nom de la formation doit être une chaîne de caractères.',
            'NomForm.max' => 'Le nom de la formation ne peut pas dépasser 255 caractères.',
            'DescForm.string' => 'La description doit être une chaîne de caractères.',
        ];
    }
}
