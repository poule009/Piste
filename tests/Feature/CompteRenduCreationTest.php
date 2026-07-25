<?php

use App\Enums\StatutContact;
use App\Enums\TypeInteraction;
use App\Models\Contact;
use App\Models\Entreprise;
use App\Models\Interaction;
use App\Models\Interlocuteur;
use App\Models\User;

use function Pest\Laravel\actingAs;

/*
|--------------------------------------------------------------------------
| Compte-rendu depuis une fiche existante (§3.1 second point d'entrée, §8, §9).
|--------------------------------------------------------------------------
*/

/**
 * @return array{0: User, 1: Contact}
 */
function agentEtSaFiche(): array
{
    $agent = User::factory()->for(Entreprise::factory())->create();

    return [$agent, Contact::factory()->for($agent, 'utilisateur')->create(['statut' => StatutContact::Nouveau])];
}

it('enregistre un compte-rendu et fait avancer le statut du contact', function () {
    [$agent, $contact] = agentEtSaFiche();

    actingAs($agent)->post(route('comptes-rendus.store', $contact), [
        'type' => 'visite',
        'note' => 'Présentation faite à la gérante.',
        'statut' => StatutContact::Interesse->value,
        'date_evenement' => now()->toDateString(),
    ])->assertRedirect(route('contacts.show', $contact));

    $interaction = Interaction::where('contact_id', $contact->id)->first();

    expect($interaction)->not->toBeNull()
        ->and($interaction->type)->toBe(TypeInteraction::Visite)
        ->and($interaction->utilisateur_id)->toBe($agent->id)
        // Le statut a bougé → la ligne le porte, et le contact est à jour (§3.8).
        ->and($interaction->statut_resultant)->toBe(StatutContact::Interesse)
        ->and($contact->refresh()->statut)->toBe(StatutContact::Interesse);
});

it('n\'enregistre pas de changement de statut quand le statut choisi est identique', function () {
    [$agent, $contact] = agentEtSaFiche();
    $contact->update(['statut' => StatutContact::Interesse]);

    actingAs($agent)->post(route('comptes-rendus.store', $contact), [
        'type' => 'appel',
        'note' => 'Simple point, rien de neuf.',
        'statut' => StatutContact::Interesse->value, // identique au courant
        'date_evenement' => now()->toDateString(),
    ])->assertRedirect();

    // Une visite = une ligne : la note existe, mais sans statut résultant (§3.8).
    $interaction = Interaction::where('contact_id', $contact->id)->first();
    expect($interaction->statut_resultant)->toBeNull()
        ->and($contact->refresh()->statut)->toBe(StatutContact::Interesse);
});

it('accepte un compte-rendu qui ne vise aucun interlocuteur', function () {
    [$agent, $contact] = agentEtSaFiche();

    actingAs($agent)->post(route('comptes-rendus.store', $contact), [
        'type' => 'appel',
        'note' => 'Titulaire absente, rappeler.',
        'statut' => StatutContact::EnReflexion->value,
        'date_evenement' => now()->toDateString(),
    ])->assertRedirect();

    expect(Interaction::where('contact_id', $contact->id)->first()->interlocuteur_id)->toBeNull();
});

it('crée un interlocuteur nouveau et le rattache à la ligne', function () {
    [$agent, $contact] = agentEtSaFiche();

    actingAs($agent)->post(route('comptes-rendus.store', $contact), [
        'type' => 'visite',
        'note' => 'Rencontre de la gérante.',
        'statut' => StatutContact::Interesse->value,
        'date_evenement' => now()->toDateString(),
        'nouvel_interlocuteur' => ['nom' => 'Fatou Ndiaye', 'poste' => 'Gérante'],
    ])->assertRedirect();

    $interlocuteur = Interlocuteur::where('nom', 'Fatou Ndiaye')->first();
    expect($interlocuteur)->not->toBeNull()
        ->and($interlocuteur->contact_id)->toBe($contact->id);

    // Réutilisable ensuite, comme s'il avait été ajouté depuis la fiche (§3.7).
    expect(Interaction::where('contact_id', $contact->id)->first()->interlocuteur_id)
        ->toBe($interlocuteur->id);
});

it('désigne un interlocuteur existant sans le recréer', function () {
    [$agent, $contact] = agentEtSaFiche();
    $existant = Interlocuteur::factory()->for($contact, 'contact')->create(['nom' => 'Moussa Bâ']);

    actingAs($agent)->post(route('comptes-rendus.store', $contact), [
        'type' => 'visite',
        'note' => 'Revu Moussa.',
        'statut' => StatutContact::Interesse->value,
        'date_evenement' => now()->toDateString(),
        'interlocuteur_id' => $existant->id,
    ])->assertRedirect();

    expect(Interlocuteur::where('contact_id', $contact->id)->count())->toBe(1)
        ->and(Interaction::where('contact_id', $contact->id)->first()->interlocuteur_id)->toBe($existant->id);
});

it('refuse un interlocuteur qui appartient à un autre contact', function () {
    [$agent, $contact] = agentEtSaFiche();
    $autre = Contact::factory()->for($agent, 'utilisateur')->create();
    $intrus = Interlocuteur::factory()->for($autre, 'contact')->create();

    actingAs($agent)->post(route('comptes-rendus.store', $contact), [
        'type' => 'visite',
        'note' => 'Tentative.',
        'statut' => StatutContact::Interesse->value,
        'date_evenement' => now()->toDateString(),
        'interlocuteur_id' => $intrus->id,
    ])->assertSessionHasErrors('interlocuteur_id');

    expect(Interaction::where('contact_id', $contact->id)->exists())->toBeFalse();
});

it('refuse une note vide', function () {
    [$agent, $contact] = agentEtSaFiche();

    actingAs($agent)->post(route('comptes-rendus.store', $contact), [
        'type' => 'visite',
        'note' => '',
        'statut' => StatutContact::Interesse->value,
        'date_evenement' => now()->toDateString(),
    ])->assertSessionHasErrors('note');

    expect(Interaction::where('contact_id', $contact->id)->exists())->toBeFalse();
});

it('refuse une date d\'événement dans le futur', function () {
    [$agent, $contact] = agentEtSaFiche();

    actingAs($agent)->post(route('comptes-rendus.store', $contact), [
        'type' => 'visite',
        'note' => 'Visite anticipée.',
        'statut' => StatutContact::Interesse->value,
        'date_evenement' => now()->addWeek()->toDateString(),
    ])->assertSessionHasErrors('date_evenement');
});

it('crée la relance « quand je repasse » quand une date est fournie', function () {
    [$agent, $contact] = agentEtSaFiche();

    actingAs($agent)->post(route('comptes-rendus.store', $contact), [
        'type' => 'visite',
        'note' => 'Repasser avec le devis.',
        'statut' => StatutContact::Interesse->value,
        'date_evenement' => now()->toDateString(),
        'relance_date' => now()->addDays(3)->toDateString(),
        'relance_motif' => 'Rappeler devis',
    ])->assertRedirect();

    $tache = $contact->taches()->first();
    expect($tache)->not->toBeNull()
        ->and($tache->libelle)->toBe('Rappeler devis')
        ->and($tache->echeance->toDateString())->toBe(now()->addDays(3)->toDateString());
});

it('empêche un agent de rendre compte sur la fiche d\'un collègue (404)', function () {
    $entreprise = Entreprise::factory()->create();
    $agentA = User::factory()->for($entreprise)->create();
    $agentB = User::factory()->for($entreprise)->create();
    $contactB = Contact::factory()->for($agentB, 'utilisateur')->create();

    actingAs($agentA)->post(route('comptes-rendus.store', $contactB), [
        'type' => 'visite',
        'note' => 'Intrusion.',
        'statut' => StatutContact::Interesse->value,
        'date_evenement' => now()->toDateString(),
    ])->assertNotFound();

    expect(Interaction::where('contact_id', $contactB->id)->exists())->toBeFalse();
});
