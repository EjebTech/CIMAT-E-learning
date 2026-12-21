<?php

namespace App\Http\Controllers;

use App\Http\Requests\FormAdministrateurRequest;
use App\Http\Requests\FormAjoutEtudiantsGroupeRequest;
use App\Http\Requests\FormCorrectionRequest;
use App\Http\Requests\FormCoursRequest;
use App\Http\Requests\FormCreationGroupeRequest;
use App\Http\Requests\FormDeplacementEtudiantRequest;
use App\Http\Requests\FormEtudiantRequest;
use App\Http\Requests\FormEvaluationRequest;
use App\Http\Requests\FormFormationRequest;
use App\Http\Requests\FormGroupeRequest;
use App\Http\Requests\FormModuleRequest;
use App\Http\Requests\FormProfesseurModuleRequest;
use App\Http\Requests\FormProfesseurRequest;
use App\Models\Administrateur;
use App\Models\Correction;
use App\Models\Cours;
use App\Models\Etudiant;
use App\Models\Evaluation;
use App\Models\Formation;
use App\Models\Groupe;
use App\Models\Module;
use App\Models\Professeur;
use App\Models\Rendu;
use App\Services\MoyenneEtudiant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminController extends Controller
{
    // Dashboard
    public function DashboardAdmin(): View
    {
        $total_etudiants = Etudiant::count();
        $total_professeurs = Professeur::count();
        $total_cours = Cours::count();
        $total_formations = Formation::count();
        $total_evaluations = Evaluation::count();
        $professeurs = Professeur::query()->with(['groupes', 'specialite'])->get();
        $etudiants = Etudiant::query()
            ->latest('created_at')
            ->latest('MatEtud')
            ->limit(5)
            ->get();

        return view(
            'Espace Administrateur.Dashboard.index',
            compact(
                'total_etudiants',
                'total_professeurs',
                'total_cours',
                'total_formations',
                'total_evaluations',
                'professeurs',
                'etudiants'
            )
        );
    }

    // Évaluations
    public function ListEvaluation(Request $request): View
    {
        $search = $this->searchTerm($request);
        $evaluations = Evaluation::query()->with(['module', 'professeur', 'groupe'])
            ->recherche($search, ['TitreEval'], [
                'module' => ['NomMod'],
                'groupe' => ['NomGroupe'],
                'professeur' => ['NomProf', 'PrenomProf'],
            ])
            ->orderByDesc('CodeEval')->paginate(10)->withQueryString();
        $groupes = Groupe::query()->with(['formation.modules', 'professeurs'])->orderBy('NomGroupe')->get();
        $evaluationChoices = $this->evaluationChoices($groupes);
        $total_evaluations = Evaluation::count();

        return view(
            'Espace Administrateur.Evaluation.Evaluation',
            compact('evaluations', 'groupes', 'evaluationChoices', 'total_evaluations', 'search')
        );
    }

    public function storeEvaluation(FormEvaluationRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('FichierEval')) {
            $data['FichierEval'] = $this->storePublicUpload($request->file('FichierEval'), 'evaluations');
        }

        Evaluation::create($data);

        return $this->toList('Administrateur.liste-evaluations')->with('success', "L’évaluation \"{$request->TitreEval}\" a été créée.");
    }

    public function updateEvaluation(FormEvaluationRequest $request, Evaluation $exercise): RedirectResponse
    {
        $data = $this->withCorrectionFile($request, $request->validated());
        $previousFile = $exercise->FichierEval;
        $previousCorrection = $exercise->FichierCorrection;

        if ($request->hasFile('FichierEval')) {
            $data['FichierEval'] = $this->storePublicUpload($request->file('FichierEval'), 'evaluations');
        }

        $exercise->update($data);

        if ($previousCorrection !== $exercise->FichierCorrection) {
            $this->deletePublicFile($previousCorrection);
        }

        if ($request->hasFile('FichierEval') && $previousFile && Storage::disk('public')->exists($previousFile)) {
            Storage::disk('public')->delete($previousFile);
        }

        return $this->toList('Administrateur.liste-evaluations')->with('success', "L’évaluation \"{$exercise->TitreEval}\" a été modifiée.");
    }

    public function destroyEvaluation(Evaluation $exercise): RedirectResponse
    {
        if ($message = $exercise->messageDeBlocage()) {
            return $this->toList('Administrateur.liste-evaluations')->with('error', $message);
        }

        if (Rendu::query()->where('CodeEval', $exercise->CodeEval)->exists()) {
            return $this->toList('Administrateur.liste-evaluations')
                ->with('error', 'Impossible de supprimer cette évaluation : des rendus y sont associés.');
        }

        if ($exercise->FichierEval && Storage::disk('public')->exists($exercise->FichierEval)) {
            Storage::disk('public')->delete($exercise->FichierEval);
        }

        $this->deletePublicFile($exercise->FichierCorrection);

        $title = $exercise->TitreEval;
        $exercise->delete();

        return $this->toList('Administrateur.liste-evaluations', keepPage: false)->with('success', "L’évaluation \"{$title}\" a été supprimée.");
    }

    public function InsertEvaluation(): RedirectResponse
    {
        return to_route('Administrateur.liste-evaluations');
    }

    public function ListCorrection()
    {
        $submissions = Rendu::query()
            ->with(['etudiant.groupesActuels', 'evaluation.module', 'evaluation.groupe', 'correction.professeur'])
            ->latest()
            ->get();

        return view('Espace Administrateur.Exercice.Correction', compact('submissions'));
    }

    public function storeCorrection(FormCorrectionRequest $request, Rendu $rendu): RedirectResponse
    {
        if ($message = $rendu->evaluation->messageDeBlocage()) {
            return to_route('Administrateur.liste-corrections')->with('error', $message);
        }

        try {
            Correction::updateOrCreate(
                ['CodeRendu' => $rendu->CodeRendu],
                [...$request->validated(), 'MatProf' => null, 'MatAdmin' => auth('admin')->id()]
            );
        } catch (UniqueConstraintViolationException) {
            return to_route('Administrateur.liste-corrections')->with('error', 'Ce rendu vient d’être corrigé. Rechargez la page avant de modifier la correction.');
        }

        return to_route('Administrateur.liste-corrections')->with('success', 'La correction a été enregistrée.');
    }

    public function InsertCorrection()
    {
        return $this->ListCorrection();
    }

    // Cours et formations
    public function Courses()
    {
        return view('Espace Administrateur.Formation et cours.Cours');
    }

    public function InsertCourses()
    {
        return view('Espace Administrateur.Formation et cours.Cours');
    }

    public function UpdateCourses()
    {
        return view('Espace Administrateur.Formation et cours.Cours');
    }

    // CRUD des cours
    public function indexCourse(Request $request): View
    {
        $search = $this->searchTerm($request);
        $filtre = in_array($request->query('filtre'), ['pdf', 'video'], true) ? $request->query('filtre') : null;
        $courses = Cours::query()->with(['module', 'professeur', 'groupes'])
            ->when($filtre, fn (Builder $query) => $query->where('TypeCours', $filtre))
            ->recherche($search, ['TitreCours'], ['module' => ['NomMod'], 'professeur' => ['NomProf', 'PrenomProf']])
            ->orderByDesc('IdCours')->paginate(15)->withQueryString();
        $professeurs = Professeur::query()->with(['groupes', 'specialite'])->get();
        $total_courses = Cours::count();
        $total_pdf = Cours::where('TypeCours', 'pdf')->count();
        $total_video = Cours::where('TypeCours', 'video')->count();

        return view(
            'Espace Administrateur.Formation et cours.Cours',
            compact('courses', 'professeurs', 'total_courses', 'total_pdf', 'total_video', 'search', 'filtre')
        );
    }

    public function storeCourse(FormCoursRequest $request): RedirectResponse
    {
        $data = $request->donneesDuCours();
        $groupIds = Arr::pull($data, 'Groupes');

        if ($request->hasFile('FichierCours')) {
            $directory = $data['TypeCours'] === 'pdf' ? 'courses/pdf' : 'courses/video';
            $data['FichierCours'] = $this->storePublicUpload($request->file('FichierCours'), $directory);
        }

        $course = Cours::create($data);
        $course->envoyerAuxGroupes($groupIds);

        return $this->toList('Administrateur.cours')->with('success', "Le cours \"{$request->TitreCours}\" a été ajouté avec succès.");
    }

    public function updateCourse(FormCoursRequest $request, Cours $course): RedirectResponse
    {
        if ($course->estLieAUnGroupeTermine(tousLesGroupes: true)) {
            return $this->toList('Administrateur.cours')->with('error', $course->messageDeBlocage());
        }

        $data = $request->donneesDuCours();
        $groupIds = Arr::pull($data, 'Groupes');
        $previousFile = $course->FichierCours;
        $hasNewFile = $request->hasFile('FichierCours');

        if ($hasNewFile) {
            $directory = $data['TypeCours'] === 'pdf' ? 'courses/pdf' : 'courses/video';
            $data['FichierCours'] = $this->storePublicUpload($request->file('FichierCours'), $directory);
        } elseif ($data['TypeCours'] === 'video' && $request->filled('UrlCours')) {
            $data['FichierCours'] = null;
        }

        $course->update($data);
        $course->envoyerAuxGroupes($groupIds);

        if (
            $previousFile
            && ($hasNewFile || $course->FichierCours === null)
            && Storage::disk('public')->exists($previousFile)
        ) {
            Storage::disk('public')->delete($previousFile);
        }

        return $this->toList('Administrateur.cours')->with('success', "Le cours \"{$course->TitreCours}\" a été modifié avec succès.");
    }

    public function destroyCourse(Cours $course): RedirectResponse
    {
        if ($course->estLieAUnGroupeTermine()) {
            return $this->toList('Administrateur.cours')->with('error', $course->messageDeBlocage());
        }

        if ($course->FichierCours && Storage::disk('public')->exists($course->FichierCours)) {
            Storage::disk('public')->delete($course->FichierCours);
        }

        $title = $course->TitreCours;
        $course->groupes()->detach();
        $course->delete();

        return $this->toList('Administrateur.cours', keepPage: false)->with('success', "Le cours \"{$title}\" a été supprimé avec succès.");
    }

    public function Programs()
    {
        return view('Espace Administrateur.Formation et cours.Formation');
    }

    public function InsertPrograms()
    {
        return view('Espace Administrateur.Formation et cours.Formation');
    }

    public function UpdatePrograms()
    {
        return view('Espace Administrateur.Formation et cours.Formation');
    }

    // CRUD réel Formation
    public function indexFormation(Request $request): View
    {
        $search = $this->searchTerm($request);
        $formations = Formation::query()->with('modules')->recherche($search, ['NomForm'])
            ->orderByDesc('IdForm')->paginate(9)->withQueryString();
        $total_formations = Formation::count();
        $modules = Module::query()->orderBy('NomMod')->get();

        return view(
            'Espace Administrateur.Formation et cours.Formation',
            compact('formations', 'total_formations', 'modules', 'search')
        );
    }

    public function indexModules(Request $request): View
    {
        $search = $this->searchTerm($request);
        $modules = Module::query()->recherche($search, ['NomMod'])->orderByDesc('IdMod')->paginate(9)->withQueryString();
        $total_modules = Module::count();

        return view(
            'Espace Administrateur.Formation et cours.Module',
            compact('modules', 'total_modules', 'search')
        );
    }

    public function storeFormation(FormFormationRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $moduleIds = $data['Modules'];
        unset($data['Modules']);
        $formation = Formation::create($data);
        $formation->modules()->sync($moduleIds);

        return $this->toList('Administrateur.formations')->with('success', "La formation \"{$request->NomForm}\" a été créée avec succès.");
    }

    public function updateFormation(FormFormationRequest $request, Formation $formation): RedirectResponse
    {
        $data = $request->validated();
        $moduleIds = $data['Modules'];
        unset($data['Modules']);
        $formation->update($data);
        $formation->modules()->sync($moduleIds);

        return $this->toList('Administrateur.formations')->with('success', "La formation \"{$formation->NomForm}\" a été modifiée avec succès.");
    }

    public function destroyFormation(Formation $formation): RedirectResponse
    {
        if (
            Groupe::query()->where('IdForm', $formation->IdForm)->exists()
            || $formation->etudiants()->exists()
        ) {
            return $this->toList('Administrateur.formations')
                ->with('error', 'Impossible de supprimer cette formation : des groupes ou des étudiants y sont associés.');
        }

        $name = $formation->NomForm;
        $formation->modules()->detach();
        $formation->delete();

        return $this->toList('Administrateur.formations', keepPage: false)->with('success', "La formation \"{$name}\" a été supprimée avec succès.");
    }

    public function storeModule(FormModuleRequest $request): RedirectResponse
    {
        Module::create($request->validated());

        return $this->toList('Administrateur.modules')->with('success', 'Le module a été créé avec succès.');
    }

    public function updateModule(FormModuleRequest $request, Module $module): RedirectResponse
    {
        $module->update($request->validated());

        return $this->toList('Administrateur.modules')->with('success', 'Le module a été modifié avec succès.');
    }

    public function destroyModule(Module $module): RedirectResponse
    {
        if (
            Cours::query()->where('IdMod', $module->IdMod)->exists()
            || Evaluation::query()->where('IdMod', $module->IdMod)->exists()
            || DB::table('formation_module')->where('IdMod', $module->IdMod)->exists()
        ) {
            return $this->toList('Administrateur.modules')
                ->with('error', 'Impossible de supprimer ce module : des cours, des évaluations ou des formations y sont associés.');
        }

        if (
            Professeur::query()->where('IdMod', $module->IdMod)->exists()
            || DB::table('groupe_professeur')->where('IdMod', $module->IdMod)->exists()
        ) {
            return $this->toList('Administrateur.modules')
                ->with('error', 'Impossible de supprimer ce module : des professeurs l’ont pour spécialité ou l’enseignent dans un groupe.');
        }

        $module->delete();

        return $this->toList('Administrateur.modules', keepPage: false)->with('success', 'Le module a été supprimé avec succès.');
    }

    // Groupes
    public function Groups(Request $request)
    {
        $search = $this->searchTerm($request);
        $group_list = Groupe::query()->with(['formation.modules', 'professeurs'])->withCount(['etudiantsActuels', 'etudiants', 'professeurs', 'cours', 'evaluations'])
            // La session s'affiche en toutes lettres : « décembre » doit trouver « 2026-12 ».
            ->recherche($search, ['NomGroupe'], ['formation' => ['NomForm']], fn (Builder $query, string $word) => $query->orWhereIn(
                'SessionInscription',
                Groupe::sessionsCorrespondant($word)
            ))
            ->orderByDesc('IdGroupe')->paginate(6)->withQueryString();
        $total_group = Groupe::count();
        $formations = Formation::all();

        return view('Espace Administrateur.Groupe.liste_groupes', compact('group_list', 'total_group', 'formations', 'search'));
    }

    public function createGroup(): View
    {
        $formations = Formation::query()->with('modules')->orderBy('NomForm')->get()
            ->map(fn (Formation $formation): array => [
                'IdForm' => $formation->IdForm,
                'NomForm' => $formation->NomForm,
                'modules' => $formation->modules->sortBy('NomMod')->pluck('IdMod')->values(),
            ]);
        // Tout étudiant sans groupe actuel peut être placé, quelle que soit sa date d'inscription.
        $etudiants = Etudiant::query()
            ->whereNotNull('IdForm')
            ->whereDoesntHave('groupesActifs')
            ->dansValidite()
            ->sansReussite()
            ->orderBy('NomEtud')
            ->orderBy('PrenomEtud')
            ->get(['MatEtud', 'NomEtud', 'PrenomEtud', 'IdForm', 'SessionInscription'])
            ->each(fn (Etudiant $student) => $student->setAttribute('SessionsEchouees', $student->groupes()
                ->where('groupes.IdForm', $student->IdForm)
                ->wherePivot('Resultat', 'echoue')
                ->pluck('groupes.SessionInscription')
                ->filter()
                ->unique()
                ->values()));
        $professeurs = Professeur::query()->orderBy('NomProf')->orderBy('PrenomProf')->get()
            ->map(fn (Professeur $professeur): array => [
                'MatProf' => $professeur->MatProf,
                'nom' => $professeur->nom_complet,
                'IdMod' => $professeur->IdMod,
            ]);
        $modules = Module::query()->pluck('NomMod', 'IdMod');
        $months = collect(range(1, 12))->mapWithKeys(fn (int $month): array => [
            sprintf('%02d', $month) => ucfirst(Carbon::create(2000, $month, 1)->locale('fr')->monthName),
        ]);
        $years = Groupe::anneesDeSession();
        $endYears = Groupe::anneesDeSession(2031);

        return view(
            'Espace Administrateur.Groupe.creer_groupe',
            compact('formations', 'etudiants', 'professeurs', 'modules', 'months', 'years', 'endYears')
        );
    }

    public function storeGroup(FormCreationGroupeRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $studentIds = $data['Etudiants'];
        $teacherIds = $data['Professeurs'] ?? [];
        unset($data['Etudiants'], $data['Professeurs']);

        $group = DB::transaction(function () use ($data, $studentIds, $teacherIds): Groupe {
            $this->lockAvailableStudents($studentIds, $data['SessionInscription']);

            $group = Groupe::create($data);
            $group->etudiants()->attach($studentIds, ['DateDebut' => now()->toDateString()]);

            foreach ($teacherIds as $moduleId => $teacherId) {
                $group->professeurs()->attach($teacherId, ['IdMod' => $moduleId]);
            }

            return $group;
        });

        $studentCount = count($studentIds);
        $teacherCount = count($teacherIds);

        return $this->toList('Administrateur.groupes')->with(
            'success',
            "Le groupe {$group->NomGroupe} a été créé : {$studentCount} étudiants et {$teacherCount} professeurs affectés."
        );
    }

    public function UpdateGroups(FormGroupeRequest $request, Groupe $group): RedirectResponse
    {
        $group->update($request->validated());

        return $this->toList('Administrateur.groupes')->with('success', "Le groupe {$group->NomGroupe} a été modifié avec succès.");
    }

    /**
     * Seules les évaluations bloquent la suppression, car des notes y sont attachées.
     * Étudiants, professeurs et cours sont conservés : seul leur lien avec le groupe disparaît.
     */
    public function DeleteGroups(Groupe $group): RedirectResponse
    {
        $isDeleted = DB::transaction(function () use ($group): bool {
            // Le verrou retient la création d'une évaluation entre la vérification et la suppression.
            $lockedGroup = Groupe::query()->lockForUpdate()->findOrFail($group->IdGroupe);

            if ($lockedGroup->evaluations()->exists()) {
                return false;
            }

            $lockedGroup->professeurs()->detach();
            DB::table('groupe_professeur_historique')->where('IdGroupe', $lockedGroup->IdGroupe)->delete();
            $lockedGroup->cours()->detach();
            $lockedGroup->etudiants()->detach();
            $lockedGroup->delete();

            return true;
        });

        if (! $isDeleted) {
            return $this->toList('Administrateur.groupes')
                ->with('error', 'Ce groupe a des évaluations, il ne peut pas être supprimé car des notes y sont attachées.');
        }

        return $this->toList('Administrateur.groupes', keepPage: false)->with('success', "Le groupe {$group->NomGroupe} a été supprimé avec succès.");
    }

    // Étudiants d'un groupe
    public function groupStudents(Groupe $group): View
    {
        $group->load('formation');
        $members = $group->etudiantsActuels()->with('formation')->orderBy('NomEtud')->orderBy('PrenomEtud')->get();
        $formerMembers = $group->etudiants()->wherePivotNotNull('DateFin')->orderByPivot('DateFin', 'desc')->get();
        $eligibleStudents = Etudiant::query()
            ->where('IdForm', $group->IdForm)
            ->whereDoesntHave('groupesActifs')
            ->dansValidite()
            ->sansReussite($group->IdForm)
            ->orderBy('NomEtud')
            ->orderBy('PrenomEtud')
            ->get();
        // Étudiants sans groupe d'une autre formation.
        $otherStudents = Etudiant::query()
            ->with('formation')
            ->whereDoesntHave('groupesActifs')
            ->dansValidite()
            ->sansReussite($group->IdForm)
            ->whereKeyNot($eligibleStudents->modelKeys())
            ->orderBy('NomEtud')
            ->orderBy('PrenomEtud')
            ->get();
        $otherGroups = Groupe::query()
            ->with('formation')
            ->whereKeyNot($group->IdGroupe)
            ->orderBy('NomGroupe')
            ->get()
            ->groupBy(fn (Groupe $otherGroup) => $otherGroup->formation?->NomForm ?? 'Aucune formation')
            ->sortKeys();

        return view(
            'Espace Administrateur.Groupe.etudiants_groupe',
            compact('group', 'members', 'formerMembers', 'eligibleStudents', 'otherStudents', 'otherGroups')
        );
    }

    public function addStudentsToGroup(FormAjoutEtudiantsGroupeRequest $request, Groupe $group): RedirectResponse
    {
        if ($group->estTermine()) {
            return to_route('Administrateur.etudiants-du-groupe', $group)->with('error', Groupe::MESSAGE_TERMINE);
        }

        $studentIds = $request->validated('Etudiants');

        DB::transaction(function () use ($group, $studentIds): void {
            foreach ($this->lockAvailableStudents($studentIds, $group->SessionInscription) as $student) {
                // Revérifié sous verrou : un double envoi ne doit pas placer l'étudiant dans deux groupes.
                if ($student->groupesActifs()->exists()) {
                    throw ValidationException::withMessages(['Etudiants' => $student->messageDejaAffecte($student->groupesActifs()->first())]);
                }

                $this->joinGroup($group, $student->MatEtud);
                $this->alignFormation($student, $group);
            }
        });

        $studentCount = count($studentIds);

        return to_route('Administrateur.etudiants-du-groupe', $group)
            ->with('success', "{$studentCount} étudiant(s) ajouté(s) au groupe {$group->NomGroupe}.");
    }

    public function moveStudent(FormDeplacementEtudiantRequest $request, Groupe $group, Etudiant $student): RedirectResponse
    {
        $target = Groupe::findOrFail($request->validated('IdGroupeCible'));

        if ($target->estTermine()) {
            return to_route('Administrateur.etudiants-du-groupe', $group)->with('error', Groupe::MESSAGE_TERMINE);
        }

        DB::transaction(function () use ($group, $target, $student): void {
            $this->lockAvailableStudents([$student->MatEtud], $target->SessionInscription, $group->IdGroupe, 'IdGroupeCible');

            $this->leaveGroup($group, $student->MatEtud);
            $this->joinGroup($target, $student->MatEtud);

            $this->alignFormation($student, $target);
        });

        return to_route('Administrateur.etudiants-du-groupe', $group)
            ->with('success', "{$student->PrenomEtud} {$student->NomEtud} a été déplacé vers le groupe {$target->NomGroupe}.");
    }

    public function removeStudent(Groupe $group, Etudiant $student): RedirectResponse
    {
        $removed = DB::transaction(function () use ($group, $student): bool {
            if (! $group->etudiantsActuels()->whereKey($student->MatEtud)->exists()) {
                return false;
            }

            $this->leaveGroup($group, $student->MatEtud);

            return true;
        });

        if (! $removed) {
            return to_route('Administrateur.etudiants-du-groupe', $group)
                ->with('error', 'Cet étudiant n’est pas membre actuel de ce groupe.');
        }

        return to_route('Administrateur.etudiants-du-groupe', $group)
            ->with('success', "{$student->PrenomEtud} {$student->NomEtud} a été retiré du groupe.");
    }

    /**
     * Verrouille les étudiants puis revérifie, juste avant l'écriture, qu'aucun n'a été inscrit entre-temps
     * dans un groupe de la même période (double envoi).
     *
     * @param  array<int, int|string>  $studentIds
     * @return Collection<int, Etudiant>
     *
     * @throws ValidationException
     */
    private function lockAvailableStudents(array $studentIds, ?string $session, ?int $ignoredGroupId = null, string $errorKey = 'Etudiants'): Collection
    {
        $students = Etudiant::query()->whereKey($studentIds)->orderBy('MatEtud')->lockForUpdate()->get();

        foreach ($students as $student) {
            $conflict = $student->groupeEnConflit($session, $ignoredGroupId);

            if ($conflict !== null) {
                throw ValidationException::withMessages([$errorKey => $student->messageDeConflit($conflict)]);
            }
        }

        return $students;
    }

    /**
     * Réactive l'ancienne appartenance si elle existe (clé primaire composite), sinon la crée.
     */
    private function joinGroup(Groupe $group, int $studentId): void
    {
        $membership = ['DateDebut' => now()->toDateString(), 'DateFin' => null];

        if ($group->etudiants()->whereKey($studentId)->exists()) {
            $group->etudiants()->updateExistingPivot($studentId, $membership);
        } else {
            $group->etudiants()->attach($studentId, $membership);
        }
    }

    /**
     * L'inscription ne change que si l'étudiant rejoint un groupe d'une autre formation :
     * c'est alors une nouvelle inscription, à la session du groupe quand il en a une.
     */
    private function alignFormation(Etudiant $student, Groupe $group): void
    {
        if ($group->IdForm === null || $student->IdForm === $group->IdForm) {
            return;
        }

        $student->update([
            'IdForm' => $group->IdForm,
            'SessionInscription' => $group->SessionInscription ?? $student->SessionInscription,
        ]);
    }

    private function leaveGroup(Groupe $group, int $studentId): void
    {
        $group->etudiants()->updateExistingPivot($studentId, ['DateFin' => now()->toDateString()]);
    }

    // Professeurs d'un groupe
    public function groupTeachers(Groupe $group): View
    {
        $group->load('formation.modules');
        $modules = $group->formation?->modules->sortBy(fn (Module $module): string => Str::ascii($module->NomMod)) ?? collect();
        // Comptes affichés dans la confirmation de retrait.
        $assigned = $group->professeurs()
            ->withCount([
                'cours as cours_du_groupe_count' => fn (Builder $query) => $query->whereHas(
                    'groupes',
                    fn (Builder $groupes) => $groupes->where('groupes.IdGroupe', $group->IdGroupe)
                ),
                'evaluations as evaluations_du_groupe_count' => fn (Builder $query) => $query->where('IdGroupe', $group->IdGroupe),
            ])
            ->orderBy('NomProf')
            ->get();
        $teachersByModule = $assigned->whereIn('pivot.IdMod', $modules->modelKeys())->keyBy('pivot.IdMod');
        $otherTeachers = $assigned->diff($teachersByModule->values());
        $teachers = Professeur::query()->orderBy('NomProf')->orderBy('PrenomProf')->get();

        return view(
            'Espace Administrateur.Groupe.professeurs_groupe',
            compact('group', 'modules', 'teachersByModule', 'otherTeachers', 'teachers')
        );
    }

    public function changeModuleTeacher(FormProfesseurModuleRequest $request, Groupe $group, Module $module): RedirectResponse
    {
        abort_unless($group->formation?->modules()->whereKey($module->IdMod)->exists(), 404);

        if ($group->estTermine()) {
            return to_route('Administrateur.professeurs-du-groupe', $group)->with('error', Groupe::MESSAGE_TERMINE);
        }

        $teacher = Professeur::findOrFail($request->validated('MatProf'));
        $moduleIds = $group->formation->modules()->pluck('modules.IdMod');
        $redirect = to_route('Administrateur.professeurs-du-groupe', $group);

        $teachesAnotherModule = $group->professeurs()
            ->whereKey($teacher->MatProf)
            ->wherePivotIn('IdMod', $moduleIds->reject(fn (int $id): bool => $id === $module->IdMod))
            ->exists();

        if ($teachesAnotherModule) {
            return $redirect->with(
                'error',
                "{$teacher->nom_complet} enseigne déjà un autre module dans ce groupe : un professeur ne peut pas avoir deux modules du même groupe."
            );
        }

        DB::transaction(function () use ($group, $module, $teacher): void {
            $previousId = $group->professeurs()->wherePivot('IdMod', $module->IdMod)->first()?->MatProf;

            if ($previousId === $teacher->MatProf) {
                return;
            }

            // Le professeur peut déjà être rattaché sans module : cette ligne doublerait la clé primaire.
            $group->professeurs()->detach($teacher->MatProf);

            if ($previousId === null) {
                $group->professeurs()->attach($teacher->MatProf, ['IdMod' => $module->IdMod]);

                return;
            }

            $this->recordFormerTeacher($group, $previousId);
            // Le remplaçant commence sans avoir terminé le groupe.
            DB::table('groupe_professeur')
                ->where('IdGroupe', $group->IdGroupe)
                ->where('IdMod', $module->IdMod)
                ->update(['MatProf' => $teacher->MatProf, 'TermineLe' => null]);
        });

        $group->cloturerSiTousOntTermine();

        return $redirect->with('success', "{$teacher->nom_complet} enseigne le module {$module->NomMod} dans ce groupe.");
    }

    /**
     * Le module redevient « Non affecté ». Cours, évaluations, rendus et corrections restent en place.
     */
    public function removeModuleTeacher(Groupe $group, Module $module): RedirectResponse
    {
        if ($group->estTermine()) {
            return to_route('Administrateur.professeurs-du-groupe', $group)->with('error', Groupe::MESSAGE_TERMINE);
        }

        $teacher = DB::transaction(function () use ($group, $module): ?Professeur {
            $teacher = $group->professeurs()->wherePivot('IdMod', $module->IdMod)->lockForUpdate()->first();

            if ($teacher === null) {
                return null;
            }

            $this->recordFormerTeacher($group, $teacher->MatProf);
            DB::table('groupe_professeur')
                ->where('IdGroupe', $group->IdGroupe)
                ->where('IdMod', $module->IdMod)
                ->delete();

            return $teacher;
        });

        $redirect = to_route('Administrateur.professeurs-du-groupe', $group);

        $group->cloturerSiTousOntTermine();

        if ($teacher === null) {
            return $redirect->with('error', "Aucun professeur n’est affecté au module {$module->NomMod} dans ce groupe.");
        }

        return $redirect->with('success', "{$teacher->nom_complet} a été retiré du module {$module->NomMod}.");
    }

    /**
     * Retire un rattachement qui ne correspond à aucun module de la formation.
     */
    public function removeGroupTeacher(Groupe $group, Professeur $teacher): RedirectResponse
    {
        if ($group->estTermine()) {
            return to_route('Administrateur.professeurs-du-groupe', $group)->with('error', Groupe::MESSAGE_TERMINE);
        }

        $moduleIds = $group->formation?->modules()->pluck('modules.IdMod') ?? collect();
        $assignment = $group->professeurs()->whereKey($teacher->MatProf)->first();
        $redirect = to_route('Administrateur.professeurs-du-groupe', $group);

        if ($assignment === null || $moduleIds->contains($assignment->pivot->IdMod)) {
            return $redirect->with('error', 'Ce professeur ne peut pas être retiré : remplacez-le depuis la liste des modules.');
        }

        DB::transaction(function () use ($group, $teacher): void {
            $this->recordFormerTeacher($group, $teacher->MatProf);
            $group->professeurs()->detach($teacher->MatProf);
        });

        $group->cloturerSiTousOntTermine();

        return $redirect->with('success', "{$teacher->nom_complet} a été retiré du groupe.");
    }

    /**
     * Conserve la trace du départ pour que les cours déjà publiés restent visibles par le groupe.
     */
    private function recordFormerTeacher(Groupe $group, int $teacherId): void
    {
        DB::table('groupe_professeur_historique')->insert([
            'IdGroupe' => $group->IdGroupe,
            'MatProf' => $teacherId,
            'DateFin' => now(),
        ]);
    }

    // Utilisateurs : Administrateurs
    public function ListAdmin(Request $request)
    {
        $search = $this->searchTerm($request);
        $roles = ['super_admin' => 'super_admin Super Administrateur', 'admin' => 'admin Administrateur'];
        $Administrators = Administrateur::query()
            ->recherche($search, ['NomAdmin', 'PrenomAdmin', 'EmailAdmin'], [], fn (Builder $query, string $word) => $query->orWhereIn(
                'RoleAdmin',
                array_keys(array_filter($roles, fn (string $label) => str_contains(Administrateur::normaliserRecherche($label), $word)))
            ))
            ->orderByDesc('MatAdmin')->paginate(6)->withQueryString();
        $total_admin = Administrateur::count();
        $total_super_admin = Administrateur::where('RoleAdmin', 'super_admin')->count();

        return view('Espace Administrateur.Utilisateurs.Administrateur.liste_administrateur', compact('Administrators', 'total_admin', 'total_super_admin', 'search'));
    }

    public function InsertAdmin(FormAdministrateurRequest $request)
    {
        $data_validated = $request->validated();
        Administrateur::create($data_validated);

        return $this->toList('Administrateur.liste-administrateurs')->with('success', "L'administrateur {$request->PrenomAdmin} {$request->NomAdmin} a été enregistré avec succès");
    }

    public function DeleteAdmin(Administrateur $Admin)
    {
        if ($this->isLastSuperAdmin($Admin)) {
            return $this->toList('Administrateur.liste-administrateurs')
                ->with('error', 'Impossible de supprimer le dernier super administrateur.');
        }

        if ((int) $Admin->MatAdmin === (int) auth('admin')->id()) {
            return $this->toList('Administrateur.liste-administrateurs')
                ->with('error', 'Vous ne pouvez pas supprimer votre propre compte.');
        }

        $name = "{$Admin->PrenomAdmin} {$Admin->NomAdmin}";
        $Admin->delete();

        return $this->toList('Administrateur.liste-administrateurs', keepPage: false)->with('success', "L'administrateur \"{$name}\" a été supprimée avec succès");
    }

    public function UpdateAdmin(FormAdministrateurRequest $request, Administrateur $admin)
    {
        $data_validated = $request->validated();
        if (empty($data_validated['MdpAdmin'])) {
            unset($data_validated['MdpAdmin']);
        } // si le champ de mot de passe est vide il faut le retirer pour ne pas écraser le mot de passe existant par un champ vide

        if ($data_validated['RoleAdmin'] !== 'super_admin' && $this->isLastSuperAdmin($admin)) {
            return $this->toList('Administrateur.liste-administrateurs')
                ->with('error', 'Impossible de retirer le rôle au dernier super administrateur.');
        }

        $admin->update($data_validated);

        if (isset($data_validated['MdpAdmin']) && (int) $admin->MatAdmin === (int) auth('admin')->id()) {
            $request->session()->regenerate();
            auth('admin')->login($admin);
        }

        return $this->toList('Administrateur.liste-administrateurs')->with('success', "L'administrateur {$request->PrenomAdmin} {$request->NomAdmin} a été modifié avec succès");
    }

    private function isLastSuperAdmin(Administrateur $admin): bool
    {
        return $admin->RoleAdmin === 'super_admin'
            && Administrateur::query()->where('RoleAdmin', 'super_admin')->count() === 1;
    }

    // Utilisateurs : Formateurs
    public function ListTeacher()
    {
        return view('Espace Administrateur.Utilisateurs.Formateur.liste_formateur');
    }

    public function InsertTeacher(): RedirectResponse
    {
        return to_route('Administrateur.liste-professeurs');
    }

    // CRUD des professeurs
    public function indexTeacher(Request $request): View
    {
        $search = $this->searchTerm($request);
        $professeurs = Professeur::query()->with(['specialite', 'groupes'])
            ->recherche($search, ['NomProf', 'PrenomProf', 'EmailProf'], ['specialite' => ['NomMod']])
            ->orderByDesc('MatProf')->paginate(6)->withQueryString();
        $total_professeurs = Professeur::count();
        $modules = Module::query()->orderBy('NomMod')->get();

        return view(
            'Espace Administrateur.Utilisateurs.Formateur.liste_formateur',
            compact('professeurs', 'total_professeurs', 'modules', 'search')
        );
    }

    public function storeTeacher(FormProfesseurRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['MdpProf'] = Hash::make($data['MdpProf']);
        $professeur = Professeur::create($data);

        return $this->toList('Administrateur.liste-professeurs')->with(
            'success',
            "Le professeur {$professeur->PrenomProf} {$professeur->NomProf} a été enregistré avec succès."
        );
    }

    public function updateTeacher(FormProfesseurRequest $request, Professeur $teacher): RedirectResponse
    {
        $data = $request->validated();

        if (! array_key_exists('MdpProf', $data) || $data['MdpProf'] === null) {
            unset($data['MdpProf']);
        } else {
            $data['MdpProf'] = Hash::make($data['MdpProf']);
        }

        $teacher->update($data);

        return $this->toList('Administrateur.liste-professeurs')->with(
            'success',
            "Les informations du professeur {$teacher->PrenomProf} {$teacher->NomProf} ont été modifiées avec succès."
        );
    }

    public function destroyTeacher(Professeur $teacher): RedirectResponse
    {
        if (
            Cours::query()->where('MatProf', $teacher->MatProf)->exists()
            || Evaluation::query()->where('MatProf', $teacher->MatProf)->exists()
            || Correction::query()->where('MatProf', $teacher->MatProf)->exists()
        ) {
            return $this->toList('Administrateur.liste-professeurs')
                ->with('error', 'Impossible de supprimer ce professeur : des cours, évaluations ou corrections lui sont associés.');
        }

        if ($teacher->groupes()->exists()) {
            return $this->toList('Administrateur.liste-professeurs')
                ->with('error', 'Ce professeur est encore affecté à un ou plusieurs groupes. Retirez-le d’abord depuis la section Groupes.');
        }

        $name = "{$teacher->PrenomProf} {$teacher->NomProf}";
        DB::table('groupe_professeur_historique')->where('MatProf', $teacher->MatProf)->delete();
        $teacher->delete();

        return $this->toList('Administrateur.liste-professeurs', keepPage: false)->with('success', "Le professeur {$name} a été supprimé avec succès.");
    }

    // Utilisateurs : Apprenants
    public function ListStudent()
    {
        return view('Espace Administrateur.Utilisateurs.Participant.liste_participant');
    }

    public function InsertStudent()
    {
        return view('Espace Administrateur.Utilisateurs.Participant.liste_participant');
    }

    // Visioconférence
    public function VideoConference()
    {
        return view('Espace Administrateur.Visioconférence.visio');
    }

    public function InsertVideoConference()
    {
        return view('Espace Administrateur.Visioconférence.visio');
    }

    // Liste des étudiants
    public function index(Request $request): View
    {
        $search = $this->searchTerm($request);
        $formations = Formation::query()->orderBy('NomForm')->get();
        $formationQuery = $request->query('formation');
        $formationFilter = is_string($formationQuery) && ctype_digit($formationQuery) && $formations->contains('IdForm', (int) $formationQuery) ? (int) $formationQuery : null;
        $sessionQuery = $request->query('session');
        $sessionFilter = is_string($sessionQuery) && preg_match('/^(\d{4}-(0[1-9]|1[0-2])|sans-groupe)$/', $sessionQuery) === 1 ? $sessionQuery : null;
        $sessions = Groupe::query()->whereHas('etudiantsActuels')->distinct()->orderByDesc('SessionInscription')->pluck('SessionInscription')
            ->filter()
            ->mapWithKeys(fn (string $session): array => [$session => Carbon::createFromFormat('!Y-m', $session)->locale('fr')->translatedFormat('F Y')]);
        $etudiants = Etudiant::query()->with(['formation', 'groupesActuels'])
            ->when($formationFilter !== null, fn (Builder $query) => $query->where('etudiants.IdForm', $formationFilter))
            ->when($sessionFilter === 'sans-groupe', fn (Builder $query) => $query->whereDoesntHave('groupesActuels'))
            ->when($sessionFilter !== null && $sessionFilter !== 'sans-groupe', fn (Builder $query) => $query->whereHas(
                'groupesActuels',
                fn (Builder $groups) => $groups->where('groupes.SessionInscription', $sessionFilter)
            ))
            ->recherche($search, ['NomEtud', 'PrenomEtud', 'EmailEtud'], ['formation' => ['NomForm'], 'groupesActuels' => ['NomGroupe']], fn (Builder $query, string $word) => $query->orWhereHas(
                'groupesActuels',
                fn (Builder $groups) => $groups->whereIn('groupes.SessionInscription', Groupe::sessionsCorrespondant($word))
            ))
            ->orderByDesc('MatEtud')->paginate(10)->withQueryString();
        $total_etudiants = Etudiant::count();

        return view(
            'Espace Administrateur.Utilisateurs.Participant.liste_participant',
            compact('etudiants', 'total_etudiants', 'formations', 'search', 'sessions', 'formationFilter', 'sessionFilter')
        );
    }

    /**
     * Parcours de l'étudiant : toutes ses appartenances, en consultation seule.
     */
    public function studentPath(Etudiant $student): View
    {
        $student->load('formation');
        $groups = $student->groupes()->with('formation')
            ->orderByPivot('DateDebut', 'desc')
            ->orderByPivot('DateFin')
            ->get();
        $averages = app(MoyenneEtudiant::class)->parGroupe($student, $groups);

        return view(
            'Espace Administrateur.Utilisateurs.Participant.parcours_etudiant',
            compact('student', 'groups', 'averages')
        );
    }

    public function store(FormEtudiantRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['MdpEtud'] = Hash::make($data['MdpEtud']);
        $etudiant = Etudiant::create($data);

        return $this->toList('Administrateur.liste-etudiants')->with(
            'success',
            "L’étudiant {$etudiant->PrenomEtud} {$etudiant->NomEtud} a été enregistré avec succès."
        );
    }

    public function update(FormEtudiantRequest $request, Etudiant $student): RedirectResponse
    {
        $data = $request->validated();

        if (! array_key_exists('MdpEtud', $data) || $data['MdpEtud'] === null) {
            unset($data['MdpEtud']);
        } else {
            $data['MdpEtud'] = Hash::make($data['MdpEtud']);
        }

        $student->update($data);

        return $this->toList('Administrateur.liste-etudiants')->with(
            'success',
            "Les informations de l’étudiant {$student->PrenomEtud} {$student->NomEtud} ont été modifiées avec succès."
        );
    }

    public function destroy(Etudiant $student): RedirectResponse
    {
        if (
            Rendu::query()->where('MatEtud', $student->MatEtud)->exists()
        ) {
            return $this->toList('Administrateur.liste-etudiants')
                ->with('error', 'Impossible de supprimer cet étudiant : des rendus lui sont associés.');
        }

        $name = "{$student->PrenomEtud} {$student->NomEtud}";
        $student->groupes()->detach();
        $student->delete();

        return $this->toList('Administrateur.liste-etudiants', keepPage: false)->with('success', "L’étudiant {$name} a été supprimé avec succès.");
    }

    private function searchTerm(Request $request): string
    {
        $term = $request->query('q');

        return is_string($term) ? trim($term) : '';
    }

    /**
     * Retour à la liste, avec la recherche, le filtre et la page d'où vient l'action.
     */
    private function toList(string $route, bool $keepPage = true): RedirectResponse
    {
        $previous = url()->previous();
        $query = [];

        if (parse_url($previous, PHP_URL_PATH) === parse_url(route($route), PHP_URL_PATH)) {
            parse_str((string) parse_url($previous, PHP_URL_QUERY), $query);
        }

        return to_route($route, Arr::only($query, $keepPage ? ['q', 'filtre', 'page'] : ['q', 'filtre']));
    }

    /**
     * Pour chaque groupe, les modules de sa formation et les professeurs qui y sont affectés.
     *
     * @param  Collection<int, Groupe>  $groupes
     * @return array<int, list<array{id: int, name: string, professors: list<array{id: int, name: string}>}>>
     */
    private function evaluationChoices(Collection $groupes): array
    {
        return $groupes->mapWithKeys(fn (Groupe $groupe) => [
            $groupe->IdGroupe => $groupe->formation?->modules->sortBy('NomMod')->map(fn (Module $module) => [
                'id' => $module->IdMod,
                'name' => $module->NomMod,
                'professors' => $groupe->professeurs
                    ->filter(fn (Professeur $professeur) => (int) $professeur->pivot->IdMod === $module->IdMod)
                    ->map(fn (Professeur $professeur) => ['id' => $professeur->MatProf, 'name' => $professeur->nom_complet])
                    ->values()
                    ->all(),
            ])->values()->all() ?? [],
        ])->all();
    }
}
