<?php

use App\Enums\ModeTravail;
use App\Models\Contact;
use App\Models\Entreprise;
use App\Models\User;

use function Pest\Laravel\actingAs;

/*
|--------------------------------------------------------------------------
| « Autour de moi » — le tri par éloignement (§4.4).
|
| On TRIE, on ne résout aucun trajet. Ces tests vérifient l'ordre obtenu et le
| comportement sans position ; la formule elle-même est vérifiée à part, dans
| [[tests/Unit/DistanceTest.php]] — un ordre « qui a l'air bon » ne prouve rien
| sur le calcul qui l'a produit.
|--------------------------------------------------------------------------
*/

/**
 * Trois pharmacies alignées vers l'est depuis un point de Dakar, à peu près
 * 1, 3 et 6 km. Les distances sont assez tranchées pour qu'aucune imprécision de
 * modèle sphérique ne puisse inverser deux lignes.
 *
 * @return array{0: User, 1: array{lat: float, lon: float}}
 */
function agentEtPharmaciesEchelonnees(): array
{
    $agent = User::factory()->for(Entreprise::factory())->create(['mode_travail' => ModeTravail::Terrain]);

    $moi = ['lat' => 14.7000, 'lon' => -17.5000];

    // Créées dans le DÉSORDRE, et nommées dans un ordre alphabétique inverse de
    // l'ordre attendu : si le tri par distance disparaissait, ni l'ordre de
    // création ni l'ordre alphabétique ne donneraient le résultat attendu.
    Contact::factory()->for($agent, 'utilisateur')->create([
        'nom' => 'C Pharmacie Lointaine', 'latitude' => 14.7000, 'longitude' => -17.4443,
    ]);
    Contact::factory()->for($agent, 'utilisateur')->create([
        'nom' => 'A Pharmacie Proche', 'latitude' => 14.7000, 'longitude' => -17.4907,
    ]);
    Contact::factory()->for($agent, 'utilisateur')->create([
        'nom' => 'B Pharmacie Moyenne', 'latitude' => 14.7000, 'longitude' => -17.4721,
    ]);

    return [$agent, $moi];
}

it('classe les pharmacies de la plus proche à la plus lointaine', function () {
    [$agent, $moi] = agentEtPharmaciesEchelonnees();

    $reponse = actingAs($agent)
        ->get(route('carte.proximite', ['lat' => $moi['lat'], 'lon' => $moi['lon']]))
        ->assertOk();

    expect($reponse->viewData('contacts')->pluck('nom')->all())->toBe([
        'A Pharmacie Proche',
        'B Pharmacie Moyenne',
        'C Pharmacie Lointaine',
    ]);
});

it('affiche les distances', function () {
    [$agent, $moi] = agentEtPharmaciesEchelonnees();

    actingAs($agent)
        ->get(route('carte.proximite', ['lat' => $moi['lat'], 'lon' => $moi['lon']]))
        ->assertOk()
        ->assertSee('1,0 km')
        ->assertSee('3,0 km')
        ->assertSee('6,0 km');
});

it('retombe sur l\'ordre alphabétique sans position, sans distance ni rang', function () {
    [$agent] = agentEtPharmaciesEchelonnees();

    $reponse = actingAs($agent)->get(route('carte.proximite'))->assertOk();

    // Une liste ordonnée autrement vaut mieux qu'un écran vide : rien n'est
    // bloqué, et on propose d'activer la localisation.
    expect($reponse->viewData('position'))->toBeFalse()
        ->and($reponse->viewData('contacts')->pluck('nom')->all())->toBe([
            'A Pharmacie Proche',
            'B Pharmacie Moyenne',
            'C Pharmacie Lointaine',
        ]);

    $reponse->assertSee('Pas de tri par distance')
        ->assertSee('Activer ma position')
        ->assertDontSee('km');
});

it('ignore une position aberrante ou incomplète plutôt que de refuser l\'écran', function (array $parametres) {
    [$agent] = agentEtPharmaciesEchelonnees();

    // L'utilisateur n'a rien tapé : c'est son téléphone qui a répondu, ou non.
    // Une coordonnée absurde n'est donc pas une faute de saisie à lui opposer.
    $reponse = actingAs($agent)->get(route('carte.proximite', $parametres))->assertOk();

    expect($reponse->viewData('position'))->toBeFalse();
})->with([
    'latitude seule' => [['lat' => 14.7]],
    'longitude seule' => [['lon' => -17.5]],
    'texte' => [['lat' => 'ici', 'lon' => 'là']],
    'latitude hors bornes' => [['lat' => 91, 'lon' => -17.5]],
    'longitude hors bornes' => [['lat' => 14.7, 'lon' => 181]],
    'vide' => [[]],
]);

it('ne classe que les pharmacies situées', function () {
    $agent = User::factory()->for(Entreprise::factory())->create(['mode_travail' => ModeTravail::Terrain]);

    Contact::factory()->for($agent, 'utilisateur')->create(['nom' => 'Pharmacie Située']);
    Contact::factory()->for($agent, 'utilisateur')->sansCoordonnees()->create(['nom' => 'Pharmacie Perdue']);

    // Sans coordonnées, aucune distance n'existe : la ligne n'aurait aucun rang
    // à porter. Ces pharmacies ont leur propre écran.
    $reponse = actingAs($agent)
        ->get(route('carte.proximite', ['lat' => 14.70, 'lon' => -17.50]))
        ->assertOk();

    expect($reponse->viewData('contacts')->pluck('nom')->all())->toBe(['Pharmacie Située']);
});

it('n\'ajoute aucun tri par proximité à la liste de contacts de la Phase 3', function () {
    [$agent, $moi] = agentEtPharmaciesEchelonnees();

    // §4.4 et §9 : ce tri vit sur la carte et sa vue liste, nulle part ailleurs.
    // Deux listes de pharmacies aux tris différents seraient déjà de trop.
    $reponse = actingAs($agent)
        ->get(route('contacts.index', ['tri' => 'proximite', 'lat' => $moi['lat'], 'lon' => $moi['lon']]))
        ->assertOk();

    // Le tri inconnu retombe sur le défaut de la Phase 3, il n'est pas honoré.
    expect($reponse->viewData('tri'))->toBe('recents');

    $reponse->assertDontSee('Autour de moi')->assertDontSee('km</');
});

it('ne conserve la position nulle part', function () {
    [$agent, $moi] = agentEtPharmaciesEchelonnees();

    actingAs($agent)
        ->get(route('carte.proximite', ['lat' => $moi['lat'], 'lon' => $moi['lon']]))
        ->assertOk()
        // Rien en session : la position sert à trier, le temps d'une requête, et
        // rien de plus (§4.6). Un écran qui « se souvient » d'une position est un
        // écran qui la stocke.
        ->assertSessionMissing('lat')
        ->assertSessionMissing('lon')
        ->assertSessionMissing('position');

    // Et rien sur l'utilisateur : aucune colonne n'existe pour ça, cette phase
    // n'en ajoute aucune, et aucune trace de déplacement n'est écrite.
    expect(array_keys($agent->refresh()->getAttributes()))
        ->not->toContain('latitude')
        ->not->toContain('longitude');

    // La position n'est pas non plus revenue s'installer sur un contact.
    $reponse = actingAs($agent)->get(route('carte.proximite'))->assertOk();
    expect($reponse->viewData('position'))->toBeFalse();
});
