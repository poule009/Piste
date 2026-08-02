<?php

use App\Models\Contact;
use App\Models\Entreprise;
use App\Models\User;

use function Pest\Laravel\actingAs;

/*
|--------------------------------------------------------------------------
| Étanchéité de l'espace responsable — Phase 8 §2.7, §6
|
| Deux frontières, deux codes distincts, et la distinction est délibérée :
|
|   403 — un AGENT atteint une route réservée. Le droit existe dans
|         l'application, mais pas pour son rôle. Rien à cacher : il sait déjà
|         qu'un espace responsable existe.
|
|   404 — un RESPONSABLE vise la donnée d'un AUTRE CLIENT. Là, il ne doit même
|         pas apprendre qu'elle existe. Un 403 confirmerait l'existence de
|         l'identifiant, ce qui est déjà une fuite.
|
| CES TESTS DOIVENT ÉCHOUER si un filtre par entreprise est retiré. C'est leur
| seule raison d'être — voir le dernier bloc, qui le vérifie explicitement.
|--------------------------------------------------------------------------
*/

function deuxMaisonsRivales(): array
{
    $ici = Entreprise::factory()->create(['nom' => 'BIMO-tech']);
    $ailleurs = Entreprise::factory()->create(['nom' => 'Concurrent SA']);

    return [
        'chef' => User::factory()->for($ici)->responsable()->create(['name' => 'Chef Ici']),
        'agent' => User::factory()->for($ici)->create(['name' => 'Agent Ici']),
        'chefAilleurs' => User::factory()->for($ailleurs)->responsable()->create(['name' => 'Chef Ailleurs']),
        'agentAilleurs' => User::factory()->for($ailleurs)->create(['name' => 'Agent Ailleurs']),
    ];
}

/*
|--------------------------------------------------------------------------
| 403 — un agent n'atteint AUCUNE route de cette phase
|--------------------------------------------------------------------------
*/

it('refuse à un agent chacune des routes de lecture de la phase', function (string $route) {
    ['agent' => $agent] = deuxMaisonsRivales();

    actingAs($agent)->get(route($route))->assertForbidden();
})->with([
    'responsable.tableau-de-bord',
    'responsable.agents.index',
    'responsable.contacts',
    'responsable.contacts-supprimes',
    'responsable.doublons',
]);

it('refuse à un agent chacune des routes d’écriture de la phase', function () {
    ['agent' => $agent, 'chef' => $chef] = deuxMaisonsRivales();

    $cible = User::factory()->for($agent->entreprise)->create();
    $contact = Contact::factory()->for($agent, 'utilisateur')->create();
    $supprime = Contact::factory()->for($agent, 'utilisateur')->create();
    $supprime->delete();

    actingAs($agent)->get(route('responsable.agents.edit', $cible))->assertForbidden();
    actingAs($agent)->patch(route('responsable.agents.update', $cible), [
        'name' => 'Pirate', 'email' => 'pirate@x.sn', 'mode_travail' => 'mixte',
    ])->assertForbidden();
    actingAs($agent)->post(route('responsable.agents.reset', $cible))->assertForbidden();
    actingAs($agent)->post(route('responsable.agents.desactiver', $cible), [])->assertForbidden();
    actingAs($agent)->patch(route('contacts.reassigner', $contact), ['proprietaire_id' => $chef->id])->assertForbidden();
    actingAs($agent)->post(route('contacts.reassigner-lot'), [
        'proprietaire_id' => $chef->id, 'contacts' => [$contact->id],
    ])->assertForbidden();
    actingAs($agent)->post(route('responsable.contacts-supprimes.restaurer', $supprime->id), [
        'proprietaire_id' => $agent->id,
    ])->assertForbidden();

    expect($cible->fresh()->estActif())->toBeTrue()
        ->and($cible->fresh()->name)->not->toBe('Pirate');
});

/*
|--------------------------------------------------------------------------
| 404 — un responsable ne franchit pas la frontière de son entreprise
|--------------------------------------------------------------------------
*/

it('donne un 404 sur un agent d’une autre entreprise, jamais un 403', function () {
    ['chef' => $chef, 'agentAilleurs' => $etranger] = deuxMaisonsRivales();

    actingAs($chef)->get(route('responsable.agents.edit', $etranger))->assertNotFound();
    actingAs($chef)->patch(route('responsable.agents.update', $etranger), [
        'name' => 'Renommé', 'email' => 'pirate@x.sn', 'mode_travail' => 'mixte',
    ])->assertNotFound();
    actingAs($chef)->post(route('responsable.agents.reset', $etranger))->assertNotFound();
    actingAs($chef)->get(route('responsable.agents.desactiver.confirmer', $etranger))->assertNotFound();
    actingAs($chef)->post(route('responsable.agents.desactiver', $etranger), [])->assertNotFound();

    expect($etranger->fresh()->name)->toBe('Agent Ailleurs')
        ->and($etranger->fresh()->estActif())->toBeTrue();
});

it('donne un 404 sur une fiche d’une autre entreprise', function () {
    ['chef' => $chef, 'agentAilleurs' => $etranger] = deuxMaisonsRivales();

    $ficheAilleurs = Contact::factory()->for($etranger, 'utilisateur')->create(['nom' => 'Pharmacie Ailleurs']);
    $supprimeeAilleurs = Contact::factory()->for($etranger, 'utilisateur')->create();
    $supprimeeAilleurs->delete();

    actingAs($chef)->patch(route('contacts.reassigner', $ficheAilleurs), [
        'proprietaire_id' => $chef->id,
    ])->assertNotFound();

    actingAs($chef)->post(route('responsable.contacts-supprimes.restaurer', $supprimeeAilleurs->id), [
        'proprietaire_id' => $chef->id,
    ])->assertNotFound();

    expect($ficheAilleurs->fresh()->utilisateur_id)->toBe($etranger->id)
        ->and($supprimeeAilleurs->fresh()->trashed())->toBeTrue();
});

it('ignore silencieusement les fiches d’ailleurs glissées dans un lot', function () {
    ['chef' => $chef, 'agent' => $agent, 'agentAilleurs' => $etranger] = deuxMaisonsRivales();

    $mienne = Contact::factory()->for($agent, 'utilisateur')->create();
    $ailleurs = Contact::factory()->for($etranger, 'utilisateur')->create();

    actingAs($chef)->post(route('contacts.reassigner-lot'), [
        'proprietaire_id' => $chef->id,
        'contacts' => [$mienne->id, $ailleurs->id],
    ])->assertRedirect(route('responsable.contacts'));

    expect($mienne->fresh()->utilisateur_id)->toBe($chef->id)
        // Elle n'entre jamais dans le lot : le global scope l'écarte à la
        // résolution, avant toute écriture.
        ->and($ailleurs->fresh()->utilisateur_id)->toBe($etranger->id);
});

it('donne un 404 sur une fusion visant une fiche d’une autre entreprise', function () {
    ['chef' => $chef, 'agent' => $agent, 'agentAilleurs' => $etranger] = deuxMaisonsRivales();

    $mienne = Contact::factory()->for($agent, 'utilisateur')->create();
    $ailleurs = Contact::factory()->for($etranger, 'utilisateur')->create();

    actingAs($chef)->post(route('responsable.doublons.fusionner'), [
        'principale_id' => $mienne->id,
        'absorbee_id' => $ailleurs->id,
    ])->assertNotFound();

    actingAs($chef)->post(route('responsable.doublons.fusionner'), [
        'principale_id' => $ailleurs->id,
        'absorbee_id' => $mienne->id,
    ])->assertNotFound();

    expect($mienne->fresh()->trashed())->toBeFalse()
        ->and($ailleurs->fresh()->trashed())->toBeFalse();
});

it('refuse un destinataire d’une autre entreprise dans une désactivation', function () {
    ['chef' => $chef, 'agent' => $agent, 'agentAilleurs' => $etranger] = deuxMaisonsRivales();

    Contact::factory()->for($agent, 'utilisateur')->create();

    actingAs($chef)->post(route('responsable.agents.desactiver', $agent), [
        'proprietaire_id' => $etranger->id,
    ])->assertSessionHasErrors('proprietaire_id');

    expect($agent->fresh()->estActif())->toBeTrue();
});

/*
|--------------------------------------------------------------------------
| Les listes ne laissent rien filtrer non plus
|--------------------------------------------------------------------------
*/

it('ne montre aucune donnée d’une autre entreprise dans les écrans de pilotage', function () {
    ['chef' => $chef, 'agentAilleurs' => $etranger] = deuxMaisonsRivales();

    Contact::factory()->for($etranger, 'utilisateur')->create(['nom' => 'Pharmacie Ailleurs', 'zone' => 'Mermoz']);
    Contact::factory()->for($etranger, 'utilisateur')->create(['nom' => 'Pharmacie Ailleurs Mermoz', 'zone' => 'Mermoz']);
    $supprimeeAilleurs = Contact::factory()->for($etranger, 'utilisateur')->create(['nom' => 'Pharmacie Effacée']);
    $supprimeeAilleurs->delete();

    foreach ([
        'responsable.tableau-de-bord',
        'responsable.agents.index',
        'responsable.contacts',
        'responsable.contacts-supprimes',
        'responsable.doublons',
    ] as $ecran) {
        actingAs($chef)->get(route($ecran))
            ->assertOk()
            ->assertDontSee('Pharmacie Ailleurs')
            ->assertDontSee('Pharmacie Effacée')
            ->assertDontSee('Agent Ailleurs')
            ->assertDontSee('Chef Ailleurs');
    }
});

/*
|--------------------------------------------------------------------------
| LE test qui doit échouer si le filtre saute
|
| Il ne vérifie pas un écran : il vérifie que la PORTÉE elle-même filtre. Si
| quelqu'un retire `deLEntreprise()` d'une lecture de User, ou le global scope
| d'une lecture de Contact, c'est ici que ça se voit — sans dépendre du balisage
| d'une vue, qui peut changer pour vingt bonnes raisons.
|--------------------------------------------------------------------------
*/

it('ne laisse aucune portée voir au-delà de l’entreprise connectée', function () {
    ['chef' => $chef, 'agentAilleurs' => $etranger] = deuxMaisonsRivales();

    Contact::factory()->count(4)->for($etranger, 'utilisateur')->create();
    $supprimeeAilleurs = Contact::factory()->for($etranger, 'utilisateur')->create();
    $supprimeeAilleurs->delete();

    actingAs($chef);

    expect(Contact::query()->count())->toBe(0)
        ->and(Contact::query()->supprimes()->count())->toBe(0)
        ->and(User::query()->deLEntreprise($chef->entreprise_id)->pluck('id'))
        ->not->toContain($etranger->id)
        // Et le contrôle inverse : sans le filtre, l'étranger EST visible.
        // Sans cette ligne, le test passerait aussi sur une base vide.
        ->and(User::query()->count())->toBeGreaterThan(
            User::query()->deLEntreprise($chef->entreprise_id)->count()
        );
});
