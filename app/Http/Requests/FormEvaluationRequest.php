<?php

namespace App\Http\Requests;

use App\Models\Evaluation;
use App\Models\Groupe;
use App\Models\Professeur;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class FormEvaluationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Dans l'espace formateur, le professeur est celui de l'URL. Dans l'espace administrateur,
     * le module se déduit du professeur et de son groupe.
     */
    protected function prepareForValidation(): void
    {
        $professeur = $this->route('professeur');

        if ($professeur instanceof Professeur) {
            $this->merge(['MatProf' => $professeur->MatProf]);

            return;
        }

        $this->merge(['IdMod' => DB::table('groupe_professeur')
            ->where('IdGroupe', $this->integer('IdGroupe'))
            ->where('MatProf', $this->integer('MatProf'))
            ->value('IdMod')]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isTeacherSpace = $this->route('professeur') instanceof Professeur;
        $isCreating = $this->route('evaluation') === null && $this->route('exercise') === null;
        $isTeacherCreating = $isTeacherSpace && $isCreating;

        return [
            'TitreEval' => ['required', 'string', 'max:255'],
            'TypeEval' => ['required', 'string', 'in:exercice,devoir'],
            'Instructions' => ['nullable', 'string'],
            'DateEcheance' => $this->deadlineRules($isCreating),
            'FichierEval' => ['nullable', 'file', 'mimes:pdf,doc,docx,ppt,pptx,txt,zip', 'max:5120'],
            // Le corrigé ne se joint qu'après la création : à la création il est ignoré.
            'FichierCorrection' => $isCreating ? ['exclude'] : ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
            'SupprimerFichierCorrection' => $isCreating ? ['exclude'] : ['nullable', 'boolean'],
            'IdMod' => $isTeacherSpace
                ? ['bail', 'required', 'integer', 'exists:modules,IdMod', $this->assignmentRule()]
                : ['nullable', 'integer'],
            'MatProf' => ['bail', 'required', 'integer', 'exists:professeurs,MatProf', ...($isTeacherSpace ? [] : [$this->moduleInGroupRule()])],
            'IdGroupe' => ['required', 'integer', $this->groupRule(), $this->activeGroupRule(), ...($isTeacherCreating ? [$this->currentGroupRule()] : [])],
        ];
    }

    /**
     * Dès qu'un travail est rendu, l'évaluation reste dans son groupe et son module.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $evaluation = $this->route('evaluation') ?? $this->route('exercise');

                if ($evaluation instanceof Evaluation && $message = $evaluation->messageDeBlocage($this->route('professeur') instanceof Professeur)) {
                    $validator->errors()->add('IdGroupe', $message);
                }

                if (! $evaluation instanceof Evaluation || ! $evaluation->rendus()->exists()) {
                    return;
                }

                foreach (['IdGroupe' => 'le groupe', 'IdMod' => 'le module'] as $field => $label) {
                    if ($evaluation->{$field} !== null && $this->input($field) !== null && $this->integer($field) !== (int) $evaluation->{$field}) {
                        $validator->errors()->add($field, "Des travaux ont déjà été rendus : {$label} de cette évaluation ne peut plus changer.");
                    }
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
            'TitreEval.required' => 'Le titre de l’évaluation est obligatoire.',
            'TitreEval.string' => 'Le titre de l’évaluation doit être une chaîne de caractères.',
            'TitreEval.max' => 'Le titre de l’évaluation ne peut pas dépasser 255 caractères.',
            'TypeEval.required' => 'Le type de l’évaluation est obligatoire.',
            'TypeEval.string' => 'Le type de l’évaluation doit être une chaîne de caractères.',
            'TypeEval.in' => 'Le type de l’évaluation doit être « exercice » ou « devoir ».',
            'DateEcheance.required' => 'La date d\'échéance est obligatoire.',
            'DateEcheance.date' => 'La date d\'échéance est invalide.',
            'DateEcheance.after' => 'La date d\'échéance doit être postérieure à maintenant.',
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
     * À la création l'échéance est obligatoire et future. À la modification, une évaluation qui en a déjà une
     * la garde (le champ ne peut pas être vidé) mais n'a pas besoin qu'elle soit encore à venir.
     *
     * @return array<int, mixed>
     */
    private function deadlineRules(bool $isCreating): array
    {
        if ($isCreating) {
            return ['required', 'date', 'after:now'];
        }

        $evaluation = $this->route('evaluation') ?? $this->route('exercise');

        return [Rule::requiredIf($evaluation instanceof Evaluation && $evaluation->DateEcheance !== null), 'nullable', 'date'];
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
     * Le professeur choisi doit enseigner un module dans le groupe choisi.
     */
    private function moduleInGroupRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if ($this->input('IdMod') === null) {
                $fail('Ce professeur n’est affecté à aucun module dans ce groupe.');
            }
        };
    }

    /**
     * Aucune évaluation ne peut être créée ni déplacée dans un groupe terminé ni dans un module clôturé.
     */
    private function activeGroupRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $group = Groupe::query()->find($value);

            if ($group?->estTermine()) {
                $fail(Groupe::MESSAGE_TERMINE);
            } elseif ($group?->moduleCloture($this->filled('IdMod') ? $this->integer('IdMod') : null)) {
                $fail($this->route('professeur') instanceof Professeur ? Groupe::MESSAGE_PROFESSEUR_TERMINE : Groupe::MESSAGE_MODULE_CLOTURE);
            }
        };
    }

    /**
     * Un professeur ne crée une évaluation que pour un groupe de la session en cours.
     */
    private function currentGroupRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! Groupe::query()->enCours()->whereKey($value)->exists()) {
                $fail('Ce groupe n’est pas un groupe de la session en cours.');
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
