<?php

namespace App\Http\Requests;

use App\Models\Professeur;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class FormEvaluationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Dans l'espace professeur, le professeur est celui de l'URL.
     */
    protected function prepareForValidation(): void
    {
        $professeur = $this->route('professeur');

        if ($professeur instanceof Professeur) {
            $this->merge(['MatProf' => $professeur->MatProf]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'TitreEval' => ['required', 'string', 'max:255'],
            'TypeEval' => ['required', 'string'],
            'Instructions' => ['nullable', 'string'],
            'FichierEval' => ['nullable', 'file', 'mimes:pdf,doc,docx,ppt,pptx,txt,zip', 'max:5120'],
            'FichierCorrection' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
            'SupprimerFichierCorrection' => ['nullable', 'boolean'],
            'IdMod' => ['bail', 'required', 'integer', 'exists:modules,IdMod', $this->assignmentRule()],
            'MatProf' => ['required', 'integer', 'exists:professeurs,MatProf'],
            'IdGroupe' => ['required', 'integer', $this->groupRule()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'TitreEval.required' => 'Le titre de l’évaluation est obligatoire.',
            'TitreEval.string' => 'Le titre de l’évaluation doit être une chaîne de caractères.',
            'TitreEval.max' => 'Le titre de l’évaluation ne peut pas dépasser 255 caractères.',
            'TypeEval.required' => 'Le type de l’évaluation est obligatoire.',
            'TypeEval.string' => 'Le type de l’évaluation doit être une chaîne de caractères.',
            'Instructions.string' => 'Les instructions doivent être une chaîne de caractères.',
            'FichierEval.uploaded' => 'Le fichier n’a pas pu être envoyé : il dépasse la taille maximale acceptée par le serveur ('.ini_get('upload_max_filesize').').',
            'FichierEval.file' => 'Le fichier de l’évaluation doit être un fichier valide.',
            'FichierEval.mimes' => 'Le fichier de l’évaluation doit être un document pris en charge.',
            'FichierEval.max' => 'Le fichier de l’évaluation ne peut pas dépasser 5 Mo.',
            'FichierCorrection.uploaded' => 'Le fichier de correction n’a pas pu être envoyé : il dépasse la taille maximale acceptée par le serveur ('.ini_get('upload_max_filesize').').',
            'FichierCorrection.file' => 'Le fichier de correction doit être un fichier valide.',
            'FichierCorrection.mimes' => 'Le fichier de correction doit être un document PDF ou Word.',
            'FichierCorrection.max' => 'Le fichier de correction ne peut pas dépasser 5 Mo.',
            'SupprimerFichierCorrection.boolean' => 'La demande de retrait du fichier de correction est invalide.',
            'IdMod.required' => 'Veuillez sélectionner un module.',
            'IdMod.integer' => 'Le module sélectionné est invalide.',
            'IdMod.exists' => 'Le module sélectionné n’existe pas.',
            'MatProf.required' => 'Veuillez sélectionner un professeur.',
            'MatProf.integer' => 'Le professeur sélectionné est invalide.',
            'IdGroupe.required' => 'Veuillez sélectionner le groupe concerné par le devoir.',
            'IdGroupe.integer' => 'Le groupe sélectionné est invalide.',
            'IdGroupe.exists' => 'Le groupe sélectionné n’existe pas ou ne fait pas partie de vos groupes.',
            'MatProf.exists' => 'Le professeur sélectionné n’existe pas.',
        ];
    }

    /**
     * Le professeur doit être affecté au module choisi dans le groupe choisi.
     */
    private function assignmentRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $isAssigned = DB::table('groupe_professeur')
                ->where('IdGroupe', $this->integer('IdGroupe'))
                ->where('IdMod', (int) $value)
                ->where('MatProf', $this->integer('MatProf'))
                ->exists();

            if (! $isAssigned) {
                $fail("Ce professeur n'est pas affecté à ce module dans ce groupe.");
            }
        };
    }

    /**
     * Un professeur ne peut choisir que parmi ses propres groupes.
     */
    private function groupRule(): mixed
    {
        $professeur = $this->route('professeur');

        if ($professeur instanceof Professeur) {
            return Rule::exists('groupe_professeur', 'IdGroupe')->where('MatProf', $professeur->MatProf);
        }

        return 'exists:groupes,IdGroupe';
    }
}
