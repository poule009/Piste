<?php

use App\Models\Contact;
use App\Models\Entreprise;
use App\Models\Interaction;
use App\Models\Interlocuteur;
use App\Models\Tache;
use App\Models\User;

use function Pest\Laravel\actingAs;

/*
|--------------------------------------------------------------------------
| Restauration d'une fiche supprimée — Phase 8 §2.5
|
| Deux promesses : aucune limite de temps, et un historique intact au retour.
| Une troisième, moins visible : la fiche ne revient jamais chez un compte
| fermé, sans quoi elle serait invisible pour tout le monde.
|--------------------------------------------------------------------------
*/

function equipeAvecCorbeille(): array
{
    $entreprise = Entreprise::factory()->create();

    return [
        User::factory()->for($entreprise)->responsable()->create(['name' => 'Le Chef']),
        User::factory()->for($entreprise)->create(['name' => 'Awa Sarr']),
        User::factory()->for($entreprise)->create(['name' => 'Kóli Diagne']),
    ];
}

it('liste les fiches supprimées de l’entreprise, avec leur ancien propriétaire', function () {
    [$chef, $awa] = equipeAvecCorbeille();

    $supprimee = Contact::factory()->for($awa, 'utilisateur')->create(['nom' => 'Pharmacie Yoff']);
    $supprimee->delete();
    Contact::factory()->for($awa, 'utilisateur')->create(['nom' => 'Pharmacie Vivante']);

    actingAs($chef)->get(route('responsable.contacts-supprimes'))
        ->assertOk()
        ->assertSee('Pharmacie Yoff')
        ->assertSee('Awa Sarr')
        ->assertDontSee('Pharmacie Vivante');
});

it('n’applique AUCUNE limite de temps', function () {
    [$chef, $awa] = equipeAvecCorbeille();

    $ancienne = Contact::factory()->for($awa, 'utilisateur')->create(['nom' => 'Pharmacie Oubliée']);
    $ancienne->delete();
    // Supprimée il y a trois ans : toujours récupérable (§2.5, §8).
    $ancienne->forceFill(['deleted_at' => now()->subYears(3)])->saveQuietly();

    actingAs($chef)->get(route('responsable.contacts-supprimes'))
        ->assertOk()
        ->assertSee('Pharmacie Oubliée');

    actingAs($chef)->post(route('responsable.contacts-supprimes.restaurer', $ancienne->id), [
        'proprietaire_id' => $awa->id,
    ])->assertRedirect(route('responsable.contacts-supprimes'));

    expect($ancienne->fresh()->trashed())->toBeFalse();
});

it('pré-remplit l’ancien propriétaire quand son compte est encore actif', function () {
    [$chef, $awa] = equipeAvecCorbeille();

    $supprimee = Contact::factory()->for($awa, 'utilisateur')->create();
    $supprimee->delete();

    actingAs($chef)->get(route('responsable.contacts-supprimes'))
        ->assertOk()
        ->assertSee('value="'.$awa->id.'" selected', escape: false);
});

it('ne pré-remplit rien quand l’ancien propriétaire a quitté l’entreprise', function () {
    [$chef] = equipeAvecCorbeille();
    $parti = User::factory()->for($chef->entreprise)->create(['name' => 'Parti Ailleurs']);

    $supprimee = Contact::factory()->for($parti, 'utilisateur')->create();
    $supprimee->delete();

    // Affectation directe : `desactive_le` est hors assignation de masse, comme
    // `role` et `entreprise_id` (voir le $fillable de User).
    $parti->desactive_le = now();
    $parti->save();

    $reponse = actingAs($chef)->get(route('responsable.contacts-supprimes'));

    $reponse->assertOk()
        // Son nom est DIT — c'est bien lui qui l'avait — mais il n'est pas
        // proposé comme destinataire, ni sélectionné.
        ->assertSee('Parti Ailleurs')
        ->assertSee('compte désactivé')
        ->assertDontSee('value="'.$parti->id.'" selected', escape: false);
});

it('refuse la restauration chez un compte désactivé ou d’une autre entreprise', function () {
    [$chef, $awa] = equipeAvecCorbeille();

    $supprimee = Contact::factory()->for($awa, 'utilisateur')->create();
    $supprimee->delete();

    $ferme = User::factory()->for($chef->entreprise)->desactive()->create();
    $etranger = User::factory()->for(Entreprise::factory())->create();

    foreach ([$ferme->id, $etranger->id] as $mauvaisDestinataire) {
        actingAs($chef)->post(route('responsable.contacts-supprimes.restaurer', $supprimee->id), [
            'proprietaire_id' => $mauvaisDestinataire,
        ])->assertSessionHasErrors('proprietaire_id');
    }

    expect($supprimee->fresh()->trashed())->toBeTrue();
});

it('rend la fiche avec son historique complet, intact', function () {
    [$chef, $awa, $koli] = equipeAvecCorbeille();

    $contact = Contact::factory()->for($awa, 'utilisateur')->create();
    $lignes = Interaction::factory()->count(3)->for($contact, 'contact')->create(['utilisateur_id' => $awa->id]);
    $interlocuteur = Interlocuteur::factory()->for($contact, 'contact')->create();
    $relance = Tache::factory()->for($contact, 'contact')->aVenir()->create();

    $contact->delete();
    expect($lignes->first()->fresh()?->trashed() ?? true)->toBeTrue(); // masqué par la cascade

    actingAs($chef)->post(route('responsable.contacts-supprimes.restaurer', $contact->id), [
        'proprietaire_id' => $koli->id,
    ]);

    $revenu = $contact->fresh();

    expect($revenu->trashed())->toBeFalse()
        ->and($revenu->interactions()->count())->toBe(3)
        ->and($revenu->interlocuteurs()->count())->toBe(1)
        ->and($interlocuteur->fresh()->trashed())->toBeFalse()
        // L'auteur de l'historique ne change pas, même en changeant de main.
        ->and($revenu->interactions()->pluck('utilisateur_id')->unique()->all())->toBe([$awa->id])
        // La fiche revient chez le destinataire choisi, pas chez l'ancien.
        ->and($revenu->utilisateur_id)->toBe($koli->id)
        // …et la relance ouverte le suit, sans quoi elle serait invisible.
        ->and($relance->fresh()->utilisateur_id)->toBe($koli->id);
});

it('réserve l’écran au responsable — 403 pour un agent', function () {
    [, $awa] = equipeAvecCorbeille();

    $supprimee = Contact::factory()->for($awa, 'utilisateur')->create();
    $supprimee->delete();

    actingAs($awa)->get(route('responsable.contacts-supprimes'))->assertForbidden();
    actingAs($awa)->post(route('responsable.contacts-supprimes.restaurer', $supprimee->id), [
        'proprietaire_id' => $awa->id,
    ])->assertForbidden();
});
