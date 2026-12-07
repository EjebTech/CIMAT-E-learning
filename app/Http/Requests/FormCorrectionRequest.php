<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class FormCorrectionRequest extends FormRequest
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
        $noteMax = $this->route('rendu')?->evaluation?->NoteMaxEval ?? 20;

        return [
            'Note' => ['required', 'numeric', 'min:0', "max:{$noteMax}"],
            'Commentaire' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'Note.required' => 'La note est obligatoire.',
            'Note.numeric' => 'La note doit être un nombre.',
            'Note.min' => 'La note ne peut pas être négative.',
            'Note.max' => 'La note ne peut pas dépasser la note maximale du devoir.',
            'Commentaire.string' => 'Le commentaire doit être une chaîne de caractères.',
        ];
    }
}
