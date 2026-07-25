<?php

use App\Enums\StatutContact;
use App\Models\Contact;
use App\Models\Entreprise;
use App\Models\Interaction;
use App\Models\User;

use function Pest\Laravel\actingAs;

/*
|--------------------------------------------------------------------------
| Création enchaînée : nouvelle pharmacie + premier compte-rendu, une seule
| validation, atomique (§3.1, §9).
|--------------------------------------------------------------------------
*/

function commercialTerrain(): User
{
    return User::factory()->for(Entreprise::factory())->create(['mode_travail' => \App\Enums\ModeTravail::Terrain]);
}

it('crée une pharmacie et son premier compte-rendu en une seule validation', function () {
    $u = commercialTerrain();

    actingAs($u)->post(route('contacts.store'), [
        'avec_compte_rendu' => '1',
        'nom' => 'Pharmacie Sahel',
        'zone' => 'Mermoz',
        'latitude' => '14.716500',
        'longitude' => '-17.472300',
        'type' => 'visite',
        'note' => 'Première visite, présentation faite.',
        'statut' => StatutContact::EnReflexion->value,
        'date_evenement' => now()->toDateString(),
    ])->assertRedirect();

    $contact = Contact::where('nom', 'Pharmacie Sahel')->first();

    expect($contact)->not->toBeNull()
        ->and($contact->utilisateur_id)->toBe($u->id)
        // Le statut vient du compte-rendu, pas resté à « nouveau » (§3.8).
        ->and($contact->statut)->toBe(StatutContact::EnReflexion)
        // La position est sur le CONTACT (§3.6)…
        ->and($contact->aDesCoordonnees())->toBeTrue();

    $interaction = $contact->interactions()->first();
    expect($interaction)->not->toBeNull()
        ->and($interaction->statut_resultant)->toBe(StatutContact::EnReflexion);
});

it('crée le contact sans compte-rendu quand le marqueur est absent (comportement Phase 3)', function () {
    $u = commercialTerrain();

    actingAs($u)->post(route('contacts.store'), ['nom' => 'Pharmacie Simple'])
        ->assertRedirect();

    $contact = Contact::where('nom', 'Pharmacie Simple')->first();
    expect($contact)->not->toBeNull()
        ->and($contact->statut)->toBe(StatutContact::Nouveau)
        ->and($contact->interactions()->count())->toBe(0);
});

it('annule tout si le compte-rendu est invalide : ni contact, ni interaction', function () {
    $u = commercialTerrain();

    actingAs($u)->post(route('contacts.store'), [
        'avec_compte_rendu' => '1',
        'nom' => 'Pharmacie Fantôme',
        'type' => 'visite',
        'note' => '', // invalide
        'statut' => StatutContact::Interesse->value,
        'date_evenement' => now()->toDateString(),
    ])->assertSessionHasErrors('note');

    // La validation échoue avant toute écriture : rien n'est créé.
    expect(Contact::where('nom', 'Pharmacie Fantôme')->exists())->toBeFalse();
});

it('n\'enregistre aucune coordonnée sur l\'interaction (le GPS est sur le contact)', function () {
    $u = commercialTerrain();

    actingAs($u)->post(route('contacts.store'), [
        'avec_compte_rendu' => '1',
        'nom' => 'Pharmacie GPS',
        'latitude' => '14.70',
        'longitude' => '-17.47',
        'type' => 'visite',
        'note' => 'Visite géolocalisée.',
        'statut' => StatutContact::Interesse->value,
        'date_evenement' => now()->toDateString(),
    ])->assertRedirect();

    $interaction = Interaction::first();
    // La table interactions ne porte aucune colonne de coordonnées (§3.6).
    expect(array_key_exists('latitude', $interaction->getAttributes()))->toBeFalse()
        ->and(array_key_exists('longitude', $interaction->getAttributes()))->toBeFalse();
});

it('conserve la barrière anti-doublon téléphone de la Phase 3', function () {
    $u = commercialTerrain();
    // Un premier contact avec un téléphone.
    Contact::factory()->for($u, 'utilisateur')->create(['telephone' => '33 825 44 12']);

    // Nouvelle pharmacie AVEC le même numéro → doublon « mien » : on est renvoyé
    // vers la fiche existante, rien de neuf n'est créé.
    actingAs($u)->post(route('contacts.store'), [
        'avec_compte_rendu' => '1',
        'nom' => 'Pharmacie Doublon',
        'telephone' => '33 825 44 12',
        'type' => 'visite',
        'note' => 'Tentative de doublon.',
        'statut' => StatutContact::Interesse->value,
        'date_evenement' => now()->toDateString(),
    ]);

    expect(Contact::where('nom', 'Pharmacie Doublon')->exists())->toBeFalse()
        ->and(Interaction::count())->toBe(0);
});
