<?php

use App\Models\Contact;
use App\Models\Entreprise;
use App\Models\Interaction;
use App\Models\Tache;
use App\Models\User;

use function Pest\Laravel\actingAs;

/*
|--------------------------------------------------------------------------
| Reporter une relance (§3.3, §3.5, §6, §7).
|
| L'échéance est déplacée, le compteur incrémenté, AUCUNE ligne d'historique
| écrite : reporter est un réglage de date, pas un évènement de la relation.
|--------------------------------------------------------------------------
*/

/**
 * @return array{0: User, 1: Contact, 2: Tache}
 */
function agentFicheEtRelanceAReporter(): array
{
    $agent = User::factory()->for(Entreprise::factory())->create();
    $contact = Contact::factory()->for($agent, 'utilisateur')->create(['nom' => 'Pharmacie Sahel']);
    $relance = Tache::factory()->for($contact)->enRetard()->create(['libelle' => 'Rappeler pour le devis']);

    return [$agent, $contact, $relance];
}

it('déplace l\'échéance et incrémente le compteur de reports', function () {
    [$agent, , $relance] = agentFicheEtRelanceAReporter();

    $nouvelle = today()->addDays(3);

    actingAs($agent)->post(route('taches.reporter', $relance), [
        'echeance' => $nouvelle->toDateString(),
    ])->assertRedirect(route('ma-journee'));

    expect($relance->refresh()->echeance->toDateString())->toBe($nouvelle->toDateString())
        ->and($relance->reports)->toBe(1);
});

it('cumule les reports successifs', function () {
    [$agent, , $relance] = agentFicheEtRelanceAReporter();

    foreach ([1, 2, 3] as $jours) {
        actingAs($agent)->post(route('taches.reporter', $relance), [
            'echeance' => today()->addDays($jours)->toDateString(),
        ])->assertRedirect();
    }

    expect($relance->refresh()->reports)->toBe(3);
});

it('n\'écrit aucune ligne d\'historique en reportant', function () {
    [$agent, $contact, $relance] = agentFicheEtRelanceAReporter();

    actingAs($agent)->post(route('taches.reporter', $relance), [
        'echeance' => today()->addDay()->toDateString(),
    ])->assertRedirect();

    expect(Interaction::where('contact_id', $contact->id)->count())->toBe(0);
});

it('conserve l\'heure existante quand aucune nouvelle heure n\'est fixée', function () {
    [$agent, $contact] = agentFicheEtRelanceAReporter();

    $rdv = Tache::factory()->for($contact)->aujourdhui()->rendezVous('11:00')->create();

    actingAs($agent)->post(route('taches.reporter', $rdv), [
        'echeance' => today()->addDay()->toDateString(),
    ])->assertRedirect();

    expect($rdv->refresh()->heureCourte())->toBe('11:00');
});

it('remplace l\'heure quand l\'utilisateur en fixe une nouvelle', function () {
    [$agent, $contact] = agentFicheEtRelanceAReporter();

    $rdv = Tache::factory()->for($contact)->aujourdhui()->rendezVous('11:00')->create();

    actingAs($agent)->post(route('taches.reporter', $rdv), [
        'echeance' => today()->addDay()->toDateString(),
        'heure' => '15:30',
    ])->assertRedirect();

    expect($rdv->refresh()->heureCourte())->toBe('15:30');
});

it('refuse un report dans le passé, sans rien changer', function () {
    [$agent, , $relance] = agentFicheEtRelanceAReporter();

    $avant = $relance->echeance->toDateString();

    actingAs($agent)->post(route('taches.reporter', $relance), [
        'echeance' => today()->subDay()->toDateString(),
    ])->assertSessionHasErrors('echeance');

    expect($relance->refresh()->echeance->toDateString())->toBe($avant)
        ->and($relance->reports)->toBe(0);
});

it('refuse un report sans date', function () {
    [$agent, , $relance] = agentFicheEtRelanceAReporter();

    actingAs($agent)->post(route('taches.reporter', $relance), [])
        ->assertSessionHasErrors('echeance');

    expect($relance->refresh()->reports)->toBe(0);
});

it('refuse une heure mal formée', function () {
    [$agent, , $relance] = agentFicheEtRelanceAReporter();

    actingAs($agent)->post(route('taches.reporter', $relance), [
        'echeance' => today()->addDay()->toDateString(),
        'heure' => 'midi',
    ])->assertSessionHasErrors('heure');

    expect($relance->refresh()->reports)->toBe(0);
});

it('sort la relance de Ma journée une fois reportée à demain', function () {
    [$agent, , $relance] = agentFicheEtRelanceAReporter();

    actingAs($agent)->post(route('taches.reporter', $relance), [
        'echeance' => today()->addDay()->toDateString(),
    ])->assertRedirect();

    actingAs($agent)->get(route('ma-journee'))
        ->assertDontSee('Rappeler pour le devis')
        ->assertSee('Rien à rattraper');
});
