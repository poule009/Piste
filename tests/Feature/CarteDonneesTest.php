<?php

use App\Enums\ModeTravail;
use App\Enums\StatutContact;
use App\Models\Contact;
use App\Models\Entreprise;
use App\Models\Tache;
use App\Models\User;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\actingAs;

/*
|--------------------------------------------------------------------------
| Ce que la carte porte, et ce qu'elle ne porte pas (§2, §4.2, §4.7).
|
| La carte est un outil de SUIVI : elle montre les pharmacies déjà enregistrées
| qui ont une position, et rien d'autre. Pas d'officine « à découvrir », pas de
| pharmacie sans coordonnées silencieusement escamotée.
|--------------------------------------------------------------------------
*/

function agentTerrain(): User
{
    return User::factory()->for(Entreprise::factory())->create(['mode_travail' => ModeTravail::Terrain]);
}

it('ne renvoie que les pharmacies qui ont des coordonnées', function () {
    $agent = agentTerrain();

    Contact::factory()->for($agent, 'utilisateur')->create(['nom' => 'Pharmacie Située']);
    Contact::factory()->for($agent, 'utilisateur')->sansCoordonnees()->create(['nom' => 'Pharmacie Sans GPS']);

    $reponse = actingAs($agent)->getJson(route('carte.donnees'))->assertOk();

    expect(collect($reponse->json('marqueurs'))->pluck('nom')->all())->toBe(['Pharmacie Située']);
});

it('écarte une pharmacie dont une seule coordonnée manque', function () {
    $agent = agentTerrain();

    // Un point demande DEUX nombres : une latitude seule ne place rien.
    Contact::factory()->for($agent, 'utilisateur')->create(['nom' => 'Moitié', 'longitude' => null]);

    actingAs($agent)->getJson(route('carte.donnees'))->assertOk()->assertJsonCount(0, 'marqueurs');
});

it('renvoie des coordonnées numériques, pas des chaînes', function () {
    $agent = agentTerrain();
    Contact::factory()->for($agent, 'utilisateur')->create(['latitude' => 14.7028, 'longitude' => -17.4750]);

    // Le cast `decimal:6` rend un texte : Leaflet l'accepterait au petit bonheur.
    $marqueur = actingAs($agent)->getJson(route('carte.donnees'))->assertOk()->json('marqueurs.0');

    expect($marqueur['lat'])->toBeFloat()->toEqualWithDelta(14.7028, 0.0001)
        ->and($marqueur['lon'])->toBeFloat()->toEqualWithDelta(-17.4750, 0.0001);
});

it('compte les pharmacies sans position sur l\'écran de carte', function () {
    $agent = agentTerrain();

    Contact::factory()->for($agent, 'utilisateur')->create();
    Contact::factory()->count(3)->for($agent, 'utilisateur')->sansCoordonnees()->create();

    // Signalées, jamais masquées en silence (§4.7).
    actingAs($agent)->get(route('carte'))
        ->assertOk()
        ->assertSee('3 pharmacies')
        ->assertSee('sans position');
});

it('liste les pharmacies sans position, et elles seules', function () {
    $agent = agentTerrain();

    Contact::factory()->for($agent, 'utilisateur')->create(['nom' => 'Pharmacie Située']);
    Contact::factory()->for($agent, 'utilisateur')->sansCoordonnees()->create(['nom' => 'Pharmacie Perdue']);

    actingAs($agent)->get(route('carte.sans-position'))
        ->assertOk()
        ->assertSee('Pharmacie Perdue')
        ->assertDontSee('Pharmacie Située');
});

/*
|--------------------------------------------------------------------------
| La couleur des marqueurs (§4.2) — le retard prime sur le statut.
|--------------------------------------------------------------------------
*/

it('colore les marqueurs par statut', function (StatutContact $statut, string $attendu) {
    $agent = agentTerrain();
    Contact::factory()->for($agent, 'utilisateur')->statut($statut)->create();

    expect(actingAs($agent)->getJson(route('carte.donnees'))->json('marqueurs.0.ton'))->toBe($attendu);
})->with([
    'nouveau → neutre' => [StatutContact::Nouveau, 'neutre'],
    'en réflexion → ambre' => [StatutContact::EnReflexion, 'amber'],
    'intéressé → ambre' => [StatutContact::Interesse, 'amber'],
    'en essai → ambre' => [StatutContact::EnEssai, 'amber'],
    'signé → vert' => [StatutContact::Signe, 'vert'],
    'pas intéressé → atténué' => [StatutContact::PasInteresse, 'mort'],
]);

it('fait primer le retard sur la couleur de statut', function () {
    $agent = agentTerrain();

    // Une pharmacie SIGNÉE (verte) avec une relance en retard doit ressortir en
    // rouge : c'est la règle de priorité des badges, transposée à la carte.
    $contact = Contact::factory()->for($agent, 'utilisateur')->statut(StatutContact::Signe)->create();
    Tache::factory()->for($contact)->enRetard()->create();

    $marqueur = actingAs($agent)->getJson(route('carte.donnees'))->json('marqueurs.0');

    expect($marqueur['ton'])->toBe('rouge')
        ->and($marqueur['relance'])->toBe('En retard · 3j')
        // Le statut reste dit, et dit juste : la carte-info porte les deux badges.
        ->and($marqueur['statut'])->toBe('Signé');
});

it('ne fait pas primer une relance due aujourd\'hui', function () {
    $agent = agentTerrain();

    // Une relance du jour n'est pas un manquement : la carte sert à situer, pas
    // à réclamer. Le marqueur garde la couleur du statut.
    $contact = Contact::factory()->for($agent, 'utilisateur')->statut(StatutContact::Signe)->create();
    Tache::factory()->for($contact)->aujourdhui()->create();

    $marqueur = actingAs($agent)->getJson(route('carte.donnees'))->json('marqueurs.0');

    expect($marqueur['ton'])->toBe('vert')->and($marqueur['relance'])->toBe("Aujourd'hui");
});

/*
|--------------------------------------------------------------------------
| Les filtres zone & statut (§4.8).
|--------------------------------------------------------------------------
*/

it('filtre les marqueurs par zone et par statut', function () {
    $agent = agentTerrain();

    Contact::factory()->for($agent, 'utilisateur')->statut(StatutContact::Signe)
        ->create(['nom' => 'Mermoz Signée', 'zone' => 'Mermoz']);
    Contact::factory()->for($agent, 'utilisateur')->statut(StatutContact::Nouveau)
        ->create(['nom' => 'Mermoz Nouvelle', 'zone' => 'Mermoz']);
    Contact::factory()->for($agent, 'utilisateur')->statut(StatutContact::Signe)
        ->create(['nom' => 'Ouakam Signée', 'zone' => 'Ouakam']);

    $noms = fn (array $parametres) => collect(
        actingAs($agent)->getJson(route('carte.donnees', $parametres))->json('marqueurs')
    )->pluck('nom')->all();

    expect($noms(['zone' => 'Mermoz']))->toBe(['Mermoz Nouvelle', 'Mermoz Signée'])
        ->and($noms(['statut' => 'signe']))->toBe(['Mermoz Signée', 'Ouakam Signée'])
        ->and($noms(['zone' => 'Mermoz', 'statut' => 'signe']))->toBe(['Mermoz Signée']);
});

it('ignore un filtre inconnu plutôt que de refuser la carte', function () {
    $agent = agentTerrain();
    Contact::factory()->for($agent, 'utilisateur')->create(['nom' => 'Pharmacie Sahel', 'zone' => 'Mermoz']);

    // Filtres tolérants, comme en Phase 3 : une valeur inattendue retombe sur le
    // défaut, sans erreur affichée. Un filtre est un confort, pas un formulaire.
    actingAs($agent)->getJson(route('carte.donnees', ['zone' => 'Zone Imaginaire', 'statut' => 'invente']))
        ->assertOk()
        ->assertJsonCount(1, 'marqueurs');
});

it('ne propose en filtre que les zones de ses propres pharmacies', function () {
    $entreprise = Entreprise::factory()->create();

    $moi = User::factory()->for($entreprise)->create(['mode_travail' => ModeTravail::Terrain]);
    $collegue = User::factory()->for($entreprise)->create();

    Contact::factory()->for($moi, 'utilisateur')->create(['zone' => 'Mermoz']);
    Contact::factory()->for($collegue, 'utilisateur')->create(['zone' => 'Almadies']);

    // Proposer « Almadies » à qui n'y a aucune officine ne donnerait qu'une carte
    // vide — et dirait au passage où travaille le collègue.
    $reponse = actingAs($moi)->get(route('carte'))->assertOk();

    expect($reponse->viewData('zones')->all())->toBe(['Mermoz']);
});

/*
|--------------------------------------------------------------------------
| Les états vides (§7).
|--------------------------------------------------------------------------
*/

it('accueille le commercial qui n\'a aucune pharmacie située', function () {
    $agent = agentTerrain();

    actingAs($agent)->get(route('carte'))
        ->assertOk()
        ->assertSee('Aucune pharmacie située')
        // On renvoie là où ça se répare : le terrain.
        ->assertSee(route('contacts.create'));
});

it('renvoie vers la liste sans position quand aucune n\'est située mais que d\'autres existent', function () {
    $agent = agentTerrain();
    Contact::factory()->count(2)->for($agent, 'utilisateur')->sansCoordonnees()->create();

    actingAs($agent)->get(route('carte'))
        ->assertOk()
        ->assertSee('Aucune pharmacie située')
        ->assertSee(route('carte.sans-position'));
});

/*
|--------------------------------------------------------------------------
| « Y aller » (§4.5, §7).
|--------------------------------------------------------------------------
*/

it('propose « Y aller » sur la fiche d\'une pharmacie située', function () {
    $agent = agentTerrain();
    $contact = Contact::factory()->for($agent, 'utilisateur')
        ->create(['latitude' => 14.7028, 'longitude' => -17.4750]);

    actingAs($agent)->get(route('contacts.show', $contact))
        ->assertOk()
        ->assertSee('Y aller')
        ->assertSee('destination=14.702800%2C-17.475000', false);
});

it('donne un lien d\'itinéraire réellement ouvrable, jamais un schéma muet', function () {
    $agent = agentTerrain();
    $contact = Contact::factory()->for($agent, 'utilisateur')
        ->create(['latitude' => 14.7028, 'longitude' => -17.4750]);

    // La garde qui manquait : un lien `geo:` n'a de gestionnaire QUE sur Android.
    // Ailleurs — bureau, iOS — le bouton ne fait rigoureusement rien, sans la
    // moindre erreur pour le signaler. Un bouton muet est pire qu'un bouton
    // absent. On exige donc un schéma que tout appareil sait ouvrir.
    $lien = $contact->lienItineraire();

    expect($lien)->toStartWith('https://')
        ->and($lien)->toContain('14.702800')
        ->and($lien)->toContain('-17.475000');

    // Et le même lien part sur la carte-info, pas seulement sur la fiche (§4.5).
    expect(actingAs($agent)->getJson(route('carte.donnees'))->json('marqueurs.0.itineraire'))
        ->toBe($lien);
});

it('n\'affiche aucun bouton « Y aller » sans coordonnées', function () {
    $agent = agentTerrain();
    $contact = Contact::factory()->for($agent, 'utilisateur')->sansCoordonnees()->create();

    // Absent, pas grisé : rien à proposer, rien à afficher.
    actingAs($agent)->get(route('contacts.show', $contact))
        ->assertOk()
        ->assertDontSee('Y aller')
        ->assertDontSee('maps/dir', false);

    expect($contact->lienItineraire())->toBeNull();
});

it('ne fait aucune requête N+1 (compte stable quel que soit le nombre de marqueurs)', function () {
    $mesurer = function (int $nombre): int {
        $agent = agentTerrain();
        Contact::factory()->count($nombre)->for($agent, 'utilisateur')->create()
            ->each(fn (Contact $contact) => Tache::factory()->for($contact)->enRetard()->create());

        DB::flushQueryLog();
        DB::enableQueryLog();
        actingAs($agent)->getJson(route('carte.donnees'))->assertOk();

        return count(DB::getQueryLog());
    };

    // La carte porte plus de lignes qu'aucun autre écran — une tournée entière
    // d'un coup. Le compte ne doit donc pas CROÎTRE avec le nombre de marqueurs :
    // la couleur (tacheOuverteUrgente) et la dernière ligne (derniereInteraction)
    // sont chargées en eager loading. Une borne fixe laisserait passer le N+1
    // qu'elle est censée attraper.
    expect($mesurer(3))->toBe($mesurer(15));
});

it('n\'écrit rien : la carte regarde, elle ne modifie pas', function () {
    $agent = agentTerrain();
    $contact = Contact::factory()->for($agent, 'utilisateur')->create();

    $avant = $contact->updated_at;

    actingAs($agent)->get(route('carte'))->assertOk();
    actingAs($agent)->getJson(route('carte.donnees'))->assertOk();
    actingAs($agent)->get(route('carte.proximite', ['lat' => 14.70, 'lon' => -17.47]))->assertOk();

    // Aucune route d'écriture dans toute la phase, et rien qui écrive en passant.
    expect($contact->refresh()->updated_at->eq($avant))->toBeTrue();
});
