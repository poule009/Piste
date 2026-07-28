<?php

use App\Enums\TypeInteraction;
use App\Models\Contact;
use App\Models\EmailEnvoye;
use App\Models\Entreprise;
use App\Models\Interaction;
use App\Models\Interlocuteur;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

use function Pest\Laravel\actingAs;

/*
|--------------------------------------------------------------------------
| Consigner l'envoi — le geste de l'UTILISATEUR, jamais du système (§2, §3.2).
|
| Piste ne sait pas si le mail est parti : il a seulement ouvert un lien. La
| trace est donc produite volontairement, et ne pas la produire ne laisse aucun
| état incohérent.
|--------------------------------------------------------------------------
*/

/**
 * @return array{0: User, 1: Contact, 2: Interlocuteur}
 */
function agentFicheEtDestinataire(): array
{
    $agent = User::factory()->for(Entreprise::factory())->create();
    $contact = Contact::factory()->for($agent, 'utilisateur')->create(['nom' => 'Pharmacie Sahel']);
    $fatou = Interlocuteur::factory()->for($contact)->create(['nom' => 'Fatou Ndiaye', 'email' => 'fatou@sahel.sn']);

    return [$agent, $contact, $fatou];
}

it('n\'écrit rien à la préparation du mail', function () {
    [$agent, $contact] = agentFicheEtDestinataire();

    actingAs($agent)->get(route('emails.choix', $contact))->assertOk();
    actingAs($agent)->get(route('emails.ecrire', $contact))->assertOk();

    // Ouvrir le `mailto:` est l'affaire du navigateur : rien ne remonte au
    // serveur, donc rien n'est écrit tant que l'utilisateur ne le demande pas.
    expect(Interaction::query()->count())->toBe(0);
});

it('consigne l\'envoi en une ligne d\'historique de type email', function () {
    [$agent, $contact, $fatou] = agentFicheEtDestinataire();

    actingAs($agent)->post(route('emails.consigner', $contact), ['interlocuteur' => $fatou->id])
        // On enchaîne sur la relance de suivi (§3.2), écran de la Phase 5.
        ->assertRedirect(route('relances.create', $contact));

    $ligne = Interaction::query()->firstOrFail();

    expect($ligne->type)->toBe(TypeInteraction::Email)
        // La note est GÉNÉRÉE : aucune saisie libre n'est demandée (§6).
        ->and($ligne->note)->toBe('Email envoyé à Fatou Ndiaye')
        ->and($ligne->interlocuteur_id)->toBe($fatou->id)
        ->and($ligne->utilisateur_id)->toBe($agent->id)
        ->and($ligne->date_evenement->isToday())->toBeTrue()
        // L'envoi ne change pas le statut du contact : il ne dit rien de l'état
        // de la relation, seulement qu'on a écrit.
        ->and($ligne->statut_resultant)->toBeNull();
});

it('la ligne consignée ne porte aucune coordonnée', function () {
    [$agent, $contact, $fatou] = agentFicheEtDestinataire();

    actingAs($agent)->post(route('emails.consigner', $contact), ['interlocuteur' => $fatou->id]);

    // Structurel depuis la Phase 2 : la table n'a pas de colonnes de position.
    $colonnes = array_keys(Interaction::query()->firstOrFail()->getAttributes());

    expect($colonnes)->not->toContain('latitude')
        ->and($colonnes)->not->toContain('longitude');
});

it('propose une relance de suivi après la consignation', function () {
    [$agent, $contact, $fatou] = agentFicheEtDestinataire();

    actingAs($agent)->post(route('emails.consigner', $contact), ['interlocuteur' => $fatou->id]);

    actingAs($agent)->get(route('relances.create', $contact))->assertOk();

    // Le message de suite est bien porté par la redirection.
    actingAs($agent)->post(route('emails.consigner', $contact), ['interlocuteur' => $fatou->id])
        ->assertSessionHas('status', 'email-consigne');
});

it('ne laisse aucune trace quand l\'utilisateur ne consigne pas', function () {
    [$agent, $contact] = agentFicheEtDestinataire();

    // Parcours complet jusqu'au bouton, puis « Pas maintenant » : retour à la
    // fiche, sans rien poster.
    actingAs($agent)->get(route('emails.ecrire', $contact))->assertOk();
    actingAs($agent)->get(route('contacts.show', $contact))->assertOk();

    expect(Interaction::query()->count())->toBe(0)
        ->and(EmailEnvoye::query()->count())->toBe(0);

    // Aucun état à réconcilier : la fiche est exactement dans l'état d'avant.
    actingAs($agent)->get(route('contacts.show', $contact))
        ->assertOk()
        ->assertSee('Aucune interaction pour l\'instant.', escape: false);
});

it('n\'écrit JAMAIS dans emails_envoyes', function () {
    [$agent, $contact, $fatou] = agentFicheEtDestinataire();

    actingAs($agent)->get(route('emails.choix', $contact))->assertOk();
    actingAs($agent)->get(route('emails.ecrire', $contact))->assertOk();

    // La redirection est assertée : sans elle, une erreur 500 en cours de route
    // laisserait la table vide et ce test passerait pour de mauvaises raisons.
    actingAs($agent)->post(route('emails.consigner', $contact), ['interlocuteur' => $fatou->id])
        ->assertRedirect(route('relances.create', $contact));

    // Table réservée à l'envoi maison d'une évolution future : en sommeil, mais
    // pas supprimée (§2). Elle existe toujours, elle est seulement vide.
    expect(Schema::hasTable('emails_envoyes'))->toBeTrue()
        ->and(EmailEnvoye::query()->count())->toBe(0);
});

it('n\'ajoute pas « email » au sélecteur visite/appel du compte-rendu', function () {
    [$agent, $contact] = agentFicheEtDestinataire();

    // La valeur existe dans l'énumération du JOURNAL depuis la Phase 2…
    expect(TypeInteraction::tryFrom('email'))->toBe(TypeInteraction::Email);

    // … mais le sélecteur du compte-rendu ne la propose pas (§3.1), et le
    // formulaire la refuse.
    actingAs($agent)->get(route('comptes-rendus.create', $contact))
        ->assertOk()
        ->assertDontSee('value="email"', escape: false);

    actingAs($agent)->post(route('comptes-rendus.store', $contact), [
        'type' => 'email',
        'note' => 'Tentative de passer par le compte-rendu.',
        'statut' => $contact->statut->value,
        'date_evenement' => now()->toDateString(),
    ])->assertSessionHasErrors('type');
});

it('ignore un interlocuteur étranger glissé dans la consignation', function () {
    [$agent, $contact] = agentFicheEtDestinataire();

    // Personne d'une autre pharmacie : la ligne ne doit pas lui être rattachée.
    $ailleurs = Interlocuteur::factory()
        ->for(Contact::factory()->for($agent, 'utilisateur')->create())
        ->create(['nom' => 'Awa Sow', 'email' => 'awa@ailleurs.sn']);

    actingAs($agent)->post(route('emails.consigner', $contact), ['interlocuteur' => $ailleurs->id])
        ->assertRedirect();

    $ligne = Interaction::query()->firstOrFail();

    expect($ligne->contact_id)->toBe($contact->id)
        ->and($ligne->interlocuteur_id)->not->toBe($ailleurs->id)
        ->and($ligne->note)->toBe('Email envoyé à Fatou Ndiaye');
});

it('consigne sans interlocuteur quand la pharmacie n\'en a aucun', function () {
    $agent = User::factory()->for(Entreprise::factory())->create();
    $contact = Contact::factory()->for($agent, 'utilisateur')->create();

    actingAs($agent)->post(route('emails.consigner', $contact))->assertRedirect();

    $ligne = Interaction::query()->firstOrFail();

    expect($ligne->interlocuteur_id)->toBeNull()
        ->and($ligne->note)->toBe('Email envoyé');
});
