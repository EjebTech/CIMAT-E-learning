<?php

namespace App\Http\Requests;

use App\Models\Professeur;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
     * Dans l'espace professeur, le professeur est celui de l'URL.
     */
    protected function prepareForValidation(): void
    {
        $professeur = $this->route('professeur');

        if ($professeur instanceof Professeur) {
            $this->merge(['MatProf' => $professeur->MatProf]);

            if ($professeur->IdMod !== null) {
                $this->merge(['IdMod' => $professeur->IdMod]);
            }
        }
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
        $fileMaximumSize = 5120;

        $isTeacherCreatingPdf = $this->route('professeur') instanceof Professeur
            && $this->route('course') === null
            && $this->input('TypeCours') === 'pdf';

        return [
            'TitreCours' => ['required', 'string', 'max:255'],
            'DescCours' => ['nullable', 'string'],
            'TypeCours' => ['required', 'in:pdf,video'],
            'FichierCours' => [$isTeacherCreatingPdf ? 'required' : 'nullable', 'file', "mimes:{$fileTypes}", "max:{$fileMaximumSize}"],
            'UrlCours' => ['nullable', 'url', 'max:500'],
            'IdMod' => ['required', 'integer', 'exists:modules,IdMod'],
            'MatProf' => ['required', 'integer', 'exists:professeurs,MatProf'],
            'Groupes' => ['required', 'array', 'min:1'],
            'Groupes.*' => ['integer', Rule::exists('groupe_professeur', 'IdGroupe')->where('MatProf', $this->input('MatProf'))],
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
            'FichierCours.required' => 'Veuillez sélectionner le fichier PDF du cours.',
            'FichierCours.uploaded' => 'Le fichier n’a pas pu être envoyé : il dépasse la taille maximale acceptée par le serveur ('.ini_get('upload_max_filesize').').',
            'FichierCours.file' => 'Le fichier du cours doit être un fichier valide.',
            'FichierCours.mimes' => 'Le fichier doit correspondre au type du cours.',
            'FichierCours.max' => $this->input('TypeCours') === 'pdf'
                ? 'Le fichier PDF ne peut pas dépasser 5 Mo.'
                : 'Le fichier vidéo ne peut pas dépasser 5 Mo.',
            'UrlCours.url' => 'L’URL du cours doit être une adresse valide.',
            'UrlCours.max' => 'L’URL du cours ne peut pas dépasser 500 caractères.',
            'IdMod.required' => 'Veuillez sélectionner un module.',
            'IdMod.integer' => 'Le module sélectionné est invalide.',
            'IdMod.exists' => 'Le module sélectionné n’existe pas.',
            'MatProf.required' => 'Veuillez sélectionner un professeur.',
            'MatProf.integer' => 'Le professeur sélectionné est invalide.',
            'MatProf.exists' => 'Le professeur sélectionné n’existe pas.',
            'Groupes.required' => 'Veuillez choisir au moins un groupe.',
            'Groupes.array' => 'Veuillez choisir au moins un groupe.',
            'Groupes.min' => 'Veuillez choisir au moins un groupe.',
            'Groupes.*.integer' => 'Un des groupes ne fait pas partie des groupes de ce professeur.',
            'Groupes.*.exists' => 'Un des groupes ne fait pas partie des groupes de ce professeur.',
        ];
    }
}
