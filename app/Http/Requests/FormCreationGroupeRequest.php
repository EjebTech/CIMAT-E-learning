<?php

namespace App\Http\Requests;

use App\Models\Etudiant;
use App\Models\Formation;
use App\Models\Professeur;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class FormCreationGroupeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Assemble la session au format « YYYY-MM » et écarte les listes de professeurs laissées vides.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'SessionInscription' => $this->input('SessionAnnee').'-'.$this->input('SessionMois'),
            'SessionFin' => $this->input('SessionFinAnnee').'-'.$this->input('SessionFinMois'),
        ]);

        if (is_array($this->input('Professeurs'))) {
            $this->merge([
                'Professeurs' => array_filter($this->input('Professeurs'), fn (mixed $id): bool => filled($id)),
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
            'NomGroupe' => ['required', 'string', 'max:255'],
            'DescGroupe' => ['nullable', 'string'],
            'IdForm' => ['required', 'integer', 'exists:formations,IdForm'],
            'SessionInscription' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'SessionFin' => [
                'required',
                'regex:/^\d{4}-(0[1-9]|1[0-2])$/',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $start = $this->input('SessionInscription');

                    if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $start) && $value < $start) {
                        $fail('La session de fin doit être postérieure ou égale à la session de début.');
                    }
                },
            ],
            'Etudiants' => ['required', 'array', 'min:1'],
            'Etudiants.*' => [
                'bail',
                'integer',
                'distinct',
                Rule::exists('etudiants', 'id')->where('formation_id', $this->input('IdForm')),
                function (string $attribute, mixed $value, Closure $fail): void {
                    $student = Etudiant::find($value);

                    if ($student !== null && ! $student->estDansValidite()) {
                        $fail($student->messageValidite());

                        return;
                    }

                    if ($student?->aReussiFormation($this->integer('IdForm'))) {
                        $fail($student->messageDejaReussi());

                        return;
                    }

                    if ($student?->aEchoueSession($this->integer('IdForm'), $this->input('SessionInscription'))) {
                        $fail($student->messageEchecSession($this->input('SessionInscription')));

                        return;
                    }

                    $conflict = $student?->groupeEnConflit($this->input('SessionInscription'));

                    if ($conflict !== null) {
                        $fail($student->messageDeConflit($conflict));
                    }
                },
            ],
            'Professeurs' => ['nullable', 'array'],
            'Professeurs.*' => ['integer', 'distinct', 'exists:professeurs,MatProf'],
        ];
    }

    /**
     * Vérifie que chaque module de la formation, et lui seul, a un professeur.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['IdForm', 'Professeurs'])) {
                    return;
                }

                $modules = Formation::findOrFail($this->integer('IdForm'))->modules;
                $teachers = $this->input('Professeurs', []);

                foreach ($modules as $module) {
                    $field = "Professeurs.{$module->IdMod}";

                    if (! isset($teachers[$module->IdMod])) {
                        $validator->errors()->add($field, "Veuillez choisir un professeur pour le module « {$module->NomMod} ».");
                    } elseif (
                        ! $validator->errors()->has($field)
                        && ! Professeur::query()->whereKey($teachers[$module->IdMod])->where('IdMod', $module->IdMod)->exists()
                    ) {
                        $validator->errors()->add($field, "Le professeur choisi pour le module « {$module->NomMod} » n’a pas ce module pour spécialité.");
                    }
                }

                if (array_diff(array_keys($teachers), $modules->modelKeys()) !== []) {
                    $validator->errors()->add('Professeurs', 'Un des modules envoyés ne fait pas partie de la formation.');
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
            'NomGroupe.required' => 'Le nom du groupe est obligatoire.',
            'NomGroupe.string' => 'Le nom du groupe doit être une chaîne de caractères.',
            'NomGroupe.max' => 'Le nom du groupe ne peut pas dépasser 255 caractères.',
            'DescGroupe.string' => 'La description doit être une chaîne de caractères.',
            'IdForm.required' => 'Veuillez sélectionner une formation.',
            'IdForm.integer' => 'La formation sélectionnée est invalide.',
            'IdForm.exists' => 'La formation sélectionnée n’existe pas.',
            'SessionInscription.required' => 'La session d’inscription est obligatoire.',
            'SessionInscription.regex' => 'La session d’inscription est invalide : choisissez un mois et une année.',
            'SessionFin.required' => 'La session de fin est obligatoire.',
            'SessionFin.regex' => 'La session de fin est invalide : choisissez un mois et une année.',
            'Etudiants.required' => 'Veuillez sélectionner au moins un étudiant.',
            'Etudiants.array' => 'La sélection des étudiants est invalide.',
            'Etudiants.min' => 'Veuillez sélectionner au moins un étudiant.',
            'Etudiants.*.integer' => 'Un étudiant sélectionné est invalide.',
            'Etudiants.*.distinct' => 'Un étudiant est sélectionné plusieurs fois.',
            'Etudiants.*.exists' => 'Un étudiant sélectionné n’est pas inscrit à cette formation.',
            'Professeurs.array' => 'La sélection des professeurs est invalide.',
            'Professeurs.*.integer' => 'Un professeur sélectionné est invalide.',
            'Professeurs.*.distinct' => 'Un même professeur ne peut pas être choisi pour deux modules.',
            'Professeurs.*.exists' => 'Un professeur sélectionné n’existe pas.',
        ];
    }
}
