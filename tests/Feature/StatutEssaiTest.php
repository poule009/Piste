<?php

use App\Enums\StatutContact;
use App\Models\Contact;
use App\Models\Entreprise;
use App\Models\Tache;
use App\Models\User;

use function Pest\Laravel\actingAs;

/*
|--------------------------------------------------------------------------
| Passage en essai (§3.2, §3.3) : la durée génère une relance « Fin d'essai »,
| aucun compteur de jours n'est stocké.
|--------------------------------------------------------------------------
*/

/**
 * @return array{0: User, 1: Contact}
 */
function agentEtFichePourEssai(): array
{
    $agent = User::factory()->for(Entreprise::factory())->create();

    return [$agent, Contact::factory()->for($agent, 'utilisateur')->create(['statut' => StatutContact::Interesse])];
}

it('propose les six statuts, dont « en essai »', function () {
    expect(StatutContact::cases())->toHaveCount(6)
        ->and(collect(StatutContact::cases())->pluck('value'))->toContain('en_essai')
        ->and(StatutContact::EnEssai->libelle())->toBe('En essai');
});

it('crée une relance « Fin d\'essai » à la bonne échéance quand on passe en essai', function () {
    [$agent, $contact] = agentEtFichePourEssai();

    actingAs($agent)->post(route('comptes-rendus.store', $contact), [
        'type' => 'visite',
        'note' => 'Plateforme installée, essai lancé.',
        'statut' => StatutContact::EnEssai->value,
        'duree_essai' => '1_mois',
        'date_evenement' => now()->toDateString(),
    ])->assertRedirect();

    expect($contact->refresh()->statut)->toBe(StatutContact::EnEssai);

    $tache = Tache::where('contact_id', $contact->id)->first();
    expect($tache)->not->toBeNull()
        ->and($tache->libelle)->toBe('Fin d\'essai — faire le point')
        ->and($tache->echeance->toDateString())->toBe(today()->addMonth()->toDateString())
        // Elle est rattachée à l'interaction qui l'a déclenchée.
        ->and($tache->interaction_id)->toBe($contact->interactions()->first()->id);
});

it('exige la durée quand le statut est « en essai »', function () {
    [$agent, $contact] = agentEtFichePourEssai();

    actingAs($agent)->post(route('comptes-rendus.store', $contact), [
        'type' => 'visite',
        'note' => 'Essai sans durée.',
        'statut' => StatutContact::EnEssai->value,
        'date_evenement' => now()->toDateString(),
    ])->assertSessionHasErrors('duree_essai');

    expect(Tache::where('contact_id', $contact->id)->exists())->toBeFalse();
});

it('ignore la durée quand le statut n\'est pas « en essai »', function () {
    [$agent, $contact] = agentEtFichePourEssai();

    actingAs($agent)->post(route('comptes-rendus.store', $contact), [
        'type' => 'visite',
        'note' => 'Pas un essai.',
        'statut' => StatutContact::Interesse->value,
        'duree_essai' => '2_mois', // fournie mais sans objet
        'date_evenement' => now()->toDateString(),
    ])->assertRedirect()->assertSessionHasNoErrors();

    // Aucune tâche de fin d'essai n'est créée hors du statut « en essai ».
    expect(Tache::where('contact_id', $contact->id)->exists())->toBeFalse();
});

it('ne stocke aucune date de fin d\'essai ni compteur sur le contact', function () {
    [$agent, $contact] = agentEtFichePourEssai();

    actingAs($agent)->post(route('comptes-rendus.store', $contact), [
        'type' => 'visite',
        'note' => 'Essai lancé.',
        'statut' => StatutContact::EnEssai->value,
        'duree_essai' => '2_semaines',
        'date_evenement' => now()->toDateString(),
    ])->assertRedirect();

    // La fin d'essai n'existe QUE sous forme de tâche : aucune colonne dédiée sur
    // le contact (§3.3).
    $colonnes = array_keys($contact->refresh()->getAttributes());
    expect($colonnes)->not->toContain('duree_essai')
        ->and($colonnes)->not->toContain('fin_essai')
        ->and($colonnes)->not->toContain('essai_expire_le');
});
