<?php

use App\Models\Contact;
use App\Models\Entreprise;
use App\Models\Tache;
use App\Models\User;

use function Pest\Laravel\actingAs;

/*
|--------------------------------------------------------------------------
| Isolation des relances (§3.8, §10).
|
| Le filtre par utilisateur assigné N'EST PAS automatique : ces tests échouent si
| Tache::assigneesA / visiblePar sont retirés de Ma journée et des deux gestes —
| c'est précisément leur raison d'être.
|--------------------------------------------------------------------------
*/

/**
 * @return array{0: User, 1: User, 2: User} responsable, agent A, agent B (même entreprise)
 */
function troisRolesAvecRelances(): array
{
    $entreprise = Entreprise::factory()->create();

    return [
        User::factory()->for($entreprise)->responsable()->create(),
        User::factory()->for($entreprise)->create(),
        User::factory()->for($entreprise)->create(),
    ];
}

function relancePour(User $utilisateur, string $libelle): Tache
{
    return Tache::factory()
        ->for(Contact::factory()->for($utilisateur, 'utilisateur')->create())
        ->aujourdhui()
        ->create(['libelle' => $libelle]);
}

it('n\'affiche dans Ma journée que les relances de l\'utilisateur connecté', function () {
    [, $agentA, $agentB] = troisRolesAvecRelances();

    relancePour($agentA, 'Relance de A');
    relancePour($agentB, 'Relance de B');

    actingAs($agentA)->get(route('ma-journee'))
        ->assertOk()
        ->assertSee('Relance de A')
        ->assertDontSee('Relance de B');
});

it('ne montre au responsable que ses propres relances sur cet écran', function () {
    [$responsable, $agentA] = troisRolesAvecRelances();

    relancePour($responsable, 'Relance du responsable');
    relancePour($agentA, 'Relance de A');

    // Les relances de l'équipe relèveront de son tableau de bord (Phase 8),
    // pas de Ma journée.
    actingAs($responsable)->get(route('ma-journee'))
        ->assertOk()
        ->assertSee('Relance du responsable')
        ->assertDontSee('Relance de A');
});

it('renvoie 404 quand un agent clôt la relance d\'un collègue', function () {
    [, $agentA, $agentB] = troisRolesAvecRelances();

    $sienne = relancePour($agentB, 'Relance de B');

    actingAs($agentA)->post(route('taches.faite', $sienne))->assertNotFound();

    expect($sienne->refresh()->estOuverte())->toBeTrue();
});

it('renvoie 404 quand un agent reporte la relance d\'un collègue', function () {
    [, $agentA, $agentB] = troisRolesAvecRelances();

    $sienne = relancePour($agentB, 'Relance de B');

    actingAs($agentA)->post(route('taches.reporter', $sienne), [
        'echeance' => today()->addWeek()->toDateString(),
    ])->assertNotFound();

    expect($sienne->refresh()->reports)->toBe(0)
        ->and($sienne->echeance->toDateString())->toBe(today()->toDateString());
});

it('renvoie 404 sur la relance d\'une autre entreprise, même pour un responsable', function () {
    [$responsable] = troisRolesAvecRelances();

    $etranger = User::factory()->for(Entreprise::factory())->create();
    $ailleurs = relancePour($etranger, 'Relance d\'ailleurs');

    actingAs($responsable)->post(route('taches.faite', $ailleurs))->assertNotFound();

    expect($ailleurs->refresh()->estOuverte())->toBeTrue();
});

it('renvoie 404 quand un agent programme une relance sur la fiche d\'un collègue', function () {
    [, $agentA, $agentB] = troisRolesAvecRelances();

    $fiche = Contact::factory()->for($agentB, 'utilisateur')->create();

    actingAs($agentA)->get(route('relances.create', $fiche))->assertNotFound();

    actingAs($agentA)->post(route('relances.store', $fiche), [
        'echeance' => today()->addDay()->toDateString(),
        'motif' => 'Tentative',
    ])->assertNotFound();

    expect(Tache::where('contact_id', $fiche->id)->count())->toBe(0);
});

it('exige d\'être connecté pour tous les gestes de relance', function () {
    [, $agentA] = troisRolesAvecRelances();

    $relance = relancePour($agentA, 'Relance de A');
    $contact = $relance->contact;

    $this->post(route('taches.faite', $relance))->assertRedirect(route('connexion'));
    $this->post(route('taches.reporter', $relance))->assertRedirect(route('connexion'));
    $this->get(route('relances.create', $contact))->assertRedirect(route('connexion'));
    $this->get(route('ma-journee'))->assertRedirect(route('connexion'));
});
