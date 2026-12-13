<?php

namespace App\Http\Requests;

use App\Models\Etudiant;
use App\Models\Groupe;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class FormDeplacementEtudiantRequest extends FormRequest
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
            'IdGroupeCible' => [
                'bail',
                'required',
                'integer',
                Rule::notIn([$group->IdGroupe]),
                Rule::exists('groupes', 'IdGroupe')->where('IdForm', $group->IdForm),
            ],
        ];
    }

    /**
     * Vérifie que l'étudiant quitte bien son groupe actuel et n'est pas déjà dans le groupe cible.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var Groupe $group */
                $group = $this->route('group');
                /** @var Etudiant $student */
                $student = $this->route('student');

                if (! $group->etudiantsActuels()->whereKey($student->MatEtud)->exists()) {
                    $validator->errors()->add('etudiant', 'Cet étudiant n’est pas membre actuel de ce groupe.');
                }

                if (
                    ! $validator->errors()->has('IdGroupeCible')
                    && $student->groupesActuels()->whereKey($this->integer('IdGroupeCible'))->exists()
                ) {
                    $validator->errors()->add('IdGroupeCible', 'Cet étudiant fait déjà partie du groupe cible.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'IdGroupeCible.required' => 'Veuillez choisir le groupe de destination.',
            'IdGroupeCible.integer' => 'Le groupe de destination est invalide.',
            'IdGroupeCible.not_in' => 'Le groupe de destination doit être différent du groupe actuel.',
            'IdGroupeCible.exists' => 'Le groupe de destination n’existe pas ou n’appartient pas à la même formation.',
        ];
    }
}
