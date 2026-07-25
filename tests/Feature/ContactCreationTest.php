<?php

use App\Enums\StatutContact;
use App\Models\Contact;
use App\Models\Entreprise;
use App\Models\User;

use function Pest\Laravel\actingAs;

function commercial(): User
{
    return User::factory()->for(Entreprise::factory())->create();
}

/*
|--------------------------------------------------------------------------
| Création (§3.4, §3.5, §6, §7).
|--------------------------------------------------------------------------
*/

it('crée une pharmacie avec le seul nom', function () {
    $u = commercial();

    actingAs($u)->post(route('contacts.store'), ['nom' => 'Pharmacie Minimale'])
        ->assertRedirect();

    $contact = Contact::where('nom', 'Pharmacie Minimale')->first();

    expect($contact)->not->toBeNull()
        ->and($contact->statut)->toBe(StatutContact::Nouveau)
        ->and($contact->utilisateur_id)->toBe($u->id)
        ->and($contact->entreprise_id)->toBe($u->entreprise_id)
        ->and($contact->aDesCoordonnees())->toBeFalse();
});

it('force le statut à nouveau même si un statut est injecté', function () {
    $u = commercial();

    actingAs($u)->post(route('contacts.store'), [
        'nom' => 'Pharmacie Injectée',
        'statut' => StatutContact::Signe->value,
    ]);

    expect(Contact::where('nom', 'Pharmacie Injectée')->first()->statut)
        ->toBe(StatutContact::Nouveau);
});

it('ignore un utilisateur_id injecté : le propriétaire est l\'utilisateur connecté', function () {
    $u = commercial();
    $autre = User::factory()->for($u->entreprise)->create();

    actingAs($u)->post(route('contacts.store'), [
        'nom' => 'Pharmacie Volée',
        'utilisateur_id' => $autre->id,
    ]);

    expect(Contact::where('nom', 'Pharmacie Volée')->first()->utilisateur_id)->toBe($u->id);
});

it('ignore un entreprise_id injecté', function () {
    $u = commercial();
    $autreEntreprise = Entreprise::factory()->create();

    actingAs($u)->post(route('contacts.store'), [
        'nom' => 'Pharmacie Déplacée',
        'entreprise_id' => $autreEntreprise->id,
    ]);

    expect(Contact::where('nom', 'Pharmacie Déplacée')->first()->entreprise_id)
        ->toBe($u->entreprise_id);
});

it('enregistre les coordonnées quand elles sont fournies ensemble', function () {
    $u = commercial();

    actingAs($u)->post(route('contacts.store'), [
        'nom' => 'Pharmacie Géolocalisée',
        'latitude' => '14.706500',
        'longitude' => '-17.472100',
    ])->assertRedirect();

    $contact = Contact::where('nom', 'Pharmacie Géolocalisée')->first();
    expect($contact->aDesCoordonnees())->toBeTrue();
});

it('refuse une latitude sans longitude', function () {
    $u = commercial();

    actingAs($u)->post(route('contacts.store'), [
        'nom' => 'Pharmacie Bancale',
        'latitude' => '14.7',
    ])->assertSessionHasErrors('longitude');
});

it('conserve la saisie et les coordonnées captées après une erreur de validation', function () {
    $u = commercial();

    actingAs($u)->post(route('contacts.store'), [
        'nom' => '', // invalide
        'latitude' => '14.706500',
        'longitude' => '-17.472100',
    ])->assertSessionHasErrors('nom');

    // Le formulaire réaffiché reprend les coordonnées : elles ne sont pas perdues.
    actingAs($u)->get(route('contacts.create'))
        ->assertOk()
        ->assertSee("latInit: '14.706500'", false)
        ->assertSee("lngInit: '-17.472100'", false);
});

it('refuse un téléphone sans assez de chiffres', function () {
    $u = commercial();

    actingAs($u)->post(route('contacts.store'), [
        'nom' => 'Pharmacie Numéro Court',
        'telephone' => '12 34',
    ])->assertSessionHasErrors('telephone');
});
