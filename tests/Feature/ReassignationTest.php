<?php

use App\Models\Contact;
use App\Models\Entreprise;
use App\Models\Interaction;
use App\Models\Tache;
use App\Models\User;

use function Pest\Laravel\actingAs;

/*
|--------------------------------------------------------------------------
| Réassignation — Phase 8 §2.4
|
| Trois affirmations à tenir, et la troisième est celle qu'on casse sans s'en
| apercevoir :
|   1. le propriétaire change ;
|   2. les relances OUVERTES suivent — sinon elles n'apparaissent nulle part ;
|   3. l'historique NE suit PAS : l'auteur de chaque ligne est figé.
|--------------------------------------------------------------------------
*/

function troisPersonnes(): array
{
    $entreprise = Entreprise::factory()->create();

    return [
        User::factory()->for($entreprise)->responsable()->create(['name' => 'Le Chef']),
        User::factory()->for($entreprise)->create(['name' => 'Awa Sarr']),
        User::factory()->for($entreprise)->create(['name' => 'Kóli Diagne']),
    ];
}

it('confie une fiche à un autre agent depuis sa fiche', function () {
    [$chef, $awa, $koli] = troisPersonnes();
    $contact = Contact::factory()->for($awa, 'utilisateur')->create();

    actingAs($chef)
        ->patch(route('contacts.reassigner', $contact), ['proprietaire_id' => $koli->id])
        ->assertRedirect(route('contacts.show', $contact));

    expect($contact->fresh()->utilisateur_id)->toBe($koli->id);
});

it('fait suivre les relances OUVERTES au nouveau propriétaire', function () {
    [$chef, $awa, $koli] = troisPersonnes();
    $contact = Contact::factory()->for($awa, 'utilisateur')->create();

    $ouverte = Tache::factory()->for($contact, 'contact')->aVenir()->create();
    $enRetard = Tache::factory()->for($contact, 'contact')->enRetard()->create();
    $faite = Tache::factory()->for($contact, 'contact')->faite()->create();

    expect($ouverte->utilisateur_id)->toBe($awa->id); // garde-fou de la factory

    actingAs($chef)->patch(route('contacts.reassigner', $contact), ['proprietaire_id' => $koli->id]);

    expect($ouverte->fresh()->utilisateur_id)->toBe($koli->id)
        ->and($enRetard->fresh()->utilisateur_id)->toBe($koli->id)
        // La relance FAITE reste à Awa : c'est du travail accompli, pas du
        // travail à faire. La déplacer ferait apparaître chez Kóli une relance
        // qu'il n'a jamais traitée.
        ->and($faite->fresh()->utilisateur_id)->toBe($awa->id);
});

it('laisse l’historique à son auteur d’origine, quel que soit le nombre de réassignations', function () {
    [$chef, $awa, $koli] = troisPersonnes();
    $contact = Contact::factory()->for($awa, 'utilisateur')->create();

    $ligne = Interaction::factory()->for($contact, 'contact')->create(['utilisateur_id' => $awa->id]);

    actingAs($chef)->patch(route('contacts.reassigner', $contact), ['proprietaire_id' => $koli->id]);
    actingAs($chef)->patch(route('contacts.reassigner', $contact), ['proprietaire_id' => $chef->id]);
    actingAs($chef)->patch(route('contacts.reassigner', $contact), ['proprietaire_id' => $koli->id]);

    expect($ligne->fresh()->utilisateur_id)->toBe($awa->id)
        ->and($contact->fresh()->utilisateur_id)->toBe($koli->id);
});

it('réassigne un lot depuis la vue d’équipe, et compte ce qui a bougé', function () {
    [$chef, $awa, $koli] = troisPersonnes();

    $aDeplacer = Contact::factory()->count(3)->for($awa, 'utilisateur')->create();
    $intouchee = Contact::factory()->for($awa, 'utilisateur')->create();
    // Déjà chez Kóli : elle ne « bouge » pas, elle ne doit pas être comptée.
    $dejaChezKoli = Contact::factory()->for($koli, 'utilisateur')->create();

    $reponse = actingAs($chef)->post(route('contacts.reassigner-lot'), [
        'proprietaire_id' => $koli->id,
        'contacts' => [...$aDeplacer->modelKeys(), $dejaChezKoli->id],
    ]);

    $reponse->assertRedirect(route('responsable.contacts'))
        ->assertSessionHas('lot_nombre', 3);

    expect($aDeplacer->fresh()->pluck('utilisateur_id')->unique()->all())->toBe([$koli->id])
        ->and($intouchee->fresh()->utilisateur_id)->toBe($awa->id);
});

it('réassigne aussi les relances ouvertes de tout un lot', function () {
    [$chef, $awa, $koli] = troisPersonnes();

    $contacts = Contact::factory()->count(2)->for($awa, 'utilisateur')->create();
    $contacts->each(fn (Contact $c) => Tache::factory()->for($c, 'contact')->aVenir()->create());

    actingAs($chef)->post(route('contacts.reassigner-lot'), [
        'proprietaire_id' => $koli->id,
        'contacts' => $contacts->modelKeys(),
    ]);

    expect(Tache::query()->ouvertes()->where('utilisateur_id', $awa->id)->count())->toBe(0)
        ->and(Tache::query()->ouvertes()->where('utilisateur_id', $koli->id)->count())->toBe(2);
});

/*
|--------------------------------------------------------------------------
| Ce que la réassignation refuse (§5, §6)
|--------------------------------------------------------------------------
*/

it('refuse un destinataire d’une autre entreprise — 422', function () {
    [$chef, $awa] = troisPersonnes();
    $contact = Contact::factory()->for($awa, 'utilisateur')->create();

    $etranger = User::factory()->for(Entreprise::factory())->create();

    actingAs($chef)
        ->patch(route('contacts.reassigner', $contact), ['proprietaire_id' => $etranger->id])
        ->assertSessionHasErrors('proprietaire_id');

    expect($contact->fresh()->utilisateur_id)->toBe($awa->id);
});

it('refuse un destinataire dont le compte est désactivé', function () {
    [$chef, $awa] = troisPersonnes();
    $contact = Contact::factory()->for($awa, 'utilisateur')->create();

    $ferme = User::factory()->for($chef->entreprise)->desactive()->create();

    actingAs($chef)
        ->patch(route('contacts.reassigner', $contact), ['proprietaire_id' => $ferme->id])
        ->assertSessionHasErrors('proprietaire_id');

    expect($contact->fresh()->utilisateur_id)->toBe($awa->id);
});

it('refuse la réassignation à un agent, même sur ses propres fiches — 403', function () {
    [, $awa, $koli] = troisPersonnes();
    $sienne = Contact::factory()->for($awa, 'utilisateur')->create();

    actingAs($awa)
        ->patch(route('contacts.reassigner', $sienne), ['proprietaire_id' => $koli->id])
        ->assertForbidden();

    actingAs($awa)
        ->post(route('contacts.reassigner-lot'), [
            'proprietaire_id' => $koli->id,
            'contacts' => [$sienne->id],
        ])
        ->assertForbidden();

    expect($sienne->fresh()->utilisateur_id)->toBe($awa->id);
});

it('n’offre le champ propriétaire qu’au responsable, sur la fiche', function () {
    [$chef, $awa, $koli] = troisPersonnes();
    $contact = Contact::factory()->for($awa, 'utilisateur')->create();

    actingAs($chef)->get(route('contacts.show', $contact))
        ->assertOk()
        ->assertSee('Propriétaire')
        ->assertSee($koli->name);

    // L'agent ne voit ni la section, ni le nom de son collègue.
    actingAs($awa)->get(route('contacts.show', $contact))
        ->assertOk()
        ->assertDontSee('Propriétaire')
        ->assertDontSee($koli->name);
});
