<?php

use App\Enums\StatutContact;
use App\Enums\TypeInteraction;
use App\Models\Contact;
use App\Models\Entreprise;
use App\Models\Interaction;
use App\Models\Interlocuteur;
use App\Models\ModeleEmail;
use App\Models\Tache;
use App\Models\User;
use Illuminate\Testing\TestResponse;

use function Pest\Laravel\actingAs;

/*
|--------------------------------------------------------------------------
| ISOLATION — PASSE TRANSVERSALE (Phase 10 §4.1)
|
| Les phases précédentes ont chacune testé leur propre isolation. Ce fichier
| fait autre chose : il PARCOURT LA LISTE des routes qui portent un
| identifiant dans leur URL et vérifie, sur chacune, qu'un utilisateur non
| autorisé reçoit un 404. Une route ajoutée demain sans filtre d'isolation
| doit être ajoutée à ce catalogue et y échouer.
|
| Trois attaquants, trois façons de forger une URL :
|   - un COLLÈGUE de la même entreprise (isolation par agent, §3.1) ;
|   - un ÉTRANGER d'une autre entreprise (étanchéité multi-tenant) ;
|   - et pour les modèles d'email, qui sont personnels, même le responsable.
|
| 404, JAMAIS 403 : un 403 confirmerait que la ressource existe. Répondre
| « cette page n'existe pas » ne dit rien de plus que ce que l'attaquant
| savait déjà.
|
| Les écritures partent avec un CORPS VALIDE, à dessein : un corps vide
| échouerait en validation (302) avant d'atteindre le contrôleur, et le test
| passerait au vert sans avoir rien prouvé.
|--------------------------------------------------------------------------
*/

/**
 * Le décor : deux entreprises, et chez la première un responsable, l'agent
 * PROPRIÉTAIRE des données et un collègue.
 *
 * @return array{proprietaire: User, collegue: User, responsable: User, etranger: User}
 */
function acteurs(): array
{
    $entreprise = Entreprise::factory()->create();

    return [
        'proprietaire' => User::factory()->for($entreprise)->create(),
        'collegue' => User::factory()->for($entreprise)->create(),
        'responsable' => User::factory()->for($entreprise)->responsable()->create(),
        'etranger' => User::factory()->create(),   // sa propre entreprise
    ];
}

/**
 * Le jeu de données complet d'un propriétaire : une pharmacie, sa personne de
 * contact, un compte-rendu, une relance et un modèle d'email personnel.
 *
 * @return array{contact: Contact, interlocuteur: Interlocuteur, interaction: Interaction, tache: Tache, modele: ModeleEmail}
 */
function donneesDe(User $proprietaire): array
{
    $contact = Contact::factory()->for($proprietaire, 'utilisateur')->create();

    $interlocuteur = Interlocuteur::factory()->for($contact)->create(['email' => 'titulaire@exemple.test']);

    $interaction = Interaction::factory()
        ->for($contact)
        ->for($proprietaire, 'utilisateur')
        ->create(['date_evenement' => now()->subDay()]);

    return [
        'contact' => $contact,
        'interlocuteur' => $interlocuteur,
        'interaction' => $interaction,
        'tache' => Tache::factory()->for($contact)->for($proprietaire, 'utilisateur')->create(),
        'modele' => ModeleEmail::factory()->for($proprietaire, 'utilisateur')->create(),
    ];
}

/**
 * LE CATALOGUE : toute route authentifiée qui porte un identifiant de donnée
 * métier dans son URL.
 *
 * Chaque entrée donne la méthode HTTP, le nom de route, les clés du jeu de
 * données à injecter comme paramètres, et un corps valide pour les écritures.
 *
 * @return array<string, array{0: string, 1: string, 2: list<string>, 3: array<string, mixed>}>
 */
function routesSensibles(): array
{
    // Dates en PHP nu, sans `now()` : ce catalogue est construit à la COLLECTE
    // des tests, avant que l'application Laravel ne soit démarrée — une façade
    // appelée ici casserait silencieusement le jeu de données.
    $hier = date('Y-m-d', strtotime('-1 day'));
    $plusTard = date('Y-m-d', strtotime('+30 days'));

    $compteRendu = [
        'type' => TypeInteraction::Visite->value,
        'note' => 'Tentative depuis un compte qui n\'a rien à faire là.',
        'date_evenement' => $hier,
        'statut' => StatutContact::EnReflexion->value,
    ];

    return [
        // -- Fiche pharmacie ------------------------------------------------
        'fiche' => ['get', 'contacts.show', ['contact'], []],
        'historique' => ['get', 'contacts.historique', ['contact'], []],
        'formulaire de modification' => ['get', 'contacts.edit', ['contact'], []],
        'modification' => ['patch', 'contacts.update', ['contact'], ['nom' => 'Pharmacie détournée']],
        'suppression' => ['delete', 'contacts.destroy', ['contact'], []],
        'restauration' => ['post', 'contacts.restore', ['contact'], []],
        'reprise de position' => ['patch', 'contacts.position', ['contact'], ['latitude' => 14.7, 'longitude' => -17.4]],

        // -- Personnes de contact -------------------------------------------
        'ajout d\'une personne' => ['get', 'interlocuteurs.create', ['contact'], []],
        'création d\'une personne' => ['post', 'interlocuteurs.store', ['contact'], ['nom' => 'Intrus']],
        'modification d\'une personne' => ['get', 'interlocuteurs.edit', ['interlocuteur'], []],
        'enregistrement d\'une personne' => ['patch', 'interlocuteurs.update', ['interlocuteur'], ['nom' => 'Intrus']],
        'suppression d\'une personne' => ['delete', 'interlocuteurs.destroy', ['interlocuteur'], []],

        // -- Comptes-rendus et corrections ----------------------------------
        'formulaire de compte-rendu' => ['get', 'comptes-rendus.create', ['contact'], []],
        'compte-rendu' => ['post', 'comptes-rendus.store', ['contact'], $compteRendu],
        'correction d\'un compte-rendu' => ['get', 'interactions.edit', ['interaction'], []],
        'enregistrement d\'une correction' => ['patch', 'interactions.update', ['interaction'], $compteRendu],
        'ajout à un historique' => ['get', 'interactions.correction', ['interaction'], []],
        'enregistrement d\'un ajout' => ['post', 'interactions.correction.store', ['interaction'], $compteRendu],

        // -- Relances --------------------------------------------------------
        'relance faite' => ['post', 'taches.faite', ['tache'], []],
        'relance reportée' => ['post', 'taches.reporter', ['tache'], ['echeance' => $plusTard]],
        'nouvelle relance' => ['get', 'relances.create', ['contact'], []],
        'création de relance' => ['post', 'relances.store', ['contact'], ['echeance' => $plusTard, 'motif' => 'Détournement']],

        // -- Emails de suivi --------------------------------------------------
        'choix du modèle' => ['get', 'emails.choix', ['contact'], []],
        'écriture d\'un email' => ['get', 'emails.ecrire', ['contact'], []],
        'consignation d\'un email' => ['post', 'emails.consigner', ['contact'], []],
        'ajout d\'adresse' => ['get', 'emails.adresse', ['contact', 'interlocuteur'], []],
        'enregistrement d\'adresse' => ['patch', 'interlocuteurs.email', ['interlocuteur'], ['email' => 'intrus@exemple.test']],

        // -- Modèles d'email personnels ---------------------------------------
        'modification d\'un modèle' => ['get', 'modeles.edit', ['modele'], []],
        'enregistrement d\'un modèle' => ['patch', 'modeles.update', ['modele'], ['nom' => 'Volé', 'sujet' => 'Volé', 'corps' => 'Volé']],
        'suppression d\'un modèle' => ['delete', 'modeles.destroy', ['modele'], []],
    ];
}

/**
 * Joue une entrée du catalogue au nom d'un utilisateur donné.
 */
function forger(User $attaquant, array $entree, array $donnees): TestResponse
{
    [$methode, $route, $parametres, $corps] = $entree;

    $url = route($route, array_map(fn (string $cle) => $donnees[$cle], $parametres));

    return actingAs($attaquant)->$methode($url, $corps);
}

/*
|--------------------------------------------------------------------------
| Le parcours systématique
|--------------------------------------------------------------------------
*/

it('renvoie 404 à un collègue qui forge l\'identifiant d\'un autre agent', function (string $cle) {
    ['proprietaire' => $proprietaire, 'collegue' => $collegue] = acteurs();

    forger($collegue, routesSensibles()[$cle], donneesDe($proprietaire))
        ->assertNotFound();
})->with(array_keys(routesSensibles()));

it('renvoie 404 à un utilisateur d\'une autre entreprise', function (string $cle) {
    ['proprietaire' => $proprietaire, 'etranger' => $etranger] = acteurs();

    forger($etranger, routesSensibles()[$cle], donneesDe($proprietaire))
        ->assertNotFound();
})->with(array_keys(routesSensibles()));

it('renvoie 404 même au responsable d\'une autre entreprise', function (string $cle) {
    // Le rôle de responsable ne franchit pas la frontière de l'entreprise : il
    // ouvre les données de SON équipe, pas celles du voisin.
    ['proprietaire' => $proprietaire] = acteurs();
    $responsableEtranger = User::factory()->responsable()->create();

    forger($responsableEtranger, routesSensibles()[$cle], donneesDe($proprietaire))
        ->assertNotFound();
})->with(array_keys(routesSensibles()));

/*
|--------------------------------------------------------------------------
| Les exceptions assumées, et leurs limites
|--------------------------------------------------------------------------
*/

it('laisse le responsable de la MÊME entreprise accéder aux données de son agent', function () {
    // Le contrepoint indispensable : si tout renvoyait 404 pour tout le monde,
    // les tests ci-dessus passeraient sans rien garantir.
    ['proprietaire' => $proprietaire, 'responsable' => $responsable] = acteurs();
    $donnees = donneesDe($proprietaire);

    forger($responsable, routesSensibles()['fiche'], $donnees)->assertOk();
    forger($responsable, routesSensibles()['historique'], $donnees)->assertOk();
});

it('garde les modèles d\'email personnels, même vis-à-vis du responsable', function () {
    // Exception à l'exception (Phase 6 §5.5) : un modèle appartient à son
    // auteur, le responsable n'y a pas accès non plus.
    ['proprietaire' => $proprietaire, 'responsable' => $responsable] = acteurs();
    $donnees = donneesDe($proprietaire);

    forger($responsable, routesSensibles()['modification d\'un modèle'], $donnees)->assertNotFound();
    forger($responsable, routesSensibles()['suppression d\'un modèle'], $donnees)->assertNotFound();
});

it('ne laisse aucune écriture aboutir depuis un compte non autorisé', function () {
    // Le 404 seul ne suffit pas : encore faut-il que RIEN n'ait été écrit avant
    // qu'il soit renvoyé.
    ['proprietaire' => $proprietaire, 'collegue' => $collegue] = acteurs();
    $donnees = donneesDe($proprietaire);

    $nomAvant = $donnees['contact']->nom;
    $interactionsAvant = $donnees['contact']->interactions()->count();
    $echeanceAvant = $donnees['tache']->echeance;

    foreach (routesSensibles() as $entree) {
        if ($entree[0] !== 'get') {
            forger($collegue, $entree, $donnees);
        }
    }

    expect($donnees['contact']->fresh()->nom)->toBe($nomAvant)
        ->and($donnees['contact']->fresh()->deleted_at)->toBeNull()
        ->and($donnees['contact']->interactions()->count())->toBe($interactionsAvant)
        ->and($donnees['tache']->fresh()->echeance->toDateString())->toBe($echeanceAvant->toDateString())
        ->and($donnees['tache']->fresh()->fait_le)->toBeNull()
        ->and($donnees['modele']->fresh())->not->toBeNull()
        ->and($donnees['interlocuteur']->fresh()->email)->toBe('titulaire@exemple.test');
});

/*
|--------------------------------------------------------------------------
| Ce que la réponse doit taire (§4.1)
|--------------------------------------------------------------------------
*/

it('ne répond jamais 403, qui confirmerait l\'existence de la donnée', function () {
    ['proprietaire' => $proprietaire, 'collegue' => $collegue] = acteurs();
    $donnees = donneesDe($proprietaire);

    foreach (routesSensibles() as $nom => $entree) {
        $statut = forger($collegue, $entree, $donnees)->getStatusCode();

        expect($statut)->toBe(404, "La route « {$nom} » a répondu {$statut} au lieu de 404.");
    }
});

it('ne laisse filtrer aucune donnée dans la page d\'erreur', function () {
    ['proprietaire' => $proprietaire, 'collegue' => $collegue] = acteurs();

    $donnees = donneesDe($proprietaire);
    $donnees['contact']->update(['nom' => 'Pharmacie du Secret', 'zone' => 'Zone Confidentielle']);

    $contenu = forger($collegue, routesSensibles()['fiche'], $donnees)->getContent();

    // Ni le nom de la pharmacie, ni celui de son propriétaire, ni le moindre
    // indice sur ce qui existe derrière cet identifiant.
    expect($contenu)->not->toContain('Pharmacie du Secret')
        ->and($contenu)->not->toContain('Zone Confidentielle')
        ->and($contenu)->not->toContain($proprietaire->name)
        ->and($contenu)->not->toContain($proprietaire->email)
        ->and($contenu)->not->toContain('Contact')       // nom du modèle Eloquent
        ->and($contenu)->not->toContain('No query results');
});
