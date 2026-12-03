<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class FormCoursRequest extends FormRequest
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
        $fileTypes = $this->input('TypeCours') === 'pdf'
            ? 'pdf'
            : 'mp4,webm,ogg,avi,mov';
        $fileMaximumSize = $this->input('TypeCours') === 'pdf' ? 20480 : 512000;

        return [
            'TitreCours' => ['required', 'string', 'max:255'],
            'DescCours' => ['nullable', 'string'],
            'TypeCours' => ['required', 'in:pdf,video'],
            'FichierCours' => ['nullable', 'file', "mimes:{$fileTypes}", "max:{$fileMaximumSize}"],
            'UrlCours' => ['nullable', 'url', 'max:500'],
            'IdMod' => ['required', 'integer', 'exists:modules,IdMod'],
            'MatProf' => ['required', 'integer', 'exists:professeurs,MatProf'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'TitreCours.required' => 'Le titre du cours est obligatoire.',
            'TitreCours.string' => 'Le titre du cours doit être une chaîne de caractères.',
            'TitreCours.max' => 'Le titre du cours ne peut pas dépasser 255 caractères.',
            'TypeCours.required' => 'Le type du cours est obligatoire.',
            'TypeCours.in' => 'Le type du cours doit être PDF ou vidéo.',
            'DescCours.string' => 'La description du cours doit être une chaîne de caractères.',
            'FichierCours.file' => 'Le fichier du cours doit être un fichier valide.',
            'FichierCours.mimes' => 'Le fichier doit correspondre au type du cours.',
            'FichierCours.max' => $this->input('TypeCours') === 'pdf'
                ? 'Le fichier PDF ne peut pas dépasser 20 Mo.'
                : 'Le fichier vidéo ne peut pas dépasser 500 Mo.',
            'UrlCours.url' => 'L’URL du cours doit être une adresse valide.',
            'UrlCours.max' => 'L’URL du cours ne peut pas dépasser 500 caractères.',
            'IdMod.required' => 'Veuillez sélectionner un module.',
            'IdMod.integer' => 'Le module sélectionné est invalide.',
            'IdMod.exists' => 'Le module sélectionné n’existe pas.',
            'MatProf.required' => 'Veuillez sélectionner un professeur.',
            'MatProf.integer' => 'Le professeur sélectionné est invalide.',
            'MatProf.exists' => 'Le professeur sélectionné n’existe pas.',
        ];
    }
}
