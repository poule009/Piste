<?php

use App\Models\Contact;
use App\Models\Entreprise;
use App\Models\Interaction;
use App\Models\Interlocuteur;
use App\Models\User;

use function Pest\Laravel\actingAs;

/*
|--------------------------------------------------------------------------
| Rendu : chaque écran de la phase doit s'afficher sans erreur d'exécution
| Blade, y compris sur un contact « nu » (sans téléphone, GPS, interlocuteur
| ni historique) — l'absence de données est un état normal (§3.5, §8).
|--------------------------------------------------------------------------
*/

function agentEtContactRiche(): array
{
    $agent = User::factory()->for(Entreprise::factory())->create();
    $contact = Contact::factory()->for($agent, 'utilisateur')->create();
    $interlocuteur = Interlocuteur::factory()->for($contact, 'contact')->create();
    Interaction::factory()->count(3)->for($contact, 'contact')->create(['utilisateur_id' => $agent->id]);

    return [$agent, $contact, $interlocuteur];
}

it('affiche la liste, la création, la fiche, l\'édition et l\'historique', function () {
    [$agent, $contact] = agentEtContactRiche();

    actingAs($agent)->get(route('contacts.index'))->assertOk();
    actingAs($agent)->get(route('contacts.create'))->assertOk()->assertSee('Nouvelle pharmacie');
    actingAs($agent)->get(route('contacts.show', $contact))->assertOk();
    actingAs($agent)->get(route('contacts.edit', $contact))->assertOk()->assertSee('Modifier la pharmacie');
    actingAs($agent)->get(route('contacts.historique', $contact))->assertOk()->assertSee('Historique');
});

it('affiche les formulaires d\'interlocuteur', function () {
    [$agent, $contact, $interlocuteur] = agentEtContactRiche();

    actingAs($agent)->get(route('interlocuteurs.create', $contact))->assertOk()->assertSee('Nouvel interlocuteur');
    actingAs($agent)->get(route('interlocuteurs.edit', $interlocuteur))->assertOk();
});

it('affiche une fiche nue (sans téléphone, GPS, interlocuteur ni historique) sans erreur', function () {
    $agent = User::factory()->for(Entreprise::factory())->create();
    $contact = Contact::factory()->for($agent, 'utilisateur')->sansCoordonnees()->create([
        'telephone' => null,
        'zone' => null,
        'adresse' => null,
    ]);

    actingAs($agent)->get(route('contacts.show', $contact))
        ->assertOk()
        ->assertSee($contact->nom)
        ->assertSee('Ajouter un interlocuteur')
        // Les deux gestes de suivi sont passés en TÊTE de fiche en Phase 6. Le
        // bouton « Email » y est présent même sur une fiche nue : il mène alors
        // à l'ajout d'un interlocuteur, jamais à un bouton muet (Phase 6 §3.5).
        ->assertSee('Compte-rendu')
        ->assertSee('Email');
});

it('affiche le bandeau d\'annulation après une suppression', function () {
    [$agent, $contact] = agentEtContactRiche();

    actingAs($agent)->delete(route('contacts.destroy', $contact))
        ->assertRedirect(route('contacts.index'));

    actingAs($agent)->get(route('contacts.index'))
        ->assertOk()
        ->assertSee('supprimée')
        ->assertSee('Annuler');
});

it('restaure un contact via le bandeau d\'annulation', function () {
    [$agent, $contact] = agentEtContactRiche();
    $contact->delete();

    actingAs($agent)->post(route('contacts.restore', $contact))
        ->assertRedirect(route('contacts.show', $contact));

    expect(Contact::find($contact->id))->not->toBeNull();
});
