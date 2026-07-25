<?php

use App\Models\Contact;
use App\Models\Entreprise;
use App\Models\Interaction;
use App\Models\Interlocuteur;
use App\Models\User;

use function Pest\Laravel\actingAs;

/*
|--------------------------------------------------------------------------
| Interlocuteurs (§3.9, §9). Suppression individuelle DÉFINITIVE (forceDelete) :
| les lignes d'historique qui le mentionnaient survivent.
|--------------------------------------------------------------------------
*/

/**
 * @return array{0: User, 1: Contact}
 */
function agentAvecContact(): array
{
    $agent = User::factory()->for(Entreprise::factory())->create();

    return [$agent, Contact::factory()->for($agent, 'utilisateur')->create()];
}

it('ajoute un interlocuteur à un contact', function () {
    [$agent, $contact] = agentAvecContact();

    actingAs($agent)->post(route('interlocuteurs.store', $contact), [
        'nom' => 'Dr Aïssatou Ndour',
        'poste' => 'Titulaire',
        'telephone' => '77 512 33 21',
    ])->assertRedirect(route('contacts.show', $contact));

    $interlocuteur = Interlocuteur::where('nom', 'Dr Aïssatou Ndour')->first();
    expect($interlocuteur)->not->toBeNull()
        ->and($interlocuteur->contact_id)->toBe($contact->id)
        ->and($interlocuteur->entreprise_id)->toBe($contact->entreprise_id);
});

it('modifie un interlocuteur', function () {
    [$agent, $contact] = agentAvecContact();
    $interlocuteur = Interlocuteur::factory()->for($contact, 'contact')->create(['poste' => 'Adjoint']);

    actingAs($agent)->patch(route('interlocuteurs.update', $interlocuteur), [
        'nom' => $interlocuteur->nom,
        'poste' => 'Titulaire',
    ])->assertRedirect(route('contacts.show', $contact));

    expect($interlocuteur->refresh()->poste)->toBe('Titulaire');
});

it('supprime définitivement un interlocuteur en laissant l\'historique intact', function () {
    [$agent, $contact] = agentAvecContact();
    $interlocuteur = Interlocuteur::factory()->for($contact, 'contact')->create();
    $interaction = Interaction::factory()->for($contact, 'contact')->create([
        'utilisateur_id' => $agent->id,
        'interlocuteur_id' => $interlocuteur->id,
    ]);

    actingAs($agent)->delete(route('interlocuteurs.destroy', $interlocuteur))
        ->assertRedirect(route('contacts.show', $contact));

    // Définitif : plus aucune trace, même parmi les corbeilles.
    expect(Interlocuteur::withTrashed()->find($interlocuteur->id))->toBeNull()
        // …mais la ligne d'historique survit (elle perd sa référence).
        ->and(Interaction::find($interaction->id))->not->toBeNull();
});

it('empêche d\'ajouter un interlocuteur au contact d\'un collègue (404)', function () {
    $entreprise = Entreprise::factory()->create();
    $agentA = User::factory()->for($entreprise)->create();
    $agentB = User::factory()->for($entreprise)->create();
    $contactB = Contact::factory()->for($agentB, 'utilisateur')->create();

    actingAs($agentA)->post(route('interlocuteurs.store', $contactB), ['nom' => 'Intrus'])
        ->assertNotFound();

    expect(Interlocuteur::where('nom', 'Intrus')->exists())->toBeFalse();
});

it('empêche de modifier l\'interlocuteur d\'un collègue (404)', function () {
    $entreprise = Entreprise::factory()->create();
    $agentA = User::factory()->for($entreprise)->create();
    $agentB = User::factory()->for($entreprise)->create();
    $contactB = Contact::factory()->for($agentB, 'utilisateur')->create();
    $interlocuteurB = Interlocuteur::factory()->for($contactB, 'contact')->create();

    actingAs($agentA)->get(route('interlocuteurs.edit', $interlocuteurB))->assertNotFound();
});
