<?php

use App\Models\Contact;
use App\Models\Entreprise;
use App\Models\User;

use function Pest\Laravel\actingAs;

/*
|--------------------------------------------------------------------------
| Isolation par agent (§3.1). Le filtre par propriétaire N'EST PAS automatique :
| ces tests échouent si Contact::visiblePar est retiré des requêtes de liste et
| de lecture — c'est précisément leur raison d'être.
|--------------------------------------------------------------------------
*/

/**
 * @return array{0: User, 1: User, 2: User} responsable, agent A, agent B (même entreprise)
 */
function troisRoles(): array
{
    $entreprise = Entreprise::factory()->create();

    return [
        User::factory()->for($entreprise)->responsable()->create(),
        User::factory()->for($entreprise)->create(),
        User::factory()->for($entreprise)->create(),
    ];
}

it('un agent ne voit que ses propres contacts dans la liste', function () {
    [$resp, $agentA, $agentB] = troisRoles();

    Contact::factory()->for($agentA, 'utilisateur')->create(['nom' => 'Pharmacie AAA']);
    Contact::factory()->for($agentB, 'utilisateur')->create(['nom' => 'Pharmacie BBB']);

    actingAs($agentA)->get(route('contacts.index'))
        ->assertOk()
        ->assertSee('Pharmacie AAA')
        ->assertDontSee('Pharmacie BBB');
});

it('un responsable voit tous les contacts de son entreprise', function () {
    [$resp, $agentA, $agentB] = troisRoles();

    Contact::factory()->for($agentA, 'utilisateur')->create(['nom' => 'Pharmacie AAA']);
    Contact::factory()->for($agentB, 'utilisateur')->create(['nom' => 'Pharmacie BBB']);

    actingAs($resp)->get(route('contacts.index'))
        ->assertOk()
        ->assertSee('Pharmacie AAA')
        ->assertSee('Pharmacie BBB');
});

it('la recherche d\'un agent ne remonte pas le contact d\'un collègue', function () {
    [$resp, $agentA, $agentB] = troisRoles();

    Contact::factory()->for($agentB, 'utilisateur')->create(['nom' => 'Pharmacie Introuvable', 'zone' => 'Mermoz']);

    actingAs($agentA)->get(route('contacts.index', ['q' => 'Introuvable']))
        ->assertOk()
        ->assertDontSee('Pharmacie Introuvable');
});

it('un agent qui force la fiche d\'un collègue reçoit un 404', function () {
    [$resp, $agentA, $agentB] = troisRoles();

    $contactB = Contact::factory()->for($agentB, 'utilisateur')->create();

    actingAs($agentA)->get(route('contacts.show', $contactB))->assertNotFound();
});

it('un contact d\'une autre entreprise donne un 404', function () {
    [$resp, $agentA] = troisRoles();

    $autreEntreprise = Entreprise::factory()->create();
    $etranger = User::factory()->for($autreEntreprise)->create();
    $contactEtranger = Contact::factory()->for($etranger, 'utilisateur')->create();

    actingAs($agentA)->get(route('contacts.show', $contactEtranger))->assertNotFound();
});

it('un contact supprimé donne un 404', function () {
    [$resp, $agentA] = troisRoles();

    $contact = Contact::factory()->for($agentA, 'utilisateur')->create();
    $contact->delete();

    actingAs($agentA)->get(route('contacts.show', $contact))->assertNotFound();
});

it('un responsable peut ouvrir la fiche d\'un contact de son agent', function () {
    [$resp, $agentA] = troisRoles();

    $contact = Contact::factory()->for($agentA, 'utilisateur')->create(['nom' => 'Pharmacie Vue']);

    actingAs($resp)->get(route('contacts.show', $contact))
        ->assertOk()
        ->assertSee('Pharmacie Vue');
});
