<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\InscriptionEntrepriseController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\CompteRenduController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\ContactHistoriqueController;
use App\Http\Controllers\ContactPositionController;
use App\Http\Controllers\EquipeController;
use App\Http\Controllers\InteractionController;
use App\Http\Controllers\InterlocuteurController;
use App\Http\Controllers\MaJourneeController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\ProfilMotDePasseController;
use App\Http\Controllers\RelanceDirecteController;
use App\Http\Controllers\TacheController;
use App\Http\Controllers\VerificationDoublonController;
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
    | Contacts (pharmacies) — Phase 3
    |
    | Paramètres résolus à la main dans les contrôleurs (Contact::visiblePar),
    | jamais par binding implicite : l'isolation par agent n'est pas automatique
    | (§3.1). whereNumber verrouille les identifiants numériques — « nouveau » ne
    | peut donc pas être capté par la route {contact}.
    |----------------------------------------------------------------------
    */
    Route::get('/contacts', [ContactController::class, 'index'])->name('contacts.index');
    Route::get('/contacts/nouveau', [ContactController::class, 'create'])->name('contacts.create');
    Route::post('/contacts', [ContactController::class, 'store'])->name('contacts.store');

    Route::get('/contacts/{contact}', [ContactController::class, 'show'])->whereNumber('contact')->name('contacts.show');
    Route::get('/contacts/{contact}/historique', [ContactHistoriqueController::class, 'index'])->whereNumber('contact')->name('contacts.historique');
    Route::get('/contacts/{contact}/modifier', [ContactController::class, 'edit'])->whereNumber('contact')->name('contacts.edit');
    Route::patch('/contacts/{contact}', [ContactController::class, 'update'])->whereNumber('contact')->name('contacts.update');
    Route::delete('/contacts/{contact}', [ContactController::class, 'destroy'])->whereNumber('contact')->name('contacts.destroy');
    Route::post('/contacts/{contact}/restaurer', [ContactController::class, 'restore'])->whereNumber('contact')->name('contacts.restore');
    Route::patch('/contacts/{contact}/position', [ContactPositionController::class, 'update'])->whereNumber('contact')->name('contacts.position');

    Route::get('/contacts/{contact}/interlocuteurs/nouveau', [InterlocuteurController::class, 'create'])->whereNumber('contact')->name('interlocuteurs.create');
    Route::post('/contacts/{contact}/interlocuteurs', [InterlocuteurController::class, 'store'])->whereNumber('contact')->name('interlocuteurs.store');
    Route::get('/interlocuteurs/{interlocuteur}/modifier', [InterlocuteurController::class, 'edit'])->whereNumber('interlocuteur')->name('interlocuteurs.edit');
    Route::patch('/interlocuteurs/{interlocuteur}', [InterlocuteurController::class, 'update'])->whereNumber('interlocuteur')->name('interlocuteurs.update');
    Route::delete('/interlocuteurs/{interlocuteur}', [InterlocuteurController::class, 'destroy'])->whereNumber('interlocuteur')->name('interlocuteurs.destroy');

    /*
    |----------------------------------------------------------------------
    | Compte-rendu & corrections (interactions) — Phase 4
    |
    | Le compte-rendu depuis une fiche existante ; l'édition dans les 48 h et la
    | correction par ajout au-delà (§3.10). Aucune route de suppression : une
    | interaction ne s'efface jamais. Paramètres numériques verrouillés, résolus à
    | la main dans les contrôleurs (isolation par agent, §3.1).
    |----------------------------------------------------------------------
    */
    Route::get('/contacts/{contact}/compte-rendu', [CompteRenduController::class, 'create'])->whereNumber('contact')->name('comptes-rendus.create');
    Route::post('/contacts/{contact}/compte-rendu', [CompteRenduController::class, 'store'])->whereNumber('contact')->name('comptes-rendus.store');

    Route::get('/interactions/{interaction}/modifier', [InteractionController::class, 'edit'])->whereNumber('interaction')->name('interactions.edit');
    Route::patch('/interactions/{interaction}', [InteractionController::class, 'update'])->whereNumber('interaction')->name('interactions.update');
    Route::get('/interactions/{interaction}/correction', [InteractionController::class, 'correction'])->whereNumber('interaction')->name('interactions.correction');
    Route::post('/interactions/{interaction}/correction', [InteractionController::class, 'correctionStore'])->whereNumber('interaction')->name('interactions.correction.store');

    /*
    |----------------------------------------------------------------------
    | Relances — Phase 5
    |
    | Les deux gestes de Ma journée (faite, reportée) et la relance directe
    | depuis une fiche. Comme partout, paramètres numériques verrouillés et
    | résolus à la main dans les contrôleurs : l'isolation par utilisateur
    | assigné (Tache::visiblePar) n'est pas automatique, et une relance hors
    | périmètre doit donner un 404.
    |
    | Pas de route pour « Fait, avec un mot » : ce choix est un simple lien vers
    | le compte-rendu ci-dessus, avec ?relance= — c'est son enregistrement qui
    | clôt la relance.
    |----------------------------------------------------------------------
    */
    Route::post('/taches/{tache}/faite', [TacheController::class, 'faite'])->whereNumber('tache')->name('taches.faite');
    Route::post('/taches/{tache}/reporter', [TacheController::class, 'reporter'])->whereNumber('tache')->name('taches.reporter');

    Route::get('/contacts/{contact}/relances/nouvelle', [RelanceDirecteController::class, 'create'])->whereNumber('contact')->name('relances.create');
    Route::post('/contacts/{contact}/relances', [RelanceDirecteController::class, 'store'])->whereNumber('contact')->name('relances.store');

    // Vérification de doublon à la sortie d'un champ, limitée en fréquence (§5).
    Route::post('/verification/doublon', VerificationDoublonController::class)
        ->middleware('throttle:30,1')
        ->name('verification.doublon');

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
