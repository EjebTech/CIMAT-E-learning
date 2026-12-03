<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TeacherController;
use Illuminate\Support\Facades\Route;

// Authentification
Route::get('/', [LoginController::class, 'Connexion'])->name('Connexion');

Route::get('Inscription', [LoginController::class, 'Inscription'])->name('Inscription');

// **************Administrateur***********************//

// Exercice
Route::prefix('Admin')->name('Admin.')->group(function () {

    Route::get('/', [AdminController::class, 'DashboardAdmin'])->name('dashboard');

    Route::get('/Insert-exercise', [AdminController::class, 'InsertExercise'])->name('insert-exercise');

    Route::get('/Update-exercise', [AdminController::class, 'ListExercise'])->name('edit-exercise');

    Route::get('/Insert-correction', [AdminController::class, 'InsertCorrection'])->name('insert-correction');

    Route::get('/List-exercise', [AdminController::class, 'ListExercise'])->name('list-exercise');

    Route::post('/List-exercise', [AdminController::class, 'storeExercise'])->name('create-exercise');

    Route::put('/Update-exercise/{exercise}', [AdminController::class, 'updateExercise'])->name('update-exercise');

    Route::delete('/Delete-exercise/{exercise}', [AdminController::class, 'destroyExercise'])->name('delete-exercise');

    Route::get('/List-correction', [AdminController::class, 'ListCorrection'])->name('list-correction');

    // Formation et cours

    Route::get('/Courses', [AdminController::class, 'indexCourse'])->name('courses');

    Route::post('/Courses', [AdminController::class, 'storeCourse'])->name('create-course');

    Route::post('/Update-courses/{course}', [AdminController::class, 'updateCourse'])->name('update-course');

    Route::delete('/Delete-courses/{course}', [AdminController::class, 'destroyCourse'])->name('delete-course');

    Route::get('/Programs', [AdminController::class, 'indexFormation'])->name('programs');

    Route::post('/Programs', [AdminController::class, 'storeFormation'])->name('create-program');

    Route::post('/Update-programs/{formation}', [AdminController::class, 'updateFormation'])->name('update-program');

    Route::delete('/Delete-programs/{formation}', [AdminController::class, 'destroyFormation'])->name('delete-program');

    Route::get('/Programs/Modules', [AdminController::class, 'indexModules'])->name('modules');

    Route::post('/Programs/Modules', [AdminController::class, 'storeModule'])->name('create-module');

    Route::post('/Update-modules/{module}', [AdminController::class, 'updateModule'])->name('update-module');

    Route::delete('/Delete-modules/{module}', [AdminController::class, 'destroyModule'])->name('delete-module');

    // Groupes

    Route::get('/Groups', [AdminController::class, 'Groups'])->name('groups');

    Route::post('/Groups', [AdminController::class, 'InsertGroups'])->name('insert-groups');

    Route::delete('/Groups/{group}', [AdminController::class, 'DeleteGroups'])->name('delete-groups');

    Route::put('/Groups/{group}', [AdminController::class, 'UpdateGroups'])->name('update-groups');

    Route::get('/Assign-student', [AdminController::class, 'AssignStudents'])->name('assign-student');

    // Utilisateurs

    Route::post('/Insert-admin', [AdminController::class, 'InsertAdmin'])->name('insert-admin');

    Route::get('/List-admin', [AdminController::class, 'ListAdmin'])->name('list-admin');

    Route::put('/Update-admin/{admin}', [AdminController::class, 'UpdateAdmin'])->name('update-admin');

    Route::delete('/Delete-admin/{Admin}', [AdminController::class, 'DeleteAdmin'])->name('delete-admin');

    Route::get('/Insert-teacher', [AdminController::class, 'InsertTeacher'])->name('insert-teacher');

    Route::get('/List-teacher', [AdminController::class, 'indexTeacher'])->name('list-teacher');

    Route::post('/List-teacher', [AdminController::class, 'storeTeacher'])->name('create-teacher');

    Route::post('/Update-teacher/{teacher}', [AdminController::class, 'updateTeacher'])->name('update-teacher');

    Route::delete('/Delete-teacher/{teacher}', [AdminController::class, 'destroyTeacher'])->name('delete-teacher');

    Route::get('/Insert-student', [AdminController::class, 'InsertStudent'])->name('insert-student');

    Route::get('/List-student', [AdminController::class, 'index'])->name('list-student'); // afficher les etudiants

    Route::post('/List-student', [AdminController::class, 'store'])->name('create-student'); // créer un etudiant

    Route::post('/Update-student/{student}', [AdminController::class, 'update'])->name('update-student'); // Modifier un etudiant

    Route::delete('/Admin/Delete-student/{student}', [AdminController::class, 'destroy'])->name('delete-student');

    // Visioconférece

    Route::get('/Videoconference', [AdminController::class, 'VideoConference'])->name('videoconference');

    Route::get('/Organize-Videoconference', [AdminController::class, 'InsertVideoConference'])->name('organize-videoconference');

});

//      **************Apprenant***********************//

// Cours
Route::prefix('Student')->name('Student.')->group(function () {
    Route::get('/', [StudentController::class, 'Dashboard'])->name('dashboard');

    Route::get('/Insert', [StudentController::class, 'store']);

    Route::get('/Delete', [StudentController::class, 'delete']);

    Route::get('/Programs&Courses', [StudentController::class, 'Courses'])->name('programs&courses');

    Route::get('/Courses-file', [StudentController::class, 'CoursesFile'])->name('courses-file');

    // Evaluation
    Route::get('/Homework&Corrections', [StudentController::class, 'Homeworks'])->name('homework&correction');

    Route::get('/Corrections', [StudentController::class, 'Corrections'])->name('corrections');

    // Formateur
    Route::get('/List-Teachers', [StudentController::class, 'Teachers'])->name('teachers');

    // Visioconférence
    Route::get('/Videoconference', [StudentController::class, 'Videoconference'])->name('videoconference');

    // Résultats
    Route::get('/Results', [StudentController::class, 'Results'])->name('results');

    // Annonces et événements
    Route::get('/Announcements', [StudentController::class, 'Announcements'])->name('announcements');

    // Profil
    Route::get('/Profile', [StudentController::class, 'Profile'])->name('profile');

    Route::put('/Profile', [StudentController::class, 'UpdateProfile'])->name('profile.update');
});

//                                             **************Formateur***********************//

// Evaluation
Route::prefix('Teacher')->name('Teacher.')->group(function () {
    Route::get('/', [TeacherController::class, 'DashboardTeacher'])->name('dashboard');

    Route::get('/Insert', [TeacherController::class, 'store']);
    Route::get('/Delete', [TeacherController::class, 'delete']);

    // Evaluation
    Route::get('/Devoirs-et-evaluations', [TeacherController::class, 'ListExercise'])->name('evaluations');

    Route::get('/Devoirs-et-evaluations/Ajouter', [TeacherController::class, 'InsertExercise'])->name('evaluations.create');

    Route::get('/Corrections', [TeacherController::class, 'ListCorrection'])->name('corrections');

    Route::get('/Insert-correction', [TeacherController::class, 'InsertCorrection'])->name('insert-correction');

    // Formation et cours
    Route::get('/Cours-et-ressources', [TeacherController::class, 'Courses'])->name('resources');

    Route::get('/Cours-et-ressources/Ajouter', [TeacherController::class, 'InsertCourses'])->name('resources.create');

    Route::get('/Formations', [TeacherController::class, 'Programs'])->name('programs');

    Route::get('/Cours-et-ressources/Fichiers', [TeacherController::class, 'CoursesFIle'])->name('resources.files');

    Route::get('/Cours-et-ressources/Fichiers/Ajouter', [TeacherController::class, 'InsertCoursesFile'])->name('resources.files.create');

    Route::get('/Cours-et-ressources/Videos', [TeacherController::class, 'Video'])->name('resources.videos');

    Route::get('/Cours-et-ressources/Videos/Ajouter', [TeacherController::class, 'InsertVideo'])->name('resources.videos.create');

    // Groupe
    Route::get('/Mes-groupes', [TeacherController::class, 'Groups'])->name('groups');

    // Visioconférence
    Route::get('/Visioconferences', [TeacherController::class, 'Videoconference'])->name('videoconference');

    Route::get('/Visioconferences/Ajouter', [TeacherController::class, 'InsertVideoconference'])->name('videoconference.create');

    // profil

    Route::get('/Profil', [TeacherController::class, 'Profil'])->name('profil');
});
