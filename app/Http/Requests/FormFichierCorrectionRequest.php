<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class FormFichierCorrectionRequest extends FormRequest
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
            'FichierCorrection' => ['required', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'FichierCorrection.required' => 'Veuillez choisir un fichier de correction.',
            'FichierCorrection.uploaded' => 'Le fichier de correction n’a pas pu être envoyé : il dépasse la taille maximale acceptée par le serveur ('.ini_get('upload_max_filesize').').',
            'FichierCorrection.file' => 'Le fichier de correction doit être un fichier valide.',
            'FichierCorrection.mimes' => 'Le fichier de correction doit être un document PDF ou Word.',
            'FichierCorrection.max' => 'Le fichier de correction ne peut pas dépasser 5 Mo.',
        ];
    }
}
