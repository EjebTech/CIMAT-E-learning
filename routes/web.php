<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TeacherController;
use App\Http\Middleware\SetStudentContext;
use App\Http\Middleware\SetTeacherContext;
use Illuminate\Support\Facades\Route;

// Authentification
Route::get('/', [LoginController::class, 'connexion'])->name('Connexion');

Route::post('/', [LoginController::class, 'authentifier'])->name('connexion.envoyer');

Route::post('/deconnexion', [LoginController::class, 'deconnecter'])->name('Deconnexion');

// **************Administrateur***********************//

// Évaluations
Route::prefix('Admin')->middleware('auth:admin')->name('Administrateur.')->group(function () {

    Route::get('/', [AdminController::class, 'DashboardAdmin'])->name('tableau-de-bord');

    Route::get('/Insert-evaluation', [AdminController::class, 'InsertEvaluation'])->name('formulaire-creation-evaluation');

    Route::get('/Update-evaluation', [AdminController::class, 'ListEvaluation'])->name('formulaire-modification-evaluation');

    Route::get('/Insert-correction', [AdminController::class, 'InsertCorrection'])->name('formulaire-creation-correction');

    Route::get('/List-evaluation', [AdminController::class, 'ListEvaluation'])->name('liste-evaluations');

    Route::post('/List-evaluation', [AdminController::class, 'storeEvaluation'])->name('creer-evaluation');

    Route::put('/Update-evaluation/{exercise}', [AdminController::class, 'updateEvaluation'])->name('modifier-evaluation');

    Route::delete('/Delete-evaluation/{exercise}', [AdminController::class, 'destroyEvaluation'])->name('supprimer-evaluation');

    Route::get('/List-correction', [AdminController::class, 'ListCorrection'])->name('liste-corrections');

    Route::post('/Rendus/{rendu}/Correction', [AdminController::class, 'storeCorrection'])->name('enregistrer-correction');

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

    Route::get('/Groups/Create', [AdminController::class, 'createGroup'])->name('formulaire-creation-groupe');

    Route::post('/Groups', [AdminController::class, 'storeGroup'])->name('creer-groupe');

    Route::delete('/Groups/{group}', [AdminController::class, 'DeleteGroups'])->name('supprimer-groupe');

    Route::put('/Groups/{group}', [AdminController::class, 'UpdateGroups'])->name('modifier-groupe');

    Route::get('/Groups/{group}/Students', [AdminController::class, 'groupStudents'])->name('etudiants-du-groupe');

    Route::post('/Groups/{group}/Students', [AdminController::class, 'addStudentsToGroup'])->name('ajouter-etudiants');

    Route::post('/Groups/{group}/Students/{student}/Move', [AdminController::class, 'moveStudent'])->name('deplacer-etudiant');

    Route::delete('/Groups/{group}/Students/{student}', [AdminController::class, 'removeStudent'])->name('retirer-etudiant');

    Route::get('/Groups/{group}/Teachers', [AdminController::class, 'groupTeachers'])->name('professeurs-du-groupe');

    Route::post('/Groups/{group}/Teachers/{module}', [AdminController::class, 'changeModuleTeacher'])->name('changer-professeur-module');

    Route::delete('/Groups/{group}/Teachers/{module}', [AdminController::class, 'removeModuleTeacher'])->name('retirer-professeur-module');

    Route::delete('/Groups/{group}/Unassigned-teachers/{teacher}', [AdminController::class, 'removeGroupTeacher'])->name('retirer-professeur-du-groupe');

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

    Route::get('/Student/{student}/Path', [AdminController::class, 'studentPath'])->name('parcours-etudiant');

    Route::get('/List-student', [AdminController::class, 'index'])->name('liste-etudiants'); // afficher les etudiants

    Route::post('/List-student', [AdminController::class, 'store'])->name('creer-etudiant'); // créer un etudiant

    Route::post('/Update-student/{student}', [AdminController::class, 'update'])->name('modifier-etudiant'); // Modifier un etudiant

    Route::delete('/Admin/Delete-student/{student}', [AdminController::class, 'destroy'])->name('supprimer-etudiant');

    // Visioconférece

    Route::get('/Videoconference', [AdminController::class, 'VideoConference'])->name('visioconference');

    Route::get('/Organize-Videoconference', [AdminController::class, 'InsertVideoConference'])->name('organiser-visioconference');

});

//      **************Apprenant***********************//

// L'étudiant est celui qui est connecté : aucun matricule dans l'URL.
Route::prefix('Student')
    ->middleware(['auth:etudiant', SetStudentContext::class])
    ->name('Etudiant.')
    ->group(function () {
        Route::get('/', [StudentController::class, 'Dashboard'])->name('tableau-de-bord');

        Route::get('/Programs&Courses', [StudentController::class, 'Courses'])->name('formations-et-cours');

        // Evaluation
        Route::get('/Homework&Corrections', [StudentController::class, 'Homeworks'])->name('evaluations-et-corrections');

        Route::post('/Homework/{evaluation}/Submission', [StudentController::class, 'storeSubmission'])->name('rendus.creer');

        Route::put('/Submissions/{rendu}', [StudentController::class, 'updateSubmission'])->name('rendus.modifier');

        Route::delete('/Submissions/{rendu}', [StudentController::class, 'destroySubmission'])->name('rendus.supprimer');

        Route::get('/Published-Solutions', [StudentController::class, 'Solutions'])->name('corriges');

        // Visioconférence
        Route::get('/Videoconference', [StudentController::class, 'Videoconference'])->name('visioconference');

        // Résultats
        Route::get('/Results', [StudentController::class, 'Results'])->name('resultats');

        Route::get('/Results/Bulletins/{group}', [StudentController::class, 'Bulletin'])->name('bulletins.voir');

        Route::get('/Results/Bulletins/{group}/Pdf', [StudentController::class, 'BulletinPdf'])->name('bulletins.pdf');

        // Annonces et événements
        Route::get('/Announcements', [StudentController::class, 'Announcements'])->name('annonces');

        // Profil
        Route::get('/Profile', [StudentController::class, 'Profile'])->name('profil');

        Route::put('/Profile', [StudentController::class, 'UpdateProfile'])->name('profil.modifier');
    });

//                                             **************Formateur***********************//

// Le formateur est celui qui est connecté : aucun matricule dans l'URL.
Route::prefix('Teacher')
    ->middleware(['auth:prof', SetTeacherContext::class])
    ->name('Professeur.')
    ->group(function () {
        Route::get('/', [TeacherController::class, 'DashboardTeacher'])->name('tableau-de-bord');

        // Evaluation
        Route::get('/Devoirs-et-evaluations', [TeacherController::class, 'ListExercise'])->name('evaluations');

        Route::get('/Travaux-rendus', [TeacherController::class, 'Submissions'])->name('rendus');

        Route::post('/Devoirs-et-evaluations', [TeacherController::class, 'storeEvaluation'])->name('evaluations.creer');

        Route::put('/Devoirs-et-evaluations/{evaluation}', [TeacherController::class, 'updateEvaluation'])->name('evaluations.modifier');

        Route::delete('/Devoirs-et-evaluations/{evaluation}', [TeacherController::class, 'destroyEvaluation'])->name('evaluations.supprimer');

        Route::post('/Rendus/{rendu}/Correction', [TeacherController::class, 'storeCorrection'])->name('corrections.enregistrer');

        Route::get('/Bilan', [TeacherController::class, 'Bilan'])->name('bilan');

        Route::post('/Mes-groupes/{group}/Terminer', [TeacherController::class, 'finishGroup'])->name('groupes.terminer');

        Route::post('/Mes-groupes/{group}/Annuler-fin', [TeacherController::class, 'cancelFinishGroup'])->name('groupes.annuler-fin');

        Route::post('/Devoirs-et-evaluations/{evaluation}/Fichier-correction', [TeacherController::class, 'storeCorrectionFile'])->name('evaluations.corrige');

        // Formation et cours
        Route::get('/Cours-et-ressources', [TeacherController::class, 'Courses'])->name('cours-et-ressources');

        Route::post('/Cours-et-ressources', [TeacherController::class, 'storeCourse'])->name('cours-et-ressources.creer');

        Route::put('/Cours-et-ressources/{course}', [TeacherController::class, 'updateCourse'])->name('cours-et-ressources.modifier');

        Route::delete('/Cours-et-ressources/{course}', [TeacherController::class, 'destroyCourse'])->name('cours-et-ressources.supprimer');

        // Groupe
        Route::get('/Mes-groupes', [TeacherController::class, 'Groups'])->name('groupes');

        // Visioconférence
        Route::get('/Visioconferences', [TeacherController::class, 'Videoconference'])->name('visioconference');

        Route::get('/Visioconferences/Ajouter', [TeacherController::class, 'InsertVideoconference'])->name('visioconference.creer');

        // profil
        Route::get('/Profil', [TeacherController::class, 'Profil'])->name('profil');

        Route::put('/Profil', [TeacherController::class, 'updateProfil'])->name('profil.modifier');
    });
