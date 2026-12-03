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

// Évaluations
Route::prefix('Admin')->name('Administrateur.')->group(function () {

    Route::get('/', [AdminController::class, 'DashboardAdmin'])->name('tableau-de-bord');

    Route::get('/Insert-evaluation', [AdminController::class, 'InsertEvaluation'])->name('formulaire-creation-evaluation');

    Route::get('/Update-evaluation', [AdminController::class, 'ListEvaluation'])->name('formulaire-modification-evaluation');

    Route::get('/Insert-correction', [AdminController::class, 'InsertCorrection'])->name('formulaire-creation-correction');

    Route::get('/List-evaluation', [AdminController::class, 'ListEvaluation'])->name('liste-evaluations');

    Route::post('/List-evaluation', [AdminController::class, 'storeEvaluation'])->name('creer-evaluation');

    Route::put('/Update-evaluation/{exercise}', [AdminController::class, 'updateEvaluation'])->name('modifier-evaluation');

    Route::delete('/Delete-evaluation/{exercise}', [AdminController::class, 'destroyEvaluation'])->name('supprimer-evaluation');

    Route::get('/List-correction', [AdminController::class, 'ListCorrection'])->name('liste-corrections');

    // Formation et cours

    Route::get('/Courses', [AdminController::class, 'indexCourse'])->name('cours');

    Route::post('/Courses', [AdminController::class, 'storeCourse'])->name('creer-cours');

    Route::post('/Update-courses/{course}', [AdminController::class, 'updateCourse'])->name('modifier-cours');

    Route::delete('/Delete-courses/{course}', [AdminController::class, 'destroyCourse'])->name('supprimer-cours');

    Route::get('/Programs', [AdminController::class, 'indexFormation'])->name('formations');

    Route::post('/Programs', [AdminController::class, 'storeFormation'])->name('creer-formation');

    Route::post('/Update-programs/{formation}', [AdminController::class, 'updateFormation'])->name('modifier-formation');

    Route::delete('/Delete-programs/{formation}', [AdminController::class, 'destroyFormation'])->name('supprimer-formation');

    Route::get('/Programs/Modules', [AdminController::class, 'indexModules'])->name('modules');

    Route::post('/Programs/Modules', [AdminController::class, 'storeModule'])->name('creer-module');

    Route::post('/Update-modules/{module}', [AdminController::class, 'updateModule'])->name('modifier-module');

    Route::delete('/Delete-modules/{module}', [AdminController::class, 'destroyModule'])->name('supprimer-module');

    // Groupes

    Route::get('/Groups', [AdminController::class, 'Groups'])->name('groupes');

    Route::post('/Groups', [AdminController::class, 'InsertGroups'])->name('creer-groupe');

    Route::delete('/Groups/{group}', [AdminController::class, 'DeleteGroups'])->name('supprimer-groupe');

    Route::put('/Groups/{group}', [AdminController::class, 'UpdateGroups'])->name('modifier-groupe');

    Route::get('/Assign-student', [AdminController::class, 'AssignStudents'])->name('affecter-etudiants');

    // Utilisateurs

    Route::post('/Insert-admin', [AdminController::class, 'InsertAdmin'])->name('creer-administrateur');

    Route::get('/List-admin', [AdminController::class, 'ListAdmin'])->name('liste-administrateurs');

    Route::put('/Update-admin/{admin}', [AdminController::class, 'UpdateAdmin'])->name('modifier-administrateur');

    Route::delete('/Delete-admin/{Admin}', [AdminController::class, 'DeleteAdmin'])->name('supprimer-administrateur');

    Route::get('/Insert-teacher', [AdminController::class, 'InsertTeacher'])->name('formulaire-professeur');

    Route::get('/List-teacher', [AdminController::class, 'indexTeacher'])->name('liste-professeurs');

    Route::post('/List-teacher', [AdminController::class, 'storeTeacher'])->name('creer-professeur');

    Route::post('/Update-teacher/{teacher}', [AdminController::class, 'updateTeacher'])->name('modifier-professeur');

    Route::delete('/Delete-teacher/{teacher}', [AdminController::class, 'destroyTeacher'])->name('supprimer-professeur');

    Route::get('/Insert-student', [AdminController::class, 'InsertStudent'])->name('formulaire-etudiant');

    Route::get('/List-student', [AdminController::class, 'index'])->name('liste-etudiants'); // afficher les etudiants

    Route::post('/List-student', [AdminController::class, 'store'])->name('creer-etudiant'); // créer un etudiant

    Route::post('/Update-student/{student}', [AdminController::class, 'update'])->name('modifier-etudiant'); // Modifier un etudiant

    Route::delete('/Admin/Delete-student/{student}', [AdminController::class, 'destroy'])->name('supprimer-etudiant');

    // Visioconférece

    Route::get('/Videoconference', [AdminController::class, 'VideoConference'])->name('visioconference');

    Route::get('/Organize-Videoconference', [AdminController::class, 'InsertVideoConference'])->name('organiser-visioconference');

});

//      **************Apprenant***********************//

// Cours
Route::prefix('Student')->name('Etudiant.')->group(function () {
    Route::get('/', [StudentController::class, 'Dashboard'])->name('tableau-de-bord');

    Route::get('/Insert', [StudentController::class, 'store']);

    Route::get('/Delete', [StudentController::class, 'delete']);

    Route::get('/Programs&Courses', [StudentController::class, 'Courses'])->name('formations-et-cours');

    Route::get('/Courses-file', [StudentController::class, 'CoursesFile'])->name('fichiers-cours');

    // Evaluation
    Route::get('/Homework&Corrections', [StudentController::class, 'Homeworks'])->name('evaluations-et-corrections');

    Route::get('/Corrections', [StudentController::class, 'Corrections'])->name('corrections');

    // Formateur
    Route::get('/List-Teachers', [StudentController::class, 'Teachers'])->name('professeurs');

    // Visioconférence
    Route::get('/Videoconference', [StudentController::class, 'Videoconference'])->name('visioconference');

    // Résultats
    Route::get('/Results', [StudentController::class, 'Results'])->name('resultats');

    // Annonces et événements
    Route::get('/Announcements', [StudentController::class, 'Announcements'])->name('annonces');

    // Profil
    Route::get('/Profile', [StudentController::class, 'Profile'])->name('profil');

    Route::put('/Profile', [StudentController::class, 'UpdateProfile'])->name('profil.modifier');
});

//                                             **************Formateur***********************//

// Evaluation
Route::prefix('Teacher')->name('Professeur.')->group(function () {
    Route::get('/', [TeacherController::class, 'DashboardTeacher'])->name('tableau-de-bord');

    Route::get('/Insert', [TeacherController::class, 'store']);
    Route::get('/Delete', [TeacherController::class, 'delete']);

    // Evaluation
    Route::get('/Devoirs-et-evaluations', [TeacherController::class, 'ListExercise'])->name('evaluations');

    Route::get('/Devoirs-et-evaluations/Ajouter', [TeacherController::class, 'InsertExercise'])->name('evaluations.creer');

    Route::get('/Corrections', [TeacherController::class, 'ListCorrection'])->name('corrections');

    Route::get('/Insert-correction', [TeacherController::class, 'InsertCorrection'])->name('creer-correction');

    // Formation et cours
    Route::get('/Cours-et-ressources', [TeacherController::class, 'Courses'])->name('cours-et-ressources');

    Route::get('/Cours-et-ressources/Ajouter', [TeacherController::class, 'InsertCourses'])->name('cours-et-ressources.creer');

    Route::get('/Formations', [TeacherController::class, 'Programs'])->name('formations');

    Route::get('/Cours-et-ressources/Fichiers', [TeacherController::class, 'CoursesFIle'])->name('cours-et-ressources.fichiers');

    Route::get('/Cours-et-ressources/Fichiers/Ajouter', [TeacherController::class, 'InsertCoursesFile'])->name('cours-et-ressources.fichiers.creer');

    Route::get('/Cours-et-ressources/Videos', [TeacherController::class, 'Video'])->name('cours-et-ressources.videos');

    Route::get('/Cours-et-ressources/Videos/Ajouter', [TeacherController::class, 'InsertVideo'])->name('cours-et-ressources.videos.creer');

    // Groupe
    Route::get('/Mes-groupes', [TeacherController::class, 'Groups'])->name('groupes');

    // Visioconférence
    Route::get('/Visioconferences', [TeacherController::class, 'Videoconference'])->name('visioconference');

    Route::get('/Visioconferences/Ajouter', [TeacherController::class, 'InsertVideoconference'])->name('visioconference.creer');

    // profil

    Route::get('/Profil', [TeacherController::class, 'Profil'])->name('profil');
});
