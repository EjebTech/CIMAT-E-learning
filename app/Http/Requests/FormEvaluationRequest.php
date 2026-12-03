<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class FormEvaluationRequest extends FormRequest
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
        return [
            'TitreEval' => ['required', 'string', 'max:255'],
            'TypeEval' => ['required', 'string'],
            'NoteMaxEval' => ['nullable', 'numeric', 'min:0'],
            'Instructions' => ['nullable', 'string'],
            'FichierEval' => ['nullable', 'file', 'mimes:pdf,doc,docx,ppt,pptx,txt,zip', 'max:10240'],
            'IdCours' => ['required', 'integer', 'exists:cours,IdCours'],
            'MatProf' => ['required', 'integer', 'exists:professeurs,MatProf'],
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
            'FichierEval.file' => 'Le fichier de l’évaluation doit être un fichier valide.',
            'FichierEval.mimes' => 'Le fichier de l’évaluation doit être un document pris en charge.',
            'FichierEval.max' => 'Le fichier de l’évaluation ne peut pas dépasser 10 Mo.',
            'IdCours.required' => 'Veuillez sélectionner un cours.',
            'IdCours.integer' => 'Le cours sélectionné est invalide.',
            'IdCours.exists' => 'Le cours sélectionné n’existe pas.',
            'MatProf.required' => 'Veuillez sélectionner un professeur.',
            'MatProf.integer' => 'Le professeur sélectionné est invalide.',
            'MatProf.exists' => 'Le professeur sélectionné n’existe pas.',
        ];
    }
}
