<?php

use App\Enums\ModeTravail;
use App\Enums\StatutContact;
use App\Models\Contact;
use App\Models\Entreprise;
use App\Models\Interaction;
use App\Models\User;

use function Pest\Laravel\actingAs;

/*
|--------------------------------------------------------------------------
| Correction d'une interaction (§3.10) : éditable 48 h, figée ensuite, jamais
| supprimable.
|--------------------------------------------------------------------------
*/

/**
 * @return array{0: User, 1: Contact}
 */
function auteurEtContact(): array
{
    $agent = User::factory()->for(Entreprise::factory())->create(['mode_travail' => ModeTravail::Mixte]);

    return [$agent, Contact::factory()->for($agent, 'utilisateur')->create()];
}

function interactionAgee(Contact $contact, User $auteur, int $joursAvant): Interaction
{
    $interaction = Interaction::factory()->for($contact, 'contact')->create([
        'utilisateur_id' => $auteur->id,
        'date_evenement' => now()->subDays($joursAvant),
    ]);

    // Antidater la SAISIE (created_at), c'est elle qui décide du délai de 48 h.
    $interaction->forceFill(['created_at' => now()->subDays($joursAvant)])->save();

    return $interaction->refresh();
}

it('modifie une interaction de moins de 48 h, y compris sa date d\'événement', function () {
    [$agent, $contact] = auteurEtContact();
    $interaction = Interaction::factory()->for($contact, 'contact')->create([
        'utilisateur_id' => $agent->id,
        'note' => 'Note initiale',
    ]);

    actingAs($agent)->patch(route('interactions.update', $interaction), [
        'type' => 'visite',
        'note' => 'Note corrigée',
        'statut' => StatutContact::Interesse->value,
        'date_evenement' => now()->subDay()->toDateString(),
    ])->assertRedirect(route('contacts.show', $contact));

    $interaction->refresh();
    expect($interaction->note)->toBe('Note corrigée')
        ->and($interaction->date_evenement->toDateString())->toBe(now()->subDay()->toDateString())
        ->and($contact->refresh()->statut)->toBe(StatutContact::Interesse);
});

it('refuse une date d\'événement dans le futur à l\'édition', function () {
    [$agent, $contact] = auteurEtContact();
    $interaction = Interaction::factory()->for($contact, 'contact')->create(['utilisateur_id' => $agent->id]);

    actingAs($agent)->patch(route('interactions.update', $interaction), [
        'type' => 'visite',
        'note' => 'Correction',
        'statut' => StatutContact::Interesse->value,
        'date_evenement' => now()->addWeek()->toDateString(),
    ])->assertSessionHasErrors('date_evenement');
});

it('redirige vers la correction quand la ligne dépasse 48 h', function () {
    [$agent, $contact] = auteurEtContact();
    $figee = interactionAgee($contact, $agent, 3);

    actingAs($agent)->get(route('interactions.edit', $figee))
        ->assertRedirect(route('interactions.correction', $figee));

    // Une tentative d'édition directe est renvoyée elle aussi, sans rien changer.
    actingAs($agent)->patch(route('interactions.update', $figee), [
        'type' => 'visite',
        'note' => 'Réécriture interdite',
        'statut' => StatutContact::Signe->value,
        'date_evenement' => now()->toDateString(),
    ])->assertRedirect(route('interactions.correction', $figee));

    expect($figee->refresh()->note)->not->toBe('Réécriture interdite');
});

it('ajoute une correction en nouvelle ligne sans altérer l\'originale', function () {
    [$agent, $contact] = auteurEtContact();
    $figee = interactionAgee($contact, $agent, 4);
    $noteOrigine = $figee->note;

    actingAs($agent)->post(route('interactions.correction.store', $figee), [
        'type' => 'visite',
        'note' => 'Précision ajoutée aujourd\'hui.',
        'statut' => StatutContact::Interesse->value,
        'date_evenement' => now()->toDateString(),
    ])->assertRedirect(route('contacts.show', $contact));

    // Deux lignes désormais ; l'originale intacte, la nouvelle datée d'aujourd'hui.
    expect($contact->interactions()->count())->toBe(2)
        ->and($figee->refresh()->note)->toBe($noteOrigine);

    $nouvelle = $contact->interactions()->where('note', 'Précision ajoutée aujourd\'hui.')->first();
    expect($nouvelle->date_evenement->toDateString())->toBe(now()->toDateString());
});

it('n\'expose aucune route de suppression d\'interaction', function () {
    [$agent, $contact] = auteurEtContact();
    $interaction = Interaction::factory()->for($contact, 'contact')->create(['utilisateur_id' => $agent->id]);

    // Aucune route DELETE : l'URI n'accepte que PATCH → 405, jamais une suppression.
    actingAs($agent)->delete('/interactions/'.$interaction->id)->assertStatus(405);

    expect(Interaction::find($interaction->id))->not->toBeNull();
});

it('ne recalcule pas le statut courant depuis une ligne ancienne éditée', function () {
    [$agent, $contact] = auteurEtContact();

    $ancienne = Interaction::factory()->for($contact, 'contact')->create([
        'utilisateur_id' => $agent->id,
        'statut_resultant' => StatutContact::Interesse,
        'date_evenement' => now()->subDays(5),
    ]);
    Interaction::factory()->for($contact, 'contact')->create([
        'utilisateur_id' => $agent->id,
        'statut_resultant' => StatutContact::Signe,
        'date_evenement' => now()->subDay(),
    ]);
    $contact->update(['statut' => StatutContact::Signe]);

    // On corrige la ligne ANCIENNE : le statut courant doit rester celui de la
    // ligne la plus récente (Signé), pas retomber sur la correction (§3.10).
    actingAs($agent)->patch(route('interactions.update', $ancienne), [
        'type' => 'visite',
        'note' => 'Correction de l\'ancienne visite.',
        'statut' => StatutContact::EnReflexion->value,
        'date_evenement' => now()->subDays(5)->toDateString(),
    ])->assertRedirect();

    expect($contact->refresh()->statut)->toBe(StatutContact::Signe);
});

it('permet au responsable de corriger la ligne d\'un agent, refuse un agent étranger (404)', function () {
    $entreprise = Entreprise::factory()->create();
    $resp = User::factory()->for($entreprise)->responsable()->create(['mode_travail' => ModeTravail::Mixte]);
    $agent = User::factory()->for($entreprise)->create(['mode_travail' => ModeTravail::Mixte]);
    $autreAgent = User::factory()->for($entreprise)->create();

    $contact = Contact::factory()->for($agent, 'utilisateur')->create();
    $interaction = Interaction::factory()->for($contact, 'contact')->create(['utilisateur_id' => $agent->id]);

    // Le responsable voit toute l'entreprise → il peut corriger.
    actingAs($resp)->patch(route('interactions.update', $interaction), [
        'type' => 'visite',
        'note' => 'Correction par le responsable.',
        'statut' => StatutContact::Interesse->value,
        'date_evenement' => now()->toDateString(),
    ])->assertRedirect();

    expect($interaction->refresh()->note)->toBe('Correction par le responsable.');

    // Un autre agent (non propriétaire) ne voit même pas la ligne → 404.
    actingAs($autreAgent)->get(route('interactions.edit', $interaction))->assertNotFound();
});
