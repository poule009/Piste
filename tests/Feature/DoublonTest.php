<?php

use App\Models\Contact;
use App\Models\Entreprise;
use App\Models\Interlocuteur;
use App\Models\User;

use function Pest\Laravel\actingAs;

/*
|--------------------------------------------------------------------------
| Détection de doublon (§3.2, §7).
| Téléphone d'officine : bloque. Email d'interlocuteur : avertit seulement.
| Aucune détection sur le nom.
|--------------------------------------------------------------------------
*/

/**
 * @return array{0: User, 1: User} agent A, agent B (même entreprise)
 */
function deuxAgents(): array
{
    $entreprise = Entreprise::factory()->create();

    return [
        User::factory()->for($entreprise)->create(),
        User::factory()->for($entreprise)->create(),
    ];
}

it('propose d\'ouvrir la fiche existante pour un doublon parmi mes contacts', function () {
    [$agent] = deuxAgents();
    $mien = Contact::factory()->for($agent, 'utilisateur')->create([
        'nom' => 'Ma Pharmacie',
        'telephone' => '33 825 40 12',
    ]);

    actingAs($agent)->post(route('contacts.store'), [
        'nom' => 'Doublon Tenté',
        'telephone' => '+221 33 825 4012',
    ])->assertRedirect(route('contacts.show', $mien));

    expect(Contact::where('nom', 'Doublon Tenté')->exists())->toBeFalse();
});

it('bloque un doublon appartenant à un collègue et ne crée rien', function () {
    [$agentA, $agentB] = deuxAgents();
    Contact::factory()->for($agentB, 'utilisateur')->create([
        'nom' => 'Pharmacie Confidentielle',
        'zone' => 'Zone Secrète',
        'telephone' => '33 825 40 12',
    ]);

    $reponse = actingAs($agentA)->post(route('contacts.store'), [
        'nom' => 'Tentative Bloquée',
        'telephone' => '33 825 40 12',
    ]);

    $reponse->assertSessionHasErrors('telephone');
    expect(Contact::where('nom', 'Tentative Bloquée')->exists())->toBeFalse();
});

it('ne révèle rien du contact d\'un collègue via l\'API de vérification', function () {
    [$agentA, $agentB] = deuxAgents();
    Contact::factory()->for($agentB, 'utilisateur')->create([
        'nom' => 'Pharmacie Confidentielle',
        'zone' => 'Zone Secrète',
        'telephone' => '33 825 40 12',
    ]);

    $reponse = actingAs($agentA)->postJson(route('verification.doublon'), [
        'champ' => 'telephone',
        'valeur' => '33 825 40 12',
    ]);

    $reponse->assertOk();
    // La réponse ne contient QUE l'état : ni nom, ni zone, ni propriétaire.
    expect($reponse->json())->toBe(['etat' => 'collegue']);
    $reponse->assertDontSee('Pharmacie Confidentielle')->assertDontSee('Zone Secrète');
});

it('détecte le même numéro saisi sous trois formes différentes', function () {
    [$agent] = deuxAgents();
    Contact::factory()->for($agent, 'utilisateur')->create(['telephone' => '33 825 40 12']);

    foreach (['33 825 40 12', '+221 33 825 40 12', '00221338254012'] as $forme) {
        actingAs($agent)->postJson(route('verification.doublon'), [
            'champ' => 'telephone',
            'valeur' => $forme,
        ])->assertJson(['etat' => 'mien']);
    }
});

it('n\'effectue aucune détection sur le nom', function () {
    [$agent] = deuxAgents();
    Contact::factory()->for($agent, 'utilisateur')->create([
        'nom' => 'Pharmacie du Marché',
        'telephone' => null,
    ]);

    actingAs($agent)->post(route('contacts.store'), ['nom' => 'Pharmacie du Marché'])
        ->assertRedirect();

    expect(Contact::where('nom', 'Pharmacie du Marché')->count())->toBe(2);
});

it('avertit d\'un email d\'interlocuteur déjà utilisé sans empêcher l\'enregistrement', function () {
    [$agent] = deuxAgents();
    $contact1 = Contact::factory()->for($agent, 'utilisateur')->create();
    Interlocuteur::factory()->for($contact1, 'contact')->create(['email' => 'partage@pharma.sn']);

    // L'API signale l'existence (comparaison insensible à la casse)…
    actingAs($agent)->postJson(route('verification.doublon'), [
        'champ' => 'email',
        'valeur' => 'PARTAGE@pharma.sn',
    ])->assertJson(['existe' => true]);

    // …mais l'enregistrement d'un second interlocuteur avec le même email passe.
    $contact2 = Contact::factory()->for($agent, 'utilisateur')->create();
    actingAs($agent)->post(route('interlocuteurs.store', $contact2), [
        'nom' => 'Même Personne',
        'email' => 'partage@pharma.sn',
    ])->assertRedirect(route('contacts.show', $contact2));

    expect(Interlocuteur::where('email', 'partage@pharma.sn')->count())->toBe(2);
});

it('la vérification de doublon est limitée en fréquence', function () {
    [$agent] = deuxAgents();

    $routeThrottle = collect(app('router')->getRoutes())->first(
        fn ($route) => $route->getName() === 'verification.doublon'
    );

    expect($routeThrottle->gatherMiddleware())->toContain('throttle:30,1');
});
