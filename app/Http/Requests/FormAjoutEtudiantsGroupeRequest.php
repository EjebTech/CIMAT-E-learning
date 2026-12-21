<?php

namespace App\Http\Requests;

use App\Models\Etudiant;
use App\Models\Groupe;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FormAjoutEtudiantsGroupeRequest extends FormRequest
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
        /** @var Groupe $group */
        $group = $this->route('group');

        $allStudents = $this->boolean('AutresFormations');

        return [
            'AutresFormations' => ['nullable', 'boolean'],
            'Etudiants' => ['required', 'array', 'min:1'],
            'Etudiants.*' => [
                'bail',
                'integer',
                'distinct',
                Rule::exists('etudiants', 'id')->where(function ($query) use ($group, $allStudents): void {
                    if (! $allStudents) {
                        $query->where('formation_id', $group->IdForm);
                    }
                }),
                function (string $attribute, mixed $value, Closure $fail) use ($group): void {
                    $student = Etudiant::find($value);

                    if ($student !== null && ! $student->estDansValidite()) {
                        $fail($student->messageValidite());

                        return;
                    }

                    if ($student?->aReussiFormation($group->IdForm)) {
                        $fail($student->messageDejaReussi());

                        return;
                    }

                    if ($student?->aEchoueSession($group->IdForm, $group->SessionInscription)) {
                        $fail($student->messageEchecSession($group->SessionInscription));

                        return;
                    }

                    $conflict = $student?->groupeEnConflit($group->SessionInscription);

                    if ($conflict !== null) {
                        $fail($student->messageDeConflit($conflict));

                        return;
                    }

                    $current = $student?->groupesActifs()->first();

                    if ($current !== null) {
                        $fail($student->messageDejaAffecte($current));
                    }
                },
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'AutresFormations.boolean' => 'La demande d’affichage des autres étudiants est invalide.',
            'Etudiants.required' => 'Veuillez sélectionner au moins un étudiant.',
            'Etudiants.array' => 'La sélection des étudiants est invalide.',
            'Etudiants.min' => 'Veuillez sélectionner au moins un étudiant.',
            'Etudiants.*.integer' => 'Un étudiant sélectionné est invalide.',
            'Etudiants.*.distinct' => 'Un étudiant est sélectionné plusieurs fois.',
            'Etudiants.*.exists' => $this->boolean('AutresFormations')
                ? 'Un étudiant sélectionné n’existe pas.'
                : 'Un étudiant sélectionné n’est pas inscrit à la formation de ce groupe.',
        ];
    }
}
