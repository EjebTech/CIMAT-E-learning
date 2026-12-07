<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class FormRenduRequest extends FormRequest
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
            'FichierRendu' => ['required', 'file', 'mimes:pdf,doc,docx,ppt,pptx,txt,zip,jpg,jpeg,png', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'FichierRendu.required' => 'Veuillez sélectionner le fichier de votre travail.',
            'FichierRendu.uploaded' => 'Le fichier n’a pas pu être envoyé : il dépasse la taille maximale acceptée par le serveur ('.ini_get('upload_max_filesize').').',
            'FichierRendu.file' => 'Le travail doit être un fichier valide.',
            'FichierRendu.mimes' => 'Formats acceptés : PDF, Word, PowerPoint, TXT, ZIP, JPG ou PNG.',
            'FichierRendu.max' => 'Le fichier ne peut pas dépasser 5 Mo.',
        ];
    }
}
