<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\EleveController;
use App\Http\Controllers\GestionController;
use App\Http\Controllers\ProfController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::view('/connexion', 'connexion')->name('login');
    Route::post('/connexion', [AuthController::class, 'connecter'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/deconnexion', [AuthController::class, 'deconnecter'])->name('deconnexion');
    Route::get('/', fn () => redirect()->route(auth()->user()->estEnseignant() ? 'prof.tableau' : 'accueil'));

    Route::middleware('role:eleve')->group(function () {
        Route::get('/parcours', [EleveController::class, 'accueil'])->name('accueil');
        Route::get('/progres', [EleveController::class, 'progres'])->name('progres');
        Route::get('/etape/{module}', [EleveController::class, 'lecon'])->name('lecon');
        Route::post('/etape/{module}', [EleveController::class, 'commencer'])->name('commencer');
        Route::get('/jouer/{tentative}', [EleveController::class, 'jouer'])->name('jouer');
        Route::post('/jouer/{tentative}/{exercice}', [EleveController::class, 'repondre'])->name('repondre');
        Route::post('/jouer/{tentative}', [EleveController::class, 'terminer'])->name('terminer');
        Route::get('/resultat/{tentative}', [EleveController::class, 'resultat'])->name('resultat');
    });

    Route::middleware('role:enseignant')->prefix('enseignant')->name('prof.')->group(function () {
        Route::get('/', [ProfController::class, 'tableau'])->name('tableau');
        Route::get('/profil', [GestionController::class, 'profil'])->name('profil');
        Route::put('/profil', [GestionController::class, 'modifierProfil'])->name('profil.modifier');
        Route::get('/eleves', [GestionController::class, 'eleves'])->name('eleves');
        Route::post('/eleves', [GestionController::class, 'ajouterEleve'])->name('eleves.ajouter');
        Route::put('/eleves/{eleve}', [GestionController::class, 'modifierEleve'])->name('eleves.modifier');
        Route::delete('/eleves/{eleve}', [GestionController::class, 'supprimerEleve'])->name('eleves.supprimer');
        Route::post('/classes', [GestionController::class, 'ajouterClasse'])->name('classes.ajouter');
        Route::put('/classes/{classe}', [GestionController::class, 'modifierClasse'])->name('classes.modifier');
        Route::delete('/classes/{classe}', [GestionController::class, 'supprimerClasse'])->name('classes.supprimer');
        Route::get('/eleves/{eleve}', [ProfController::class, 'eleve'])->name('eleve');
        Route::get('/contenus', [ProfController::class, 'contenus'])->name('contenus');
        Route::post('/contenus', [ProfController::class, 'generer'])->name('generer');
        Route::get('/contenus/{lot}', [ProfController::class, 'lot'])->name('lot');
        Route::post('/contenus/{lot}', [ProfController::class, 'evaluer'])->name('evaluer');
        Route::get('/exercices', [ProfController::class, 'exercices'])->name('exercices');
        Route::post('/exercices', [ProfController::class, 'ajouterExercice'])->name('exercice.ajouter');
        Route::get('/guide', [ProfController::class, 'guide'])->name('guide');
        Route::put('/exercices/{exercice}', [ProfController::class, 'modifier'])->name('exercice.modifier');
        Route::delete('/exercices/{exercice}', [ProfController::class, 'retirer'])->name('exercice.retirer');
    });
});
