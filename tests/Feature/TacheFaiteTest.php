<?php

use App\Enums\StatutContact;
use App\Models\Contact;
use App\Models\Entreprise;
use App\Models\Interaction;
use App\Models\Tache;
use App\Models\User;

use function Pest\Laravel\actingAs;

/*
|--------------------------------------------------------------------------
| Le geste « Fait » et ses deux issues (§3.4, §7).
|
| « Rien à noter » clôt tout de suite. « Avec un mot » passe par le compte-rendu
| de la Phase 4 et ne clôt qu'à son enregistrement — un compte-rendu abandonné
| laisse la relance ouverte.
|--------------------------------------------------------------------------
*/

/**
 * @return array{0: User, 1: Contact, 2: Tache}
 */
function agentFicheEtRelance(): array
{
    $agent = User::factory()->for(Entreprise::factory())->create();
    $contact = Contact::factory()->for($agent, 'utilisateur')->create(['nom' => 'Pharmacie Sahel']);
    $relance = Tache::factory()->for($contact)->aujourdhui()->create(['libelle' => 'Rappeler pour le devis']);

    return [$agent, $contact, $relance];
}

it('clôt la relance sans compte-rendu avec « rien à noter »', function () {
    [$agent, $contact, $relance] = agentFicheEtRelance();

    actingAs($agent)->post(route('taches.faite', $relance))
        ->assertRedirect(route('ma-journee'));

    expect($relance->refresh()->fait_le)->not->toBeNull()
        ->and($relance->estOuverte())->toBeFalse()
        // Aucune ligne d'historique : « rien à noter » ne raconte rien.
        ->and(Interaction::where('contact_id', $contact->id)->count())->toBe(0);
});

it('fait disparaître de Ma journée une relance close', function () {
    [$agent, , $relance] = agentFicheEtRelance();

    actingAs($agent)->get(route('ma-journee'))->assertSee('Rappeler pour le devis');

    actingAs($agent)->post(route('taches.faite', $relance));

    actingAs($agent)->get(route('ma-journee'))
        ->assertDontSee('Rappeler pour le devis')
        ->assertSee('Rien à rattraper');
});

it('reste idempotent : marquer faite deux fois ne provoque ni erreur ni double clôture', function () {
    [$agent, , $relance] = agentFicheEtRelance();

    actingAs($agent)->post(route('taches.faite', $relance))->assertRedirect(route('ma-journee'));
    $premiere = $relance->refresh()->fait_le;

    // Deuxième tap / retour arrière : accepté, sans rien réécrire.
    $this->travel(1)->minutes();
    actingAs($agent)->post(route('taches.faite', $relance))->assertRedirect(route('ma-journee'));

    expect($relance->refresh()->fait_le->equalTo($premiere))->toBeTrue();
});

it('propose « avec un mot » vers le compte-rendu pré-rempli, avec la relance en paramètre', function () {
    [$agent, $contact, $relance] = agentFicheEtRelance();

    // La carte porte l'URL du compte-rendu dans la charge du panneau, encodée en
    // JSON — d'où l'assertion sur un fragment sans barre oblique.
    actingAs($agent)->get(route('ma-journee'))
        ->assertOk()
        ->assertSee('compte-rendu?relance='.$relance->id, escape: false);

    // L'écran s'ouvre bien, et reconduit la relance en champ caché.
    actingAs($agent)->get(route('comptes-rendus.create', ['contact' => $contact, 'relance' => $relance]))
        ->assertOk()
        ->assertSee('name="relance" value="'.$relance->id.'"', escape: false);
});

it('clôt la relance à l\'enregistrement du compte-rendu, pas avant', function () {
    [$agent, $contact, $relance] = agentFicheEtRelance();

    // Ouvrir l'écran ne clôt rien.
    actingAs($agent)->get(route('comptes-rendus.create', ['contact' => $contact, 'relance' => $relance]))->assertOk();
    expect($relance->refresh()->estOuverte())->toBeTrue();

    actingAs($agent)->post(route('comptes-rendus.store', $contact), [
        'relance' => $relance->id,
        'type' => 'visite',
        'note' => 'Devis remis en main propre.',
        'statut' => StatutContact::Interesse->value,
        'date_evenement' => now()->toDateString(),
    ])->assertRedirect(route('contacts.show', $contact));

    expect($relance->refresh()->estOuverte())->toBeFalse()
        ->and(Interaction::where('contact_id', $contact->id)->count())->toBe(1);
});

it('laisse la relance ouverte quand le compte-rendu est abandonné', function () {
    [$agent, $contact, $relance] = agentFicheEtRelance();

    // L'écran est ouvert puis quitté sans enregistrer.
    actingAs($agent)->get(route('comptes-rendus.create', ['contact' => $contact, 'relance' => $relance]))->assertOk();

    expect($relance->refresh()->estOuverte())->toBeTrue();

    actingAs($agent)->get(route('ma-journee'))->assertSee('Rappeler pour le devis');
});

it('laisse la relance ouverte quand le compte-rendu est refusé par la validation', function () {
    [$agent, $contact, $relance] = agentFicheEtRelance();

    // Note vide : le compte-rendu est refusé, donc rien n'est écrit — ni la
    // ligne d'historique, ni la clôture (même transaction).
    actingAs($agent)->post(route('comptes-rendus.store', $contact), [
        'relance' => $relance->id,
        'type' => 'visite',
        'note' => '',
        'statut' => StatutContact::Interesse->value,
        'date_evenement' => now()->toDateString(),
    ])->assertSessionHasErrors('note');

    expect($relance->refresh()->estOuverte())->toBeTrue()
        ->and(Interaction::where('contact_id', $contact->id)->count())->toBe(0);
});

it('ignore une relance non numérique glissée dans le formulaire de compte-rendu', function () {
    [$agent, $contact, $relance] = agentFicheEtRelance();

    // Un champ caché est trivial à trafiquer. `relance[]=1` ferait renvoyer une
    // collection par find() : le compte-rendu, lui parfaitement valide, partait
    // alors en erreur 500 et la note saisie sur le terrain était perdue.
    foreach ([[$relance->id], 'abc', '', '0'] as $valeur) {
        actingAs($agent)->post(route('comptes-rendus.store', $contact), [
            'relance' => $valeur,
            'type' => 'visite',
            'note' => 'Note parfaitement valide.',
            'statut' => StatutContact::Interesse->value,
            'date_evenement' => now()->toDateString(),
        ])->assertRedirect(route('contacts.show', $contact));
    }

    // Les quatre comptes-rendus sont enregistrés ; aucune relance n'est close.
    expect(Interaction::where('contact_id', $contact->id)->count())->toBe(4)
        ->and($relance->refresh()->estOuverte())->toBeTrue();
});

it('ignore une relance étrangère glissée dans le formulaire de compte-rendu', function () {
    [$agent, $contact] = agentFicheEtRelance();

    // Relance d'un collègue, dans la même entreprise.
    $collegue = User::factory()->for($agent->entreprise)->create();
    $sienne = Tache::factory()
        ->for(Contact::factory()->for($collegue, 'utilisateur')->create())
        ->aujourdhui()
        ->create();

    actingAs($agent)->post(route('comptes-rendus.store', $contact), [
        'relance' => $sienne->id,
        'type' => 'visite',
        'note' => 'Visite ordinaire.',
        'statut' => StatutContact::Interesse->value,
        'date_evenement' => now()->toDateString(),
    ])->assertRedirect();

    // Le compte-rendu est bien enregistré, mais la relance du collègue est intacte.
    expect($sienne->refresh()->estOuverte())->toBeTrue()
        ->and(Interaction::where('contact_id', $contact->id)->count())->toBe(1);
});
