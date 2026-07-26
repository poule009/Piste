<?php

use App\Models\Contact;
use App\Models\Entreprise;
use App\Models\Interaction;
use App\Models\Tache;
use App\Models\User;

use function Pest\Laravel\actingAs;

/*
|--------------------------------------------------------------------------
| Relance directe depuis la fiche, sans compte-rendu (§3.6, §6).
|
| Sans heure → un rappel dans la journée. Avec heure → un rendez-vous, classé
| par heure. Aucune interaction déclencheuse : rien ne s'est dit.
|--------------------------------------------------------------------------
*/

/**
 * @return array{0: User, 1: Contact}
 */
function agentEtFichePourRelance(): array
{
    $agent = User::factory()->for(Entreprise::factory())->create();

    return [$agent, Contact::factory()->for($agent, 'utilisateur')->create(['nom' => 'Pharmacie Sahel'])];
}

it('ouvre l\'écran de relance directe depuis la fiche', function () {
    [$agent, $contact] = agentEtFichePourRelance();

    actingAs($agent)->get(route('contacts.show', $contact))
        ->assertOk()
        ->assertSee(route('relances.create', $contact), escape: false)
        ->assertSee('Programmer une relance');

    actingAs($agent)->get(route('relances.create', $contact))
        ->assertOk()
        ->assertViewIs('relances.create')
        ->assertSee('Programmer une relance')
        ->assertSee('Pharmacie Sahel')
        ->assertSee('Ajouter une heure');
});

it('crée une relance sans compte-rendu et sans interaction déclencheuse', function () {
    [$agent, $contact] = agentEtFichePourRelance();

    actingAs($agent)->post(route('relances.store', $contact), [
        'echeance' => today()->addWeek()->toDateString(),
        'motif' => 'Rappeler pour le devis',
    ])->assertRedirect(route('contacts.show', $contact));

    $relance = Tache::where('contact_id', $contact->id)->sole();

    expect($relance->libelle)->toBe('Rappeler pour le devis')
        ->and($relance->echeance->toDateString())->toBe(today()->addWeek()->toDateString())
        ->and($relance->heure)->toBeNull()
        ->and($relance->interaction_id)->toBeNull()
        ->and($relance->utilisateur_id)->toBe($agent->id)
        ->and($relance->reports)->toBe(0)
        ->and(Interaction::where('contact_id', $contact->id)->count())->toBe(0);
});

it('sans heure, la relance apparaît dans les rappels du jour', function () {
    [$agent, $contact] = agentEtFichePourRelance();

    actingAs($agent)->post(route('relances.store', $contact), [
        'echeance' => today()->toDateString(),
        'motif' => 'Déposer la documentation',
    ])->assertRedirect();

    $reponse = actingAs($agent)->get(route('ma-journee'))->assertOk();

    expect($reponse->viewData('rappels'))->toHaveCount(1)
        ->and($reponse->viewData('rendezVous'))->toHaveCount(0);

    $reponse->assertSee('À faire aujourd\'hui')->assertSee('Déposer la documentation');
});

it('avec heure, la relance apparaît dans les rendez-vous, classée par heure', function () {
    [$agent, $contact] = agentEtFichePourRelance();

    $autre = Contact::factory()->for($agent, 'utilisateur')->create(['nom' => 'Pharmacie du Point E']);
    Tache::factory()->for($autre)->aujourdhui()->rendezVous('09:00')->create(['libelle' => 'Démo sur place']);

    actingAs($agent)->post(route('relances.store', $contact), [
        'echeance' => today()->toDateString(),
        'heure' => '15:30',
        'motif' => 'Signature du contrat',
    ])->assertRedirect();

    $relance = Tache::where('contact_id', $contact->id)->sole();
    expect($relance->heureCourte())->toBe('15:30')
        ->and($relance->estRendezVous())->toBeTrue();

    actingAs($agent)->get(route('ma-journee'))
        ->assertOk()
        ->assertSeeInOrder(['09:00', 'Démo sur place', '15:30', 'Signature du contrat'], escape: false);
});

it('refuse une échéance dans le passé', function () {
    [$agent, $contact] = agentEtFichePourRelance();

    actingAs($agent)->post(route('relances.store', $contact), [
        'echeance' => today()->subDay()->toDateString(),
        'motif' => 'Trop tard',
    ])->assertSessionHasErrors('echeance');

    expect(Tache::where('contact_id', $contact->id)->count())->toBe(0);
});

it('refuse un motif vide, en ciblant le champ', function () {
    [$agent, $contact] = agentEtFichePourRelance();

    actingAs($agent)->post(route('relances.store', $contact), [
        'echeance' => today()->addDay()->toDateString(),
        'motif' => '',
    ])->assertSessionHasErrors('motif');

    expect(Tache::where('contact_id', $contact->id)->count())->toBe(0);
});

it('refuse un motif trop long', function () {
    [$agent, $contact] = agentEtFichePourRelance();

    actingAs($agent)->post(route('relances.store', $contact), [
        'echeance' => today()->addDay()->toDateString(),
        'motif' => str_repeat('a', 121),
    ])->assertSessionHasErrors('motif');
});

it('refuse une heure mal formée', function () {
    [$agent, $contact] = agentEtFichePourRelance();

    actingAs($agent)->post(route('relances.store', $contact), [
        'echeance' => today()->addDay()->toDateString(),
        'heure' => '25:99',
        'motif' => 'Rappeler',
    ])->assertSessionHasErrors('heure');

    expect(Tache::where('contact_id', $contact->id)->count())->toBe(0);
});

it('rattache toujours la relance au contact de l\'URL, jamais à celui du corps de requête', function () {
    [$agent, $contact] = agentEtFichePourRelance();

    $autre = Contact::factory()->for($agent, 'utilisateur')->create(['nom' => 'Pharmacie Ouakam']);

    actingAs($agent)->post(route('relances.store', $contact), [
        'contact_id' => $autre->id,   // ignoré
        'echeance' => today()->addDay()->toDateString(),
        'motif' => 'Rappeler',
    ])->assertRedirect();

    expect(Tache::where('contact_id', $contact->id)->count())->toBe(1)
        ->and(Tache::where('contact_id', $autre->id)->count())->toBe(0);
});
