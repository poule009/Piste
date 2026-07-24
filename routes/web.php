<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\InscriptionEntrepriseController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\EquipeController;
use App\Http\Controllers\MaJourneeController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\ProfilMotDePasseController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes publiques — visiteurs non authentifiés uniquement (middleware guest)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/connexion', [AuthenticatedSessionController::class, 'create'])->name('connexion');
    Route::post('/connexion', [AuthenticatedSessionController::class, 'store'])->name('connexion.store');

    Route::get('/inscription', [InscriptionEntrepriseController::class, 'create'])->name('inscription');
    Route::post('/inscription', [InscriptionEntrepriseController::class, 'store'])->name('inscription.store');

    Route::get('/mot-de-passe/oubli', [PasswordResetLinkController::class, 'create'])->name('mot-de-passe.oubli');
    Route::post('/mot-de-passe/oubli', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:3,1') // 3 demandes/min/IP (anti-abus + anti-énumération)
        ->name('mot-de-passe.lien');

    Route::get('/mot-de-passe/reinitialiser/{token}', [NewPasswordController::class, 'create'])->name('mot-de-passe.reinitialiser');
    Route::post('/mot-de-passe/reinitialiser', [NewPasswordController::class, 'store'])->name('mot-de-passe.update');
});

/*
|--------------------------------------------------------------------------
| Routes authentifiées
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/', [MaJourneeController::class, 'index'])->name('ma-journee');

    Route::post('/deconnexion', [AuthenticatedSessionController::class, 'destroy'])->name('deconnexion');

    Route::get('/profil', [ProfilController::class, 'index'])->name('profil');
    Route::patch('/profil', [ProfilController::class, 'update'])->name('profil.update');

    Route::get('/profil/mot-de-passe', [ProfilMotDePasseController::class, 'edit'])->name('profil.mot-de-passe');
    Route::put('/profil/mot-de-passe', [ProfilMotDePasseController::class, 'update'])->name('profil.mot-de-passe.update');

    /*
    |----------------------------------------------------------------------
    | Réservé au responsable (rôle + entreprise tous deux vérifiés)
    |----------------------------------------------------------------------
    */
    Route::middleware('responsable')->group(function () {
        Route::get('/equipe', [EquipeController::class, 'index'])->name('equipe.index');
        Route::get('/equipe/nouveau', [EquipeController::class, 'create'])->name('equipe.create');
        Route::post('/equipe', [EquipeController::class, 'store'])->name('equipe.store');

        // Écran « mot de passe provisoire » (screen 8), alimenté par flash, une
        // seule fois. Voir EquipeController::motDePasseProvisoire().
        Route::get('/equipe/mot-de-passe-provisoire', [EquipeController::class, 'motDePasseProvisoire'])
            ->name('equipe.mot-de-passe-provisoire');

        Route::post('/equipe/{utilisateur}/reinitialiser', [EquipeController::class, 'reinitialiser'])
            ->name('equipe.reinitialiser');
    });
});
