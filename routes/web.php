<?php

use App\Http\Controllers\AgentController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\InscriptionEntrepriseController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\CarteController;
use App\Http\Controllers\CompteRenduController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\ContactHistoriqueController;
use App\Http\Controllers\ContactPositionController;
use App\Http\Controllers\ContactRestaurationController;
use App\Http\Controllers\DoublonFusionController;
use App\Http\Controllers\EmailController;
use App\Http\Controllers\EntrepriseReglagesController;
use App\Http\Controllers\EquipeController;
use App\Http\Controllers\InteractionController;
use App\Http\Controllers\InterlocuteurController;
use App\Http\Controllers\MaJourneeController;
use App\Http\Controllers\ModeleEmailController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\ProfilMotDePasseController;
use App\Http\Controllers\ProximiteController;
use App\Http\Controllers\ReassignationController;
use App\Http\Controllers\RelanceDirecteController;
use App\Http\Controllers\TableauDeBordController;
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

    /*
    |----------------------------------------------------------------------
    | La présentation — Phase 10
    |
    | Deux GET pour la même séquence de cinq écrans : `onboarding.index` est
    | l'ouverture automatique de la première connexion (voir le middleware
    | [[ADejaVuLaPresentation]]), `onboarding.revoir` la re-consultation depuis
    | le Profil — celle-ci n'écrit rien.
    |
    | `onboarding.termine` est la seule écriture : elle marque `onboarding_vu`,
    | qu'on ait lu les cinq écrans ou cliqué « Passer » (§2.3).
    |----------------------------------------------------------------------
    */
    Route::get('/bienvenue', [OnboardingController::class, 'index'])->name('onboarding.index');
    Route::post('/bienvenue/termine', [OnboardingController::class, 'termine'])->name('onboarding.termine');
    Route::get('/profil/presentation', [OnboardingController::class, 'revoir'])->name('onboarding.revoir');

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

    /*
    |----------------------------------------------------------------------
    | Emails de suivi — Phase 6
    |
    | Piste N'ENVOIE RIEN : ces routes préparent un destinataire, un sujet et un
    | corps, et rendent un lien `mailto:` que l'application mail du téléphone
    | ouvre. Il n'y a donc AUCUNE route d'envoi — l'ouverture du lien est l'
    | affaire du navigateur, pas du serveur — et rien n'est écrit dans
    | `emails_envoyes`, table laissée en sommeil (§2).
    |
    | `emails.consigner` est la seule route qui écrit : elle enregistre, à la
    | demande de l'utilisateur, la ligne d'historique « Email envoyé à … ».
    |
    | Comme partout, paramètres numériques verrouillés et résolus à la main dans
    | le contrôleur : contact visible par l'agent, interlocuteur appartenant à ce
    | contact, modèle appartenant à cet utilisateur.
    |----------------------------------------------------------------------
    */
    Route::get('/contacts/{contact}/email', [EmailController::class, 'choix'])->whereNumber('contact')->name('emails.choix');
    Route::get('/contacts/{contact}/email/ecrire', [EmailController::class, 'ecrire'])->whereNumber('contact')->name('emails.ecrire');
    Route::post('/contacts/{contact}/email/consigner', [EmailController::class, 'consigner'])->whereNumber('contact')->name('emails.consigner');
    Route::get('/contacts/{contact}/email/adresse/{interlocuteur}', [EmailController::class, 'adresse'])
        ->whereNumber('contact')->whereNumber('interlocuteur')->name('emails.adresse');
    Route::patch('/interlocuteurs/{interlocuteur}/email', [EmailController::class, 'enregistrerAdresse'])
        ->whereNumber('interlocuteur')->name('interlocuteurs.email');

    /*
    |----------------------------------------------------------------------
    | Modèles d'email personnels — Phase 6
    |
    | Sous /profil : la gestion à froid des modèles est une affaire de réglage,
    | pas un cinquième onglet. La barre du bas garde ses quatre entrées.
    | Les modèles sont PERSONNELS : celui d'un collègue donne un 404.
    |----------------------------------------------------------------------
    */
    Route::get('/profil/modeles', [ModeleEmailController::class, 'index'])->name('modeles.index');
    Route::get('/profil/modeles/nouveau', [ModeleEmailController::class, 'create'])->name('modeles.create');
    Route::post('/profil/modeles', [ModeleEmailController::class, 'store'])->name('modeles.store');
    Route::get('/profil/modeles/{modele}/modifier', [ModeleEmailController::class, 'edit'])->whereNumber('modele')->name('modeles.edit');
    Route::patch('/profil/modeles/{modele}', [ModeleEmailController::class, 'update'])->whereNumber('modele')->name('modeles.update');
    Route::delete('/profil/modeles/{modele}', [ModeleEmailController::class, 'destroy'])->whereNumber('modele')->name('modeles.destroy');

    /*
    |----------------------------------------------------------------------
    | Carte & déplacement — Phase 7
    |
    | Réservées aux modes de travail `terrain` et `mixte` : le commercial
    | exclusivement au téléphone n'a pas l'onglet, et n'a pas non plus les routes
    | (§2). Masquer un lien n'a jamais protégé une URL — d'où le middleware.
    |
    | `carte.donnees` alimente Leaflet en JSON. Elle ne reçoit AUCUNE coordonnée
    | d'utilisateur : le serveur ignore où se trouve le commercial, et les
    | distances de la carte se calculent sur l'appareil (§4.6).
    |
    | `carte.proximite` fait exception et reçoit `lat`/`lon` — le temps d'une
    | requête, pour trier. Rien n'en est écrit nulle part : voir l'en-tête de
    | [[ProximiteController]], qui documente ce qu'on en fait et ce qu'on n'en
    | fait pas.
    |
    | Aucune route d'écriture dans tout ce bloc : la carte ne crée pas de
    | pharmacie (§9) et ne modifie rien. Elle regarde.
    |----------------------------------------------------------------------
    */
    Route::middleware('carte')->group(function () {
        Route::get('/carte', [CarteController::class, 'index'])->name('carte');
        Route::get('/carte/proximite', ProximiteController::class)->name('carte.proximite');
        Route::get('/carte/sans-position', [CarteController::class, 'sansPosition'])->name('carte.sans-position');
        Route::get('/carte/donnees', [CarteController::class, 'donnees'])->name('carte.donnees');
    });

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
        /*
        |------------------------------------------------------------------
        | Réglages d'entreprise — Phase 11
        |
        | Le vocabulaire de la cible se corrige ici, une fois l'entreprise
        | créée. Réservé au responsable, comme le reste de ce qui engage
        | l'entreprise entière : ce mot s'affiche sur les écrans de TOUS ses
        | commerciaux, ce n'est pas un réglage personnel.
        |
        | Aucun identifiant d'entreprise dans l'URL : le contrôleur ne peut
        | modifier que celle de l'utilisateur connecté.
        |------------------------------------------------------------------
        */
        Route::get('/entreprise/reglages', [EntrepriseReglagesController::class, 'index'])->name('entreprise.reglages');
        Route::patch('/entreprise/reglages', [EntrepriseReglagesController::class, 'update'])->name('entreprise.reglages.update');

        Route::get('/equipe', [EquipeController::class, 'index'])->name('equipe.index');
        Route::get('/equipe/nouveau', [EquipeController::class, 'create'])->name('equipe.create');
        Route::post('/equipe', [EquipeController::class, 'store'])->name('equipe.store');

        // Écran « mot de passe provisoire » (screen 8), alimenté par flash, une
        // seule fois. Voir EquipeController::motDePasseProvisoire().
        Route::get('/equipe/mot-de-passe-provisoire', [EquipeController::class, 'motDePasseProvisoire'])
            ->name('equipe.mot-de-passe-provisoire');

        Route::post('/equipe/{utilisateur}/reinitialiser', [EquipeController::class, 'reinitialiser'])
            ->name('equipe.reinitialiser');

        /*
        |------------------------------------------------------------------
        | Espace Responsable — Phase 8
        |
        | Le MODE PILOTAGE (§0.1) : nav verticale, pensé desktop, atteint
        | depuis le Profil et quitté par « Retour à mes pistes ». Un seul
        | compte, deux façons de l'utiliser — le responsable garde par
        | ailleurs tous ses droits d'agent (§0), et les écrans du mode
        | terrain ci-dessus restent les siens, inchangés.
        |
        | Un agent qui atteint l'une de ces routes reçoit un 403 : le droit
        | existe dans l'application, mais pas pour son rôle. C'est distinct
        | du 404 de l'isolation entre entreprises et entre agents, où l'on ne
        | doit pas même confirmer que la donnée existe (§4).
        |
        | Comme partout, paramètres numériques verrouillés et résolus À LA
        | MAIN dans les contrôleurs : le middleware vérifie le RÔLE, jamais
        | l'entreprise. C'est la requête scopée qui dit « chez qui ».
        |------------------------------------------------------------------
        */
        Route::get('/responsable', [TableauDeBordController::class, 'index'])
            ->name('responsable.tableau-de-bord');

        Route::get('/responsable/agents', [AgentController::class, 'index'])
            ->name('responsable.agents.index');
        Route::get('/responsable/agents/{utilisateur}/modifier', [AgentController::class, 'edit'])
            ->whereNumber('utilisateur')->name('responsable.agents.edit');
        Route::patch('/responsable/agents/{utilisateur}', [AgentController::class, 'update'])
            ->whereNumber('utilisateur')->name('responsable.agents.update');
        Route::post('/responsable/agents/{utilisateur}/reinitialiser-mot-de-passe', [AgentController::class, 'reinitialiser'])
            ->whereNumber('utilisateur')->name('responsable.agents.reset');

        // Deux routes pour UN geste (§2.3) : l'écran de répartition, puis la
        // désactivation elle-même. Elles sont indissociables — tant que des
        // fiches actives restent sans destinataire, la seconde refuse.
        Route::get('/responsable/agents/{utilisateur}/desactiver', [AgentController::class, 'confirmerDesactivation'])
            ->whereNumber('utilisateur')->name('responsable.agents.desactiver.confirmer');
        Route::post('/responsable/agents/{utilisateur}/desactiver', [AgentController::class, 'desactiver'])
            ->whereNumber('utilisateur')->name('responsable.agents.desactiver');

        // « Tous les contacts » du mode pilotage : la vue globale de l'équipe,
        // distincte de /contacts, la liste de prospection du responsable
        // lui-même (§0.1). Voir l'en-tête de [[ReassignationController]] pour
        // ce qui justifie deux écrans sur des données qui se recoupent.
        Route::get('/responsable/contacts', [ReassignationController::class, 'index'])
            ->name('responsable.contacts');

        Route::get('/responsable/contacts-supprimes', [ContactRestaurationController::class, 'index'])
            ->name('responsable.contacts-supprimes');
        Route::post('/responsable/contacts-supprimes/{contact}/restaurer', [ContactRestaurationController::class, 'restaurer'])
            ->whereNumber('contact')->name('responsable.contacts-supprimes.restaurer');

        Route::get('/responsable/doublons', [DoublonFusionController::class, 'index'])
            ->name('responsable.doublons');
        Route::post('/responsable/doublons/fusionner', [DoublonFusionController::class, 'fusionner'])
            ->name('responsable.doublons.fusionner');

        /*
        |------------------------------------------------------------------
        | Réassignation — les deux points d'entrée (§2.4)
        |
        | Hors du préfixe /responsable, et volontairement : la première agit
        | sur une fiche, depuis la fiche, dans le mode terrain. C'est le rôle
        | qui la réserve au responsable, pas l'URL. Le troisième chemin — la
        | désactivation groupée — n'a pas de route à lui : il aboutit au même
        | service, depuis `responsable.agents.desactiver`.
        |------------------------------------------------------------------
        */
        Route::patch('/contacts/{contact}/proprietaire', [ReassignationController::class, 'unContact'])
            ->whereNumber('contact')->name('contacts.reassigner');
        Route::post('/contacts/reassigner-lot', [ReassignationController::class, 'lot'])
            ->name('contacts.reassigner-lot');
    });
});
