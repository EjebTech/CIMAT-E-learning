<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class FormGroupeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * La session de début n'est envoyée que pour un groupe ancien qui n'en a pas encore ;
     * la session de fin, vidée ou remplie, peut toujours être modifiée.
     */
    protected function prepareForValidation(): void
    {
        if ($this->filled('SessionMois') || $this->filled('SessionAnnee')) {
            $this->merge([
                'SessionInscription' => $this->input('SessionAnnee').'-'.$this->input('SessionMois'),
            ]);
        }

        if ($this->has('SessionFinMois') || $this->has('SessionFinAnnee')) {
            $this->merge([
                'SessionFin' => $this->filled('SessionFinMois') || $this->filled('SessionFinAnnee')
                    ? $this->input('SessionFinAnnee').'-'.$this->input('SessionFinMois')
                    : null,
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'NomGroupe' => ['required', 'string'],
            'DescGroupe' => ['nullable', 'string'],
            'IdForm' => ['bail', 'required', 'integer', 'exists:formations,IdForm', $this->formationRule()],
            'SessionInscription' => ['sometimes', 'bail', 'required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/', $this->sessionRule()],
            'SessionFin' => ['nullable', 'bail', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/', $this->sessionFinRule()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'NomGroupe.required' => 'Le nom du groupe est obligatoire.',
            'NomGroupe.string' => 'Le nom du groupe doit être une chaîne de caractères.',
            'DescGroupe.string' => 'La description doit être une chaîne de caractères.',
            'IdForm.required' => 'Veuillez sélectionner une formation.',
            'IdForm.integer' => 'La formation sélectionnée est invalide.',
            'IdForm.exists' => 'La formation sélectionnée n’existe pas.',
            'SessionInscription.required' => 'La session d’inscription est obligatoire.',
            'SessionInscription.regex' => 'La session d’inscription est invalide : choisissez un mois et une année.',
            'SessionFin.regex' => 'La session de fin est invalide : choisissez un mois et une année.',
        ];
    }

    /**
     * La session de fin ne précède pas la session de début, qu'elle soit envoyée ou déjà enregistrée.
     */
    private function sessionFinRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $start = $this->input('SessionInscription') ?? $this->route('group')->SessionInscription;

            if ($start !== null && $value < $start) {
                $fail('La session de fin doit être postérieure ou égale à la session de début.');
            }
        };
    }

    /**
     * La formation d'un groupe déjà utilisé ne change plus.
     */
    private function formationRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $group = $this->route('group');

            if ((int) $value === (int) $group->IdForm) {
                return;
            }

            if ($group->etudiants()->exists() || $group->professeurs()->exists()
                || $group->cours()->exists() || $group->evaluations()->exists()) {
                $fail('La formation d’un groupe qui a des étudiants, des professeurs, des cours ou des évaluations ne peut pas être changée.');
            }
        };
    }

    /**
     * La session se renseigne une seule fois, sans créer de conflit pour les membres actuels.
     */
    private function sessionRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $group = $this->route('group');

            if ($group->SessionInscription !== null) {
                if ($value !== $group->SessionInscription) {
                    $fail('La session d’inscription de ce groupe est déjà renseignée : elle ne peut plus être modifiée.');
                }

                return;
            }

            foreach ($group->etudiantsActuels()->get() as $student) {
                $conflict = $student->groupeEnConflit($value, $group->IdGroupe);

                if ($conflict !== null) {
                    $fail($student->messageDeConflit($conflict));

                    return;
                }
            }
        };
    }
}
