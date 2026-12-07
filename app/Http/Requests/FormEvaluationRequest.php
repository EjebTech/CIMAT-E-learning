<?php

namespace App\Http\Requests;

use App\Models\Professeur;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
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
            'NoteMaxEval' => ['nullable', 'numeric', 'min:0'],
            'Instructions' => ['nullable', 'string'],
            'FichierEval' => ['nullable', 'file', 'mimes:pdf,doc,docx,ppt,pptx,txt,zip', 'max:5120'],
            'IdCours' => ['required', 'integer', $this->courseRule()],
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
            'NoteMaxEval.numeric' => 'La note maximale doit être un nombre.',
            'NoteMaxEval.min' => 'La note maximale ne peut pas être négative.',
            'Instructions.string' => 'Les instructions doivent être une chaîne de caractères.',
            'FichierEval.uploaded' => 'Le fichier n’a pas pu être envoyé : il dépasse la taille maximale acceptée par le serveur ('.ini_get('upload_max_filesize').').',
            'FichierEval.file' => 'Le fichier de l’évaluation doit être un fichier valide.',
            'FichierEval.mimes' => 'Le fichier de l’évaluation doit être un document pris en charge.',
            'FichierEval.max' => 'Le fichier de l’évaluation ne peut pas dépasser 5 Mo.',
            'IdCours.required' => 'Veuillez sélectionner un cours.',
            'IdCours.integer' => 'Le cours sélectionné est invalide.',
            'IdCours.exists' => 'Le cours sélectionné n’existe pas.',
            'MatProf.required' => 'Veuillez sélectionner un professeur.',
            'MatProf.integer' => 'Le professeur sélectionné est invalide.',
            'IdGroupe.required' => 'Veuillez sélectionner le groupe concerné par le devoir.',
            'IdGroupe.integer' => 'Le groupe sélectionné est invalide.',
            'IdGroupe.exists' => 'Le groupe sélectionné n’existe pas ou ne fait pas partie de vos groupes.',
            'MatProf.exists' => 'Le professeur sélectionné n’existe pas.',
        ];
    }

    /**
     * Un professeur ne peut rattacher un devoir qu'à l'un de ses cours.
     */
    private function courseRule(): mixed
    {
        $professeur = $this->route('professeur');

        if ($professeur instanceof Professeur) {
            return Rule::exists('cours', 'IdCours')->where('MatProf', $professeur->MatProf);
        }

        return 'exists:cours,IdCours';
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
