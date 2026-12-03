<?php

namespace App\Http\Controllers;

use App\Http\Requests\FormAdminRequest;
use App\Http\Requests\FormCourseRequest;
use App\Http\Requests\FormExerciseRequest;
use App\Http\Requests\FormFormationRequest;
use App\Http\Requests\FormGroupRequest;
use App\Http\Requests\FormModuleRequest;
use App\Http\Requests\FormStudentRequest;
use App\Http\Requests\FormTeacherRequest;
use App\Models\Administrator;
use App\Models\Course;
use App\Models\Exercise;
use App\Models\Formation;
use App\Models\Group;
use App\Models\Module;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;

class AdminController extends Controller
{
    // Dashboard
    public function DashboardAdmin()
    {
        $total_students = Student::count();
        $total_teachers = Teacher::count();
        $total_courses = Course::count();
        $total_formations = Formation::count();
        $total_evaluations = Exercise::count();
        $students = Student::query()
            ->latest('created_at')
            ->latest('MatStud')
            ->limit(5)
            ->get();

        return view(
            'Espace Administrateur.Dashboard.index',
            compact('total_students', 'total_teachers', 'total_courses', 'total_formations', 'total_evaluations', 'students')
        );
    }

    // Exercices et évaluations
    public function ListExercise(): View
    {
        $exercises = Exercise::query()->latest()->paginate(10);
        $total_exercises = Exercise::count();
        $active_exercises = Exercise::whereDate('deadline', '>=', today())->count();
        $total_evaluations = Exercise::where('type', 'exam')->count();

        return view(
            'Espace Administrateur.Exercice.Exercice',
            compact('exercises', 'total_exercises', 'active_exercises', 'total_evaluations')
        );
    }

    public function storeExercise(FormExerciseRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('exercises', 'public');

            if ($attachmentPath === false) {
                throw new RuntimeException('Le fichier joint au devoir n’a pas pu être enregistré.');
            }

            $data['attachment_path'] = $attachmentPath;
        }

        unset($data['attachment']);

        Exercise::create($data);

        return to_route('Admin.list-exercise')->with('success', "Le devoir \"{$request->title}\" a été créé.");
    }

    public function updateExercise(FormExerciseRequest $request, Exercise $exercise): RedirectResponse
    {
        $data = $request->validated();
        $previousAttachmentPath = $exercise->attachment_path;
        $hasNewAttachment = $request->hasFile('attachment');

        if ($hasNewAttachment) {
            $attachmentPath = $request->file('attachment')->store('exercises', 'public');

            if ($attachmentPath === false) {
                throw new RuntimeException('Le fichier joint au devoir n’a pas pu être enregistré.');
            }

            $data['attachment_path'] = $attachmentPath;
        }

        unset($data['attachment']);

        $exercise->update($data);

        if ($hasNewAttachment && $previousAttachmentPath && Storage::disk('public')->exists($previousAttachmentPath)) {
            Storage::disk('public')->delete($previousAttachmentPath);
        }

        return to_route('Admin.list-exercise')->with('success', "Le devoir \"{$exercise->title}\" a été modifié.");
    }

    public function destroyExercise(Exercise $exercise): RedirectResponse
    {
        if ($exercise->attachment_path && Storage::disk('public')->exists($exercise->attachment_path)) {
            Storage::disk('public')->delete($exercise->attachment_path);
        }

        $title = $exercise->title;
        $exercise->delete();

        return to_route('Admin.list-exercise')->with('success', "Le devoir \"{$title}\" a été supprimé.");
    }

    public function InsertExercise(): RedirectResponse
    {
        return to_route('Admin.list-exercise');
    }

    public function ListCorrection()
    {
        return view('Espace Administrateur.Exercice.Correction');
    }

    public function InsertCorrection()
    {
        return view('Espace Administrateur.Exercice.Correction');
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

    // CRUD réel Course
    public function indexCourse(): View
    {
        $courses = Course::orderByDesc('IdCourse')->paginate(15);
        $total_courses = Course::count();
        $total_pdf = Course::where('TypeCourse', 'pdf')->count();
        $total_video = Course::where('TypeCourse', 'video')->count();

        return view(
            'Espace Administrateur.Formation et cours.Cours',
            compact('courses', 'total_courses', 'total_pdf', 'total_video')
        );
    }

    public function storeCourse(FormCourseRequest $request)
    {
        $data = $request->validated();

        // Upload PDF
        if ($request->hasFile('FileCourse')) {
            $data['FileCourse'] = $request->file('FileCourse')->store('courses/pdf', 'public');
        }

        // Upload vidéo locale (remplace l'URL si les deux sont fournis)
        if ($request->hasFile('VideoCourse')) {
            $data['FileCourse'] = $request->file('VideoCourse')->store('courses/video', 'public');
            unset($data['UrlCourse']);
        }

        unset($data['VideoCourse']); // pas une colonne BDD

        Course::create($data);

        return to_route('Admin.courses')->with('success', "Le cours \"{$request->TitleCourse}\" a été ajouté avec succès");
    }

    public function updateCourse(FormCourseRequest $request, Course $course)
    {
        $data = $request->validated();

        if ($request->hasFile('FileCourse')) {
            if ($course->FileCourse && Storage::disk('public')->exists($course->FileCourse)) {
                Storage::disk('public')->delete($course->FileCourse);
            }

            $data['FileCourse'] = $request->file('FileCourse')->store('courses/pdf', 'public');
        }

        if ($request->hasFile('VideoCourse')) {
            if ($course->FileCourse && Storage::disk('public')->exists($course->FileCourse)) {
                Storage::disk('public')->delete($course->FileCourse);
            }

            $data['FileCourse'] = $request->file('VideoCourse')->store('courses/video', 'public');
            $data['UrlCourse'] = null;
        } elseif ($request->input('TypeCourse') === 'video' && $request->filled('UrlCourse')) {
            if ($course->FileCourse && Storage::disk('public')->exists($course->FileCourse)) {
                Storage::disk('public')->delete($course->FileCourse);
            }

            $data['FileCourse'] = null;
        }

        unset($data['VideoCourse']);

        $course->update($data);

        return to_route('Admin.courses')->with('success', "Le cours \"{$course->TitleCourse}\" a été modifié avec succès");
    }

    public function destroyCourse(Course $course)
    {
        if ($course->FileCourse && Storage::disk('public')->exists($course->FileCourse)) {
            Storage::disk('public')->delete($course->FileCourse);
        }

        $title = $course->TitleCourse;
        $course->delete();

        return to_route('Admin.courses')->with('success', "Le cours \"{$title}\" a été supprimé avec succès");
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
        $formations = Formation::query()->orderByDesc('IdFormation')->paginate(9);
        $total_formations = Formation::count();

        return view(
            'Espace Administrateur.Formation et cours.Formation',
            compact('formations', 'total_formations') + ['activeTab' => 'formations']
        );
    }

    public function indexModules(): View
    {
        $modules = Module::query()->orderByDesc('IdMod')->paginate(9)->withQueryString();
        $formationOptions = Formation::query()->orderBy('NameFormation')->get(['IdFormation', 'NameFormation']);
        $formationNames = $formationOptions->pluck('NameFormation', 'IdFormation');
        $total_modules = Module::count();

        return view(
            'Espace Administrateur.Formation et cours.Formation',
            compact('modules', 'formationOptions', 'formationNames', 'total_modules') + ['activeTab' => 'modules']
        );
    }

    public function storeFormation(FormFormationRequest $request)
    {
        Formation::create($request->validated());

        return to_route('Admin.programs')->with('success', "La formation \"{$request->NameFormation}\" a été créée avec succès");
    }

    public function updateFormation(FormFormationRequest $request, Formation $formation)
    {
        $formation->update($request->validated());

        return to_route('Admin.programs')->with('success', "La formation \"{$formation->NameFormation}\" a été modifiée avec succès");
    }

    public function destroyFormation(Formation $formation)
    {
        if (Module::query()->where('IdFormation', $formation->IdFormation)->exists()) {
            return to_route('Admin.modules')
                ->with('error', 'Supprimez ou réaffectez les modules de cette formation avant de la supprimer.');
        }

        $name = $formation->NameFormation;
        $formation->delete();

        return to_route('Admin.programs')->with('success', "La formation \"{$name}\" a été supprimée avec succès");
    }

    public function storeModule(FormModuleRequest $request): RedirectResponse
    {
        Module::create($request->validated());

        return to_route('Admin.modules')->with('success', 'Le module a été créé avec succès.');
    }

    public function updateModule(FormModuleRequest $request, Module $module): RedirectResponse
    {
        $module->update($request->validated());

        return to_route('Admin.modules')->with('success', 'Le module a été modifié avec succès.');
    }

    public function destroyModule(Module $module): RedirectResponse
    {
        $module->delete();

        return to_route('Admin.modules')->with('success', 'Le module a été supprimé avec succès.');
    }

    // Groupes
    public function Groups()
    {
        $group_list = Group::OrderByDesc('IdGroup')->paginate(6);
        $total_group = Group::count();
        $formations = Formation::OrderByDesc('IdFormation')->get();

        return view('Espace Administrateur.Groupe.liste_groupes', compact('group_list', 'total_group', 'formations'));
    }

    public function InsertGroups(FormGroupRequest $request)
    {
        $data_validated = $request->validated();
        Group::create($data_validated);

        return to_route('Admin.groups')->with('success', "Le groupe {$request->nomGroup} a été crée avec succès.");
    }

    public function UpdateGroups(FormGroupRequest $request, Group $group)
    {
        $group->update($request->validated());

        return to_route('Admin.groups')->with('success', "Le groupe {$group->nomGroup} a été modifié avec succès.");
    }

    public function DeleteGroups(Group $group)
    {
        $group->delete();

        return to_route('Admin.groups')->with('success', "Le groupe {$group->nomGroup} a été supprimé avec succès.");
    }

    public function AssignStudents()
    {
        return view('Espace Administrateur.Groupe.liste_apprenants');
    }

    // Utilisateurs : Administrateurs
    public function ListAdmin()
    {
        $Administrators = Administrator::OrderByDesc('MatAdmin')->paginate(6);
        $total_admin = Administrator::count();
        $total_super_admin = Administrator::where('RoleAdmin', 'super_admin')->count();

        return view('Espace Administrateur.Utilisateurs.Administrateur.liste_administrateur', compact('Administrators', 'total_admin', 'total_super_admin'));
    }

    public function InsertAdmin(FormAdminRequest $request)
    {
        $data_validated = $request->validated();
        Administrator::create($data_validated);

        return to_route('Admin.list-admin')->with('success', "L'administrateur' {$request->LNameAdmin} {$request->FNameAdmin} a été enregistré avec succès");
    }

    public function DeleteAdmin(Administrator $Admin)
    {
        $name = $Admin->FNameAdmin;
        $Admin->delete();

        return to_route('Admin.list-admin')->with('success', "L'administrateur \"{$name}\" a été supprimée avec succès");
    }

    public function UpdateAdmin(FormAdminRequest $request, Administrator $admin)
    {
        $data_validated = $request->validated();
        if (empty($data_validated['PasswordAdmin'])) {
            unset($data_validated['PasswordAdmin']);
        } // si le champ de mot de passe est vide il faut le retirer pour ne pas écraser le mot de passe existant par un champ vide

        $admin->update($data_validated);

        return to_route('Admin.list-admin')->with('success', "L'administrateur' {$request->LNameAdmin} {$request->FNameAdmin} a été modifié avec succès");
    }

    // Utilisateurs : Formateurs
    public function ListTeacher()
    {
        return view('Espace Administrateur.Utilisateurs.Formateur.liste_formateur');
    }

    // CRUD Teacher
    public function indexTeacher(): View
    {
        $teachers = Teacher::orderByDesc('MatTeacher')->paginate(6);
        $total_teachers = Teacher::count();
        $formations = Formation::query()->orderBy('NameFormation')->get(['NameFormation']);

        return view(
            'Espace Administrateur.Utilisateurs.Formateur.liste_formateur',
            compact('teachers', 'total_teachers', 'formations')
        );
    }

    public function storeTeacher(FormTeacherRequest $request)
    {
        $data_validated = $request->validated();

        Teacher::create($data_validated);

        return to_route('Admin.list-teacher')->with('success', "Le formateur {$request->LNameTeacher} {$request->FNameTeacher} a été enregistré avec succès");
    }

    public function updateTeacher(FormTeacherRequest $request, Teacher $teacher)
    {
        $data_validated = $request->validated();

        $teacher->update($data_validated);

        return to_route('Admin.list-teacher')->with('success', "Les informations du formateur {$teacher->LNameTeacher} {$teacher->FNameTeacher} ont été modifiées avec succès");
    }

    public function destroyTeacher(Teacher $teacher)
    {

        $teacher->delete();

        return to_route('Admin.list-teacher')->with('success', "Le formateur {$teacher->LNameTeacher} {$teacher->FNameTeacher} a été supprimé avec succès");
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

    // Fonction permettant de lister les différents utilisateurs présent dans la bdd. compact sert à transformer la variable $students en un tableau associatif
    public function index(): View
    {
        $students = Student::orderByDesc('MatStud')->paginate(6);
        $total_students = Student::count();
        $formations = Formation::query()->orderBy('NameFormation')->get(['NameFormation']);

        return view(
            'Espace Administrateur.Utilisateurs.Participant.liste_participant',
            compact('students', 'total_students', 'formations')
        );

    }

    // créer un étudiant
    public function store(FormStudentRequest $request)
    {

        $data_validated = $request->validated();
        // Après avoir validé les données on vérifie si le champ contient un fichier
        if ($request->hasfile('PhotoStud')) {
            // si c'est le cas on stock le fichier et on récupère son chemin relatif dans la valeur de Photostud
            $data_validated['PhotoStud'] = $request->file('PhotoStud')->store('students', 'public');
        }
        // puis on crée l'élément
        Student::create($data_validated);

        return to_route('Admin.create-student')->with('success', "L'Étudiant(e) $request->LNameStud $request->FNameStud est enregistré(e) avec succès");
    }

    public function update(FormStudentRequest $request, Student $student)
    {
        $data_validated = $request->validated();
        if ($request->hasfile('PhotoStud')) {
            if ($student->PhotoStud && Storage::disk('public')->exists($student->PhotoStud)) {
                Storage::disk('public')->delete($student->PhotoStud); // supprimer le fichier existant
            }

            $data_validated['PhotoStud'] = $request->file('PhotoStud')->store('students', 'public');
        }
        $student->update($data_validated);

        return to_route('Admin.list-student')->with('success', "Les informations de l'Étudiant(e) $student->LNameStud $student->FNameStud ont été modifiés(ées) avec succès");
    }

    public function destroy(Student $student)
    {
        // Supprimer la photo associée si elle existe
        if ($student->PhotoStud && Storage::disk('public')->exists($student->PhotoStud)) {
            Storage::disk('public')->delete($student->PhotoStud);
        }

        // Supprimer l'enregistrement en base de données
        $student->delete();

        return to_route('Admin.list-student')->with(
            'success',
            "L'Étudiant(e) {$student->LNameStud} {$student->FNameStud} a été supprimé(e) avec succès"
        );
    }
}
