<?php

use App\Enums\RoleUtilisateur;
use App\Models\Contact;
use App\Models\Entreprise;
use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\from;
use function Pest\Laravel\get;
use function Pest\Laravel\patch;
use function Pest\Laravel\post;

/*
|--------------------------------------------------------------------------
| LE VOCABULAIRE CONFIGURABLE (Phase 11)
|
| Deux questions, et deux seulement :
|   1. le mot saisi par l'entreprise s'affiche-t-il partout où « pharmacie »
|      était écrit en dur ?
|   2. reste-t-il correct quand le mot change de GENRE ?
|
| La seconde est le cœur de la phase. Le genre n'est stocké nulle part et ne
| le sera pas : les vues doivent donc être écrites de façon à ne jamais avoir
| besoin de le connaître (§2.4). Un test qui ne vérifierait que « le mot
| apparaît » laisserait passer « une hôpital ».
|--------------------------------------------------------------------------
*/

/**
 * Les déterminants qui s'accordent en genre. Aucun ne doit précéder le mot
 * configurable, nulle part.
 *
 * Les formes MASCULINES autant que les féminines : le code d'aujourd'hui écrit
 * « une pharmacie », celui de demain pourrait écrire « un hôpital » — les deux
 * seraient également faux, puisque le mot suivant est libre.
 *
 * @return list<string>
 */
function determinantsGenres(string $mot): array
{
    return collect(['un', 'une', 'le', 'la', 'ce', 'cette', 'aucun', 'aucune', 'tout', 'toute', 'quel', 'quelle', 'nouveau', 'nouvelle'])
        ->flatMap(fn (string $determinant): array => [
            $determinant.' '.$mot,
            ucfirst($determinant).' '.$mot,
        ])
        ->all();
}

/**
 * Un responsable et son entreprise, avec le vocabulaire demandé.
 */
function equipeAvecVocabulaire(string $singulier, string $pluriel): User
{
    $entreprise = Entreprise::factory()->cible($singulier, $pluriel)->create();

    return User::factory()->for($entreprise)->create(['role' => RoleUtilisateur::Responsable]);
}

it('affiche le mot de l\'entreprise sur l\'écran des contacts, pas « pharmacie »', function () {
    $utilisateur = equipeAvecVocabulaire('agence immobilière', 'agences immobilières');

    actingAs($utilisateur)->get(route('contacts.index'))
        ->assertOk()
        ->assertSee('agences immobilières')
        ->assertDontSee('pharmacie', escape: false);
});

it('emploie le mot de l\'entreprise sur la carte et ses écrans dérivés', function () {
    $utilisateur = equipeAvecVocabulaire('agence immobilière', 'agences immobilières');

    // Une fiche située : sans elle, la carte rend son état vide et pas la carte.
    Contact::factory()->for($utilisateur, 'utilisateur')->create([
        'latitude' => 14.7167,
        'longitude' => -17.4677,
    ]);

    actingAs($utilisateur)->get(route('carte'))
        ->assertOk()
        ->assertSee('agences immobilières')
        ->assertDontSee('pharmacie', escape: false);

    actingAs($utilisateur)->get(route('carte.proximite'))
        ->assertOk()
        ->assertDontSee('pharmacie', escape: false);
});

it('emploie le mot de l\'entreprise dans la présentation', function () {
    $utilisateur = equipeAvecVocabulaire('agence immobilière', 'agences immobilières');

    actingAs($utilisateur)->get(route('onboarding.revoir'))
        ->assertOk()
        ->assertSee('agences immobilières')
        ->assertDontSee('pharmacie', escape: false);
});

/*
|--------------------------------------------------------------------------
| L'accord — la contrainte transversale du §2.4
|--------------------------------------------------------------------------
*/

it('ne place jamais de déterminant genré devant le mot, quel que soit son genre', function (string $route) {
    // « hôpital » est MASCULIN, là où « pharmacie » était féminin : toute phrase
    // qui avait été écrite pour l'un se casse sur l'autre.
    $utilisateur = equipeAvecVocabulaire('hôpital', 'hôpitaux');

    Contact::factory()->for($utilisateur, 'utilisateur')->create([
        'latitude' => 14.7167,
        'longitude' => -17.4677,
    ]);

    $rendu = actingAs($utilisateur)->get(route($route))->assertOk()->getContent();

    foreach (['hôpital', 'hôpitaux'] as $mot) {
        foreach (determinantsGenres($mot) as $fauteDAccord) {
            expect($rendu)->not->toContain($fauteDAccord);
        }
    }
})->with([
    'ma-journee',
    'contacts.index',
    'contacts.create',
    'carte',
    'carte.proximite',
    'carte.sans-position',
    'onboarding.revoir',

    // Le mode pilotage (Phase 8) : le §0 de son brief le rappelle, le
    // vocabulaire s'y applique comme partout ailleurs. Ces écrans-là sont même
    // les plus exposés — ils comptent et titrent en permanence, et « 142
    // pharmacies au total » est exactement la phrase où le mot se glisse.
    'responsable.tableau-de-bord',
    'responsable.agents.index',
    'responsable.contacts',
    'responsable.contacts-supprimes',
    'responsable.doublons',
]);

it('emploie le mot de l’entreprise dans l’espace responsable, jamais « pharmacie »', function () {
    $chef = equipeAvecVocabulaire('hôpital', 'hôpitaux');

    // Nom neutre : la factory nomme ses fiches « Pharmacie … », ce qui ferait
    // échouer l'assertion sur une DONNÉE et non sur un libellé de vue.
    Contact::factory()->for($chef, 'utilisateur')->create(['nom' => 'Établissement Sahel']);

    foreach (['responsable.tableau-de-bord', 'responsable.agents.index', 'responsable.contacts'] as $ecran) {
        $rendu = actingAs($chef)->get(route($ecran))->assertOk()->getContent();

        // Comparaison en minuscules : le mot s'affiche capitalisé en tête de
        // colonne (« Hôpitaux ») et en bas de casse dans les phrases. C'est le
        // MOT qui doit être celui de l'entreprise, pas sa casse.
        expect(mb_strtolower($rendu))
            ->toContain('hôpitaux')
            ->not->toContain('pharmacie');
    }
});

it('ne place pas non plus de déterminant genré sur les écrans d\'une fiche', function () {
    // Les écrans ci-dessus n'ont pas besoin de contact ; ceux-ci si. Ils portent
    // les libellés « Nom — {mot} », « Téléphone — {mot} » et le titre de section
    // de la fiche, c'est-à-dire les endroits où le mot est le plus proche d'un
    // déterminant.
    $utilisateur = equipeAvecVocabulaire('hôpital', 'hôpitaux');

    $contact = Contact::factory()->for($utilisateur, 'utilisateur')->create([
        'nom' => 'Établissement Sahel',   // pas « Pharmacie … » : le nom du contact fausserait la lecture
        'telephone' => '33 825 44 12',
    ]);

    $ecrans = [
        route('contacts.show', $contact),
        route('contacts.edit', $contact),
        route('contacts.historique', $contact),
        route('comptes-rendus.create', $contact),
        route('interlocuteurs.create', $contact),
        route('relances.create', $contact),
        route('profil'),
        route('entreprise.reglages'),
        route('modeles.index'),
    ];

    foreach ($ecrans as $url) {
        $rendu = actingAs($utilisateur)->get($url)->assertOk()->getContent();

        foreach (['hôpital', 'hôpitaux'] as $mot) {
            foreach (determinantsGenres($mot) as $fauteDAccord) {
                expect($rendu)->not->toContain($fauteDAccord);
            }
        }

        // Le mot « pharmacie » ne doit plus rester nulle part — SAUF sur l'écran
        // de réglages, où il figure comme exemple de mot à saisir, au même titre
        // qu'« agence » ou « cabinet ». C'est là le seul endroit du produit où il
        // est légitime : il y illustre un format, il ne désigne personne.
        if ($url !== route('entreprise.reglages')) {
            expect($rendu)->not->toContain('pharmacie');
        }
    }
});

it('garde les écrans corrects sur un état vide, où les mots se cachent', function () {
    // Aucun contact : ce sont les états vides qui parlent, et ce sont eux qui
    // portaient les « Aucune pharmacie » d'avant.
    $utilisateur = equipeAvecVocabulaire('hôpital', 'hôpitaux');

    foreach (['ma-journee', 'contacts.index', 'carte', 'carte.proximite'] as $route) {
        $rendu = actingAs($utilisateur)->get(route($route))->assertOk()->getContent();

        foreach (determinantsGenres('hôpital') as $fauteDAccord) {
            expect($rendu)->not->toContain($fauteDAccord);
        }

        expect($rendu)->not->toContain('Aucune hôpitaux');
    }
});

/*
|--------------------------------------------------------------------------
| La saisie : à la création, puis dans les réglages
|--------------------------------------------------------------------------
*/

it('demande les deux formes du mot à la création de l\'entreprise', function () {
    get(route('inscription'))
        ->assertOk()
        ->assertSee('singulier', escape: false)
        ->assertSee('pluriel', escape: false);
});

it('enregistre le vocabulaire saisi à la création', function () {
    post(route('inscription.store'), [
        'entreprise' => 'Sahel Immo',
        'nom_cible_singulier' => 'agence immobilière',
        'nom_cible_pluriel' => 'agences immobilières',
        'name' => 'Kóli Diagne',
        'email' => 'koli@sahel-immo.sn',
        'password' => 'motdepasse',
    ])->assertRedirect(route('ma-journee'));

    assertDatabaseHas('entreprises', [
        'nom' => 'Sahel Immo',
        'nom_cible_singulier' => 'agence immobilière',
        'nom_cible_pluriel' => 'agences immobilières',
    ]);
});

it('refuse une création d\'entreprise sans vocabulaire', function () {
    from(route('inscription'))->post(route('inscription.store'), [
        'entreprise' => 'Sahel Immo',
        'name' => 'Kóli Diagne',
        'email' => 'koli@sahel-immo.sn',
        'password' => 'motdepasse',
    ])->assertSessionHasErrors(['nom_cible_singulier', 'nom_cible_pluriel']);
});

it('refuse un mot trop court ou trop long', function (array $donnees, string $champ) {
    from(route('inscription'))->post(route('inscription.store'), array_merge([
        'entreprise' => 'Sahel Immo',
        'nom_cible_singulier' => 'agence',
        'nom_cible_pluriel' => 'agences',
        'name' => 'Kóli Diagne',
        'email' => 'koli@sahel-immo.sn',
        'password' => 'motdepasse',
    ], $donnees))->assertSessionHasErrors($champ);
})->with([
    'singulier trop court' => [['nom_cible_singulier' => 'a'], 'nom_cible_singulier'],
    'pluriel trop court' => [['nom_cible_pluriel' => 'a'], 'nom_cible_pluriel'],
    'singulier trop long' => [['nom_cible_singulier' => str_repeat('a', 61)], 'nom_cible_singulier'],
    'pluriel trop long' => [['nom_cible_pluriel' => str_repeat('a', 61)], 'nom_cible_pluriel'],
]);

it('laisse le responsable modifier le vocabulaire depuis les réglages', function () {
    $responsable = equipeAvecVocabulaire('pharmacie', 'pharmacies');

    actingAs($responsable)->get(route('entreprise.reglages'))->assertOk()->assertSee('pharmacie');

    actingAs($responsable)->patch(route('entreprise.reglages.update'), [
        'nom_cible_singulier' => 'hôpital',
        'nom_cible_pluriel' => 'hôpitaux',
    ])->assertRedirect(route('entreprise.reglages'));

    expect($responsable->entreprise->fresh()->cible())->toBe('hôpital')
        ->and($responsable->entreprise->fresh()->cible(pluriel: true))->toBe('hôpitaux');

    // Et l'écran suivant le montre : le mot n'est mis en cache nulle part.
    actingAs($responsable)->get(route('contacts.index'))->assertOk()->assertSee('hôpitaux');
});

it('refuse l\'accès des réglages à un agent', function () {
    $entreprise = Entreprise::factory()->create();
    $agent = User::factory()->for($entreprise)->create(['role' => RoleUtilisateur::Agent]);

    actingAs($agent)->get(route('entreprise.reglages'))->assertForbidden();

    actingAs($agent)->patch(route('entreprise.reglages.update'), [
        'nom_cible_singulier' => 'hôpital',
        'nom_cible_pluriel' => 'hôpitaux',
    ])->assertForbidden();

    // Rien n'a bougé : le refus est un refus, pas un demi-refus.
    expect($entreprise->fresh()->cible())->toBe('pharmacie');
});

it('ne laisse pas un responsable toucher au vocabulaire d\'une autre entreprise', function () {
    // Il n'y a aucun identifiant d'entreprise dans la route : la seule
    // entreprise atteignable est la sienne. Ce test verrouille cette propriété.
    $voisine = Entreprise::factory()->cible('pharmacie', 'pharmacies')->create();
    $responsable = equipeAvecVocabulaire('agence', 'agences');

    actingAs($responsable)->patch(route('entreprise.reglages.update'), [
        'nom_cible_singulier' => 'hôpital',
        'nom_cible_pluriel' => 'hôpitaux',
    ])->assertRedirect();

    expect($voisine->fresh()->cible())->toBe('pharmacie');
});

/*
|--------------------------------------------------------------------------
| Le repli (§6) — filet de sécurité, jamais un chemin normal
|--------------------------------------------------------------------------
*/

it('replie sur un mot neutre quand le vocabulaire manque', function () {
    $entreprise = Entreprise::factory()->sansVocabulaire()->create();

    expect($entreprise->cible())->toBe('contact')
        ->and($entreprise->cible(pluriel: true))->toBe('contacts');
});

it('rend un écran lisible plutôt qu\'un texte troué quand le vocabulaire manque', function () {
    $entreprise = Entreprise::factory()->sansVocabulaire()->create();
    $utilisateur = User::factory()->for($entreprise)->create();

    actingAs($utilisateur)->get(route('contacts.index'))
        ->assertOk()
        ->assertSee('contacts');
});

/*
|--------------------------------------------------------------------------
| Ce qui ne doit PAS avoir bougé (§2.6)
|--------------------------------------------------------------------------
*/

it('laisse les six statuts et les deux types d\'interaction intacts', function () {
    $utilisateur = equipeAvecVocabulaire('hôpital', 'hôpitaux');

    // Les statuts sont ceux du pipeline, pas du secteur : ils ne bougent pas.
    expect(collect(App\Enums\StatutContact::cases())->map->libelle()->all())
        ->toBe(['Nouveau', 'En réflexion', 'Intéressé', 'En essai', 'Signé', 'Pas intéressé']);

    actingAs($utilisateur)->get(route('contacts.create'))
        ->assertOk()
        ->assertSee('Visite')
        ->assertSee('Appel');
});
