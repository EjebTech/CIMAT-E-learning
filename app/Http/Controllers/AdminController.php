<?php

namespace App\Http\Controllers;

use App\Http\Requests\FormAdministrateurRequest;
use App\Http\Requests\FormCoursRequest;
use App\Http\Requests\FormCreationGroupeRequest;
use App\Http\Requests\FormEtudiantRequest;
use App\Http\Requests\FormEvaluationRequest;
use App\Http\Requests\FormFormationRequest;
use App\Http\Requests\FormGroupeRequest;
use App\Http\Requests\FormModuleRequest;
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
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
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
        $modules = Module::all();
        $professeurs = Professeur::all();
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
                'modules',
                'professeurs',
                'etudiants'
            )
        );
    }

    // Évaluations
    public function ListEvaluation(): View
    {
        $evaluations = Evaluation::query()->with(['cours', 'professeur', 'groupe'])->orderByDesc('CodeEval')->paginate(10);
        $cours = Cours::all();
        $professeurs = Professeur::all();
        $groupes = Groupe::query()->orderBy('NomGroupe')->get();
        $total_evaluations = Evaluation::count();

        return view(
            'Espace Administrateur.Evaluation.Evaluation',
            compact('evaluations', 'cours', 'professeurs', 'groupes', 'total_evaluations')
        );
    }

    public function storeEvaluation(FormEvaluationRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if (array_key_exists('NoteMaxEval', $data) && $data['NoteMaxEval'] === null) {
            unset($data['NoteMaxEval']);
        }

        if ($request->hasFile('FichierEval')) {
            $data['FichierEval'] = $this->storePublicUpload($request->file('FichierEval'), 'evaluations');
        }

        $evaluation = Evaluation::create($data);
        $evaluation->professeur->rattacherAuGroupe($evaluation->IdGroupe);

        return to_route('Administrateur.liste-evaluations')->with('success', "L’évaluation \"{$request->TitreEval}\" a été créée.");
    }

    public function updateEvaluation(FormEvaluationRequest $request, Evaluation $exercise): RedirectResponse
    {
        $data = $request->validated();
        $previousFile = $exercise->FichierEval;

        if (array_key_exists('NoteMaxEval', $data) && $data['NoteMaxEval'] === null) {
            unset($data['NoteMaxEval']);
        }

        if ($request->hasFile('FichierEval')) {
            $data['FichierEval'] = $this->storePublicUpload($request->file('FichierEval'), 'evaluations');
        }

        $exercise->update($data);
        $exercise->professeur->rattacherAuGroupe($exercise->IdGroupe);

        if ($request->hasFile('FichierEval') && $previousFile && Storage::disk('public')->exists($previousFile)) {
            Storage::disk('public')->delete($previousFile);
        }

        return to_route('Administrateur.liste-evaluations')->with('success', "L’évaluation \"{$exercise->TitreEval}\" a été modifiée.");
    }

    public function destroyEvaluation(Evaluation $exercise): RedirectResponse
    {
        if (Rendu::query()->where('CodeEval', $exercise->CodeEval)->exists()) {
            return to_route('Administrateur.liste-evaluations')
                ->with('error', 'Impossible de supprimer cette évaluation : des rendus y sont associés.');
        }

        if ($exercise->FichierEval && Storage::disk('public')->exists($exercise->FichierEval)) {
            Storage::disk('public')->delete($exercise->FichierEval);
        }

        $title = $exercise->TitreEval;
        $exercise->delete();

        return to_route('Administrateur.liste-evaluations')->with('success', "L’évaluation \"{$title}\" a été supprimée.");
    }

    public function InsertEvaluation(): RedirectResponse
    {
        return to_route('Administrateur.liste-evaluations');
    }

    public function ListCorrection()
    {
        $submissions = Rendu::query()
            ->with(['etudiant.groupes', 'evaluation.cours.module', 'evaluation.groupe', 'correction'])
            ->latest()
            ->get();

        return view('Espace Administrateur.Exercice.Correction', compact('submissions'));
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
    public function indexCourse(): View
    {
        $courses = Cours::query()->with(['module', 'professeur'])->orderByDesc('IdCours')->paginate(15);
        $modules = Module::all();
        $professeurs = Professeur::all();
        $total_courses = Cours::count();
        $total_pdf = Cours::where('TypeCours', 'pdf')->count();
        $total_video = Cours::where('TypeCours', 'video')->count();

        return view(
            'Espace Administrateur.Formation et cours.Cours',
            compact('courses', 'modules', 'professeurs', 'total_courses', 'total_pdf', 'total_video')
        );
    }

    public function storeCourse(FormCoursRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('FichierCours')) {
            $directory = $data['TypeCours'] === 'pdf' ? 'courses/pdf' : 'courses/video';
            $data['FichierCours'] = $this->storePublicUpload($request->file('FichierCours'), $directory);
        }

        Cours::create($data);

        return to_route('Administrateur.cours')->with('success', "Le cours \"{$request->TitreCours}\" a été ajouté avec succès.");
    }

    public function updateCourse(FormCoursRequest $request, Cours $course): RedirectResponse
    {
        $data = $request->validated();
        $previousFile = $course->FichierCours;
        $hasNewFile = $request->hasFile('FichierCours');

        if ($hasNewFile) {
            $directory = $data['TypeCours'] === 'pdf' ? 'courses/pdf' : 'courses/video';
            $data['FichierCours'] = $this->storePublicUpload($request->file('FichierCours'), $directory);
        } elseif ($data['TypeCours'] === 'video' && $request->filled('UrlCours')) {
            $data['FichierCours'] = null;
        }

        $course->update($data);

        if (
            $previousFile
            && ($hasNewFile || $course->FichierCours === null)
            && Storage::disk('public')->exists($previousFile)
        ) {
            Storage::disk('public')->delete($previousFile);
        }

        return to_route('Administrateur.cours')->with('success', "Le cours \"{$course->TitreCours}\" a été modifié avec succès.");
    }

    public function destroyCourse(Cours $course): RedirectResponse
    {
        if (Evaluation::query()->where('IdCours', $course->IdCours)->exists()) {
            return to_route('Administrateur.cours')
                ->with('error', 'Impossible de supprimer ce cours : des évaluations y sont associées.');
        }

        if ($course->FichierCours && Storage::disk('public')->exists($course->FichierCours)) {
            Storage::disk('public')->delete($course->FichierCours);
        }

        $title = $course->TitreCours;
        $course->delete();

        return to_route('Administrateur.cours')->with('success', "Le cours \"{$title}\" a été supprimé avec succès.");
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
    public function indexFormation(): View
    {
        $formations = Formation::query()->with('modules')->orderByDesc('IdForm')->paginate(9);
        $total_formations = Formation::count();
        $modules = Module::query()->orderBy('NomMod')->get();

        return view(
            'Espace Administrateur.Formation et cours.Formation',
            compact('formations', 'total_formations', 'modules')
        );
    }

    public function indexModules(): View
    {
        $modules = Module::query()->orderByDesc('IdMod')->paginate(9)->withQueryString();
        $total_modules = Module::count();

        return view(
            'Espace Administrateur.Formation et cours.Module',
            compact('modules', 'total_modules')
        );
    }

    public function storeFormation(FormFormationRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $moduleIds = $data['Modules'];
        unset($data['Modules']);
        $formation = Formation::create($data);
        $formation->modules()->sync($moduleIds);

        return to_route('Administrateur.formations')->with('success', "La formation \"{$request->NomForm}\" a été créée avec succès.");
    }

    public function updateFormation(FormFormationRequest $request, Formation $formation): RedirectResponse
    {
        $data = $request->validated();
        $moduleIds = $data['Modules'];
        unset($data['Modules']);
        $formation->update($data);
        $formation->modules()->sync($moduleIds);

        return to_route('Administrateur.formations')->with('success', "La formation \"{$formation->NomForm}\" a été modifiée avec succès.");
    }

    public function destroyFormation(Formation $formation): RedirectResponse
    {
        if (
            Groupe::query()->where('IdForm', $formation->IdForm)->exists()
            || $formation->etudiants()->exists()
        ) {
            return to_route('Administrateur.formations')
                ->with('error', 'Impossible de supprimer cette formation : des groupes ou des étudiants y sont associés.');
        }

        $name = $formation->NomForm;
        $formation->modules()->detach();
        $formation->delete();

        return to_route('Administrateur.formations')->with('success', "La formation \"{$name}\" a été supprimée avec succès.");
    }

    public function storeModule(FormModuleRequest $request): RedirectResponse
    {
        Module::create($request->validated());

        return to_route('Administrateur.modules')->with('success', 'Le module a été créé avec succès.');
    }

    public function updateModule(FormModuleRequest $request, Module $module): RedirectResponse
    {
        $module->update($request->validated());

        return to_route('Administrateur.modules')->with('success', 'Le module a été modifié avec succès.');
    }

    public function destroyModule(Module $module): RedirectResponse
    {
        if (
            Cours::query()->where('IdMod', $module->IdMod)->exists()
            || DB::table('formation_module')->where('IdMod', $module->IdMod)->exists()
        ) {
            return to_route('Administrateur.modules')
                ->with('error', 'Impossible de supprimer ce module : des cours ou des formations y sont associés.');
        }

        $module->delete();

        return to_route('Administrateur.modules')->with('success', 'Le module a été supprimé avec succès.');
    }

    // Groupes
    public function Groups()
    {
        $group_list = Groupe::query()->with('formation')->orderByDesc('IdGroupe')->paginate(6);
        $total_group = Groupe::count();
        $formations = Formation::all();

        return view('Espace Administrateur.Groupe.liste_groupes', compact('group_list', 'total_group', 'formations'));
    }

    public function createGroup(): View
    {
        $formations = Formation::query()->with('modules')->orderBy('NomForm')->get()
            ->map(fn (Formation $formation): array => [
                'IdForm' => $formation->IdForm,
                'NomForm' => $formation->NomForm,
                'modules' => $formation->modules->sortBy('NomMod')->pluck('IdMod')->values(),
            ]);
        $etudiants = Etudiant::query()->orderBy('NomEtud')->orderBy('PrenomEtud')
            ->get(['MatEtud', 'NomEtud', 'PrenomEtud', 'IdForm', 'SessionInscription']);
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
        $years = range(now()->year - 2, now()->year + 2);

        return view(
            'Espace Administrateur.Groupe.creer_groupe',
            compact('formations', 'etudiants', 'professeurs', 'modules', 'months', 'years')
        );
    }

    public function storeGroup(FormCreationGroupeRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $studentIds = $data['Etudiants'];
        $teacherIds = $data['Professeurs'] ?? [];
        unset($data['Etudiants'], $data['Professeurs']);

        $group = DB::transaction(function () use ($data, $studentIds, $teacherIds): Groupe {
            $group = Groupe::create($data);
            $group->etudiants()->attach($studentIds, ['DateDebut' => now()->toDateString()]);

            foreach ($teacherIds as $moduleId => $teacherId) {
                $group->professeurs()->attach($teacherId, ['IdMod' => $moduleId]);
            }

            return $group;
        });

        $studentCount = count($studentIds);
        $teacherCount = count($teacherIds);

        return to_route('Administrateur.groupes')->with(
            'success',
            "Le groupe {$group->NomGroupe} a été créé : {$studentCount} étudiants et {$teacherCount} professeurs affectés."
        );
    }

    public function UpdateGroups(FormGroupeRequest $request, Groupe $group): RedirectResponse
    {
        $group->update($request->validated());

        return to_route('Administrateur.groupes')->with('success', "Le groupe {$group->NomGroupe} a été modifié avec succès.");
    }

    public function DeleteGroups(Groupe $group): RedirectResponse
    {
        if (
            DB::table('etudiant_groupe')->where('IdGroupe', $group->IdGroupe)->exists()
            || DB::table('groupe_professeur')->where('IdGroupe', $group->IdGroupe)->exists()
        ) {
            return to_route('Administrateur.groupes')
                ->with('error', 'Impossible de supprimer ce groupe : des étudiants ou des professeurs y sont associés.');
        }

        $name = $group->NomGroupe;
        $group->delete();

        return to_route('Administrateur.groupes')->with('success', "Le groupe {$name} a été supprimé avec succès.");
    }

    // Utilisateurs : Administrateurs
    public function ListAdmin()
    {
        $Administrators = Administrateur::query()->orderByDesc('MatAdmin')->paginate(6);
        $total_admin = Administrateur::count();
        $total_super_admin = Administrateur::where('RoleAdmin', 'super_admin')->count();

        return view('Espace Administrateur.Utilisateurs.Administrateur.liste_administrateur', compact('Administrators', 'total_admin', 'total_super_admin'));
    }

    public function InsertAdmin(FormAdministrateurRequest $request)
    {
        $data_validated = $request->validated();
        Administrateur::create($data_validated);

        return to_route('Administrateur.liste-administrateurs')->with('success', "L'administrateur {$request->PrenomAdmin} {$request->NomAdmin} a été enregistré avec succès");
    }

    public function DeleteAdmin(Administrateur $Admin)
    {
        $name = "{$Admin->PrenomAdmin} {$Admin->NomAdmin}";
        $Admin->delete();

        return to_route('Administrateur.liste-administrateurs')->with('success', "L'administrateur \"{$name}\" a été supprimée avec succès");
    }

    public function UpdateAdmin(FormAdministrateurRequest $request, Administrateur $admin)
    {
        $data_validated = $request->validated();
        if (empty($data_validated['MdpAdmin'])) {
            unset($data_validated['MdpAdmin']);
        } // si le champ de mot de passe est vide il faut le retirer pour ne pas écraser le mot de passe existant par un champ vide

        $admin->update($data_validated);

        return to_route('Administrateur.liste-administrateurs')->with('success', "L'administrateur {$request->PrenomAdmin} {$request->NomAdmin} a été modifié avec succès");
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
    public function indexTeacher(): View
    {
        $professeurs = Professeur::query()->with(['specialite', 'groupes'])->orderByDesc('MatProf')->paginate(6);
        $total_professeurs = Professeur::count();
        $modules = Module::query()->orderBy('NomMod')->get();
        $groupes = Groupe::query()->orderBy('NomGroupe')->get();

        return view(
            'Espace Administrateur.Utilisateurs.Formateur.liste_formateur',
            compact('professeurs', 'total_professeurs', 'modules', 'groupes')
        );
    }

    public function storeTeacher(FormProfesseurRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['MdpProf'] = Hash::make($data['MdpProf']);
        $groupIds = $data['Groupes'] ?? [];
        unset($data['Groupes']);
        $professeur = Professeur::create($data);
        $professeur->groupes()->sync($groupIds);

        return to_route('Administrateur.liste-professeurs')->with(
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

        $groupIds = $data['Groupes'] ?? [];
        unset($data['Groupes']);
        $teacher->update($data);
        $teacher->groupes()->sync($groupIds);

        return to_route('Administrateur.liste-professeurs')->with(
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
            return to_route('Administrateur.liste-professeurs')
                ->with('error', 'Impossible de supprimer ce professeur : des cours, évaluations ou corrections lui sont associés.');
        }

        $name = "{$teacher->PrenomProf} {$teacher->NomProf}";
        $teacher->groupes()->detach();
        $teacher->delete();

        return to_route('Administrateur.liste-professeurs')->with('success', "Le professeur {$name} a été supprimé avec succès.");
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
    public function index(): View
    {
        $etudiants = Etudiant::query()->with(['formation', 'groupes'])->orderByDesc('MatEtud')->paginate(6);
        $total_etudiants = Etudiant::count();
        $formations = Formation::query()->orderBy('NomForm')->get();

        return view(
            'Espace Administrateur.Utilisateurs.Participant.liste_participant',
            compact('etudiants', 'total_etudiants', 'formations')
        );
    }

    public function store(FormEtudiantRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['MdpEtud'] = Hash::make($data['MdpEtud']);
        $etudiant = Etudiant::create($data);

        return to_route('Administrateur.liste-etudiants')->with(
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

        return to_route('Administrateur.liste-etudiants')->with(
            'success',
            "Les informations de l’étudiant {$student->PrenomEtud} {$student->NomEtud} ont été modifiées avec succès."
        );
    }

    public function destroy(Etudiant $student): RedirectResponse
    {
        if (
            Rendu::query()->where('MatEtud', $student->MatEtud)->exists()
        ) {
            return to_route('Administrateur.liste-etudiants')
                ->with('error', 'Impossible de supprimer cet étudiant : des rendus lui sont associés.');
        }

        $name = "{$student->PrenomEtud} {$student->NomEtud}";
        $student->groupes()->detach();
        $student->delete();

        return to_route('Administrateur.liste-etudiants')->with('success', "L’étudiant {$name} a été supprimé avec succès.");
    }
}
