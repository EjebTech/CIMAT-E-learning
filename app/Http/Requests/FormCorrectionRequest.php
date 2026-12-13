<?php

namespace App\Http\Requests;

use App\Models\Professeur;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class FormCorrectionRequest extends FormRequest
{
    /**
     * Dans l'espace professeur, seul un professeur qui a accès à l'évaluation peut corriger le rendu.
     */
    public function authorize(): bool
    {
        $professeur = $this->route('professeur');

        return ! $professeur instanceof Professeur
            || $professeur->evaluationsAccessibles()->whereKey($this->route('rendu')->CodeEval)->exists();
    }

    protected function failedAuthorization(): void
    {
        abort(404);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'Note' => ['required', 'numeric', 'min:0', 'max:999.99'],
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
            'Note.max' => 'La note ne peut pas dépasser 999,99.',
            'Commentaire.string' => 'Le commentaire doit être une chaîne de caractères.',
        ];
    }
}
