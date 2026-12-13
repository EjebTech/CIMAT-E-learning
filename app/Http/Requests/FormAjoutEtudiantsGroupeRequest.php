<?php

namespace App\Http\Requests;

use App\Models\Groupe;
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

        return [
            'Etudiants' => ['required', 'array', 'min:1'],
            'Etudiants.*' => [
                'bail',
                'integer',
                'distinct',
                Rule::exists('etudiants', 'MatEtud')->where(function ($query) use ($group): void {
                    $query->where('IdForm', $group->IdForm);

                    if ($group->SessionInscription !== null) {
                        $query->where('SessionInscription', $group->SessionInscription);
                    }
                }),
                Rule::unique('etudiant_groupe', 'MatEtud')->whereNull('DateFin'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'Etudiants.required' => 'Veuillez sélectionner au moins un étudiant.',
            'Etudiants.array' => 'La sélection des étudiants est invalide.',
            'Etudiants.min' => 'Veuillez sélectionner au moins un étudiant.',
            'Etudiants.*.integer' => 'Un étudiant sélectionné est invalide.',
            'Etudiants.*.distinct' => 'Un étudiant est sélectionné plusieurs fois.',
            'Etudiants.*.exists' => 'Un étudiant sélectionné n’est pas inscrit à la formation et à la session de ce groupe.',
            'Etudiants.*.unique' => 'Un étudiant sélectionné fait déjà partie d’un groupe.',
        ];
    }
}
