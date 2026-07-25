<?php

use App\Enums\ModeTravail;
use App\Enums\StatutContact;
use App\Enums\TypeInteraction;
use App\Models\Contact;
use App\Models\Entreprise;
use App\Models\Interaction;
use App\Models\User;

use function Pest\Laravel\actingAs;

/*
|--------------------------------------------------------------------------
| Le sélecteur visite/appel dépend du mode de travail (§3.4). Un sélecteur qui
| n'a qu'une réponse n'est pas affiché ; le type est alors forcé côté serveur.
|--------------------------------------------------------------------------
*/

function agentMode(ModeTravail $mode): array
{
    $agent = User::factory()->for(Entreprise::factory())->create(['mode_travail' => $mode]);

    return [$agent, Contact::factory()->for($agent, 'utilisateur')->create()];
}

it('masque le sélecteur en mode terrain', function () {
    [$agent, $contact] = agentMode(ModeTravail::Terrain);

    // Le titre « Ce que j'ai fait » n'apparaît qu'avec le sélecteur (mixte). On
    // cherche un fragment sans apostrophe pour éviter les aléas d'échappement HTML.
    actingAs($agent)->get(route('comptes-rendus.create', $contact))
        ->assertOk()
        ->assertDontSee('Ce que j', false);
});

it('masque le sélecteur en mode téléphone', function () {
    [$agent, $contact] = agentMode(ModeTravail::Telephone);

    actingAs($agent)->get(route('comptes-rendus.create', $contact))
        ->assertOk()
        ->assertDontSee('Ce que j', false);
});

it('affiche le sélecteur en mode mixte', function () {
    [$agent, $contact] = agentMode(ModeTravail::Mixte);

    actingAs($agent)->get(route('comptes-rendus.create', $contact))
        ->assertOk()
        ->assertSee('Ce que j', false);
});

it('force le type à visite en mode terrain, quel que soit ce qui est envoyé', function () {
    [$agent, $contact] = agentMode(ModeTravail::Terrain);

    actingAs($agent)->post(route('comptes-rendus.store', $contact), [
        'type' => 'appel', // tentative de contournement
        'note' => 'Visite terrain.',
        'statut' => StatutContact::Interesse->value,
        'date_evenement' => now()->toDateString(),
    ])->assertRedirect();

    expect(Interaction::where('contact_id', $contact->id)->first()->type)
        ->toBe(TypeInteraction::Visite);
});

it('force le type à appel en mode téléphone, quel que soit ce qui est envoyé', function () {
    [$agent, $contact] = agentMode(ModeTravail::Telephone);

    actingAs($agent)->post(route('comptes-rendus.store', $contact), [
        'type' => 'visite', // tentative de contournement
        'note' => 'Appel téléphonique.',
        'statut' => StatutContact::Interesse->value,
        'date_evenement' => now()->toDateString(),
    ])->assertRedirect();

    expect(Interaction::where('contact_id', $contact->id)->first()->type)
        ->toBe(TypeInteraction::Appel);
});

it('respecte le type choisi en mode mixte', function () {
    [$agent, $contact] = agentMode(ModeTravail::Mixte);

    actingAs($agent)->post(route('comptes-rendus.store', $contact), [
        'type' => 'appel',
        'note' => 'Appel choisi en mixte.',
        'statut' => StatutContact::Interesse->value,
        'date_evenement' => now()->toDateString(),
    ])->assertRedirect();

    expect(Interaction::where('contact_id', $contact->id)->first()->type)
        ->toBe(TypeInteraction::Appel);
});
