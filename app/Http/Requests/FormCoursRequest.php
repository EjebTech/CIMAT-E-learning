<?php

namespace App\Http\Requests;

use App\Models\Groupe;
use App\Models\Professeur;
use Closure;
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

        $isTeacherCreating = $this->route('professeur') instanceof Professeur
            && $this->route('course') === null;

        return [
            'TitreCours' => ['required', 'string', 'max:255'],
            'DescCours' => ['nullable', 'string'],
            'TypeCours' => ['required', 'in:pdf,video'],
            'FichierCours' => [$isTeacherCreatingPdf ? 'required' : 'nullable', 'file', "mimes:{$fileTypes}", "max:{$fileMaximumSize}"],
            'UrlCours' => ['nullable', 'url', 'max:500'],
            'MatProf' => ['bail', 'required', 'integer', 'exists:professeurs,MatProf', $this->specialtyRule()],
            'Groupes' => ['required', 'array', 'min:1'],
            'Groupes.*' => ['integer', Rule::exists('groupe_professeur', 'IdGroupe')
                ->where('MatProf', $this->input('MatProf'))
                ->where('IdMod', $this->courseTeacher()?->IdMod ?? 0), $this->activeGroupRule(), ...($isTeacherCreating ? [$this->currentGroupRule()] : [])],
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

    /**
     * Données validées du cours, complétées par le module, toujours celui du professeur.
     *
     * @return array<string, mixed>
     */
    public function donneesDuCours(): array
    {
        return [...$this->validated(), 'IdMod' => $this->courseTeacher()->IdMod];
    }

    private function courseTeacher(): ?Professeur
    {
        return Professeur::find($this->integer('MatProf'));
    }

    /**
     * Aucun cours ne peut être envoyé à un groupe terminé ni à un groupe que son formateur a terminé.
     */
    private function activeGroupRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $group = Groupe::query()->find($value);

            if ($group?->estTermine()) {
                $fail(Groupe::MESSAGE_TERMINE);
            } elseif ($group?->professeurATermine($this->integer('MatProf'))) {
                $fail($this->route('professeur') instanceof Professeur ? Groupe::MESSAGE_PROFESSEUR_TERMINE : Groupe::MESSAGE_MODULE_CLOTURE);
            }
        };
    }

    /**
     * Un professeur ne crée un cours que pour des groupes de la session en cours.
     */
    private function currentGroupRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! Groupe::query()->enCours()->whereKey($value)->exists()) {
                $fail('Ce groupe n’est pas un groupe de la session en cours.');
            }
        };
    }

    private function specialtyRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if ($this->courseTeacher()?->IdMod === null) {
                $fail('Ce professeur n\'a pas de module associé. Renseignez sa spécialité avant de créer un cours.');
            }
        };
    }
}
