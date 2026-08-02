<?php

use App\Models\Contact;
use App\Models\Entreprise;
use App\Models\Interaction;
use App\Models\Interlocuteur;
use App\Models\Tache;
use App\Models\User;
use App\Services\DetectionDoublons;

use function Pest\Laravel\actingAs;

/*
|--------------------------------------------------------------------------
| Doublons possibles et fusion — Phase 8 §2.6
|
| Deux sujets distincts, et la frontière entre les deux est le sujet :
|   - la DÉTECTION suggère, sur nom proche ET zone proche. Elle n'écrit rien.
|   - la FUSION conserve tout — historique marqué de son origine, interlocuteurs
|     réunis, tâches rattachées — et n'a lieu que sur confirmation humaine.
|--------------------------------------------------------------------------
*/

function equipeAvecDoublons(): array
{
    $entreprise = Entreprise::factory()->create([
        'nom_cible_singulier' => 'pharmacie',
        'nom_cible_pluriel' => 'pharmacies',
    ]);

    return [
        $entreprise,
        User::factory()->for($entreprise)->responsable()->create(['name' => 'Le Chef']),
        User::factory()->for($entreprise)->create(['name' => 'Awa Sarr']),
        User::factory()->for($entreprise)->create(['name' => 'Kóli Diagne']),
    ];
}

/*
|--------------------------------------------------------------------------
| Détection : nom proche COMBINÉ à la zone
|--------------------------------------------------------------------------
*/

it('signale une paire dont le nom est proche dans la même zone', function () {
    [$entreprise, $chef, $awa, $koli] = equipeAvecDoublons();

    Contact::factory()->for($koli, 'utilisateur')->create(['nom' => 'Pharmacie Sahel', 'zone' => 'Mermoz']);
    Contact::factory()->for($awa, 'utilisateur')->create(['nom' => 'Pharmacie Sahel Mermoz', 'zone' => 'Mermoz']);

    actingAs($chef);
    $paires = app(DetectionDoublons::class)->paires($entreprise);

    expect($paires)->toHaveCount(1)
        ->and($paires->first()->premier->nom)->toBe('Pharmacie Sahel');
});

it('ne signale PAS deux noms proches situés dans des zones différentes', function () {
    [$entreprise, $chef, $awa, $koli] = equipeAvecDoublons();

    Contact::factory()->for($koli, 'utilisateur')->create(['nom' => 'Pharmacie du Marché', 'zone' => 'Mermoz']);
    Contact::factory()->for($awa, 'utilisateur')->create(['nom' => 'Pharmacie du Marché', 'zone' => 'Ouakam']);

    actingAs($chef);

    // Deux officines homonymes dans deux quartiers : un cas parfaitement normal.
    // Le nom seul ne suffit pas (§2.6), c'est tout l'intérêt de la combinaison.
    expect(app(DetectionDoublons::class)->paires($entreprise))->toHaveCount(0);
});

it('ne confond pas deux fiches que seul le mot de la cible rapproche', function () {
    [$entreprise, $chef, $koli] = equipeAvecDoublons();

    // « Pharmacie Fann » et « Pharmacie Yoff » se ressemblent à 77 % en
    // caractères — dix des treize sont le mot « pharmacie », qui ne distingue
    // rien puisque toutes les fiches le portent.
    Contact::factory()->for($koli, 'utilisateur')->create(['nom' => 'Pharmacie Fann', 'zone' => 'Fann']);
    Contact::factory()->for($koli, 'utilisateur')->create(['nom' => 'Pharmacie Yoff', 'zone' => 'Fann']);

    actingAs($chef);
    expect(app(DetectionDoublons::class)->paires($entreprise))->toHaveCount(0);
});

it('rapproche des zones voisines et tolère accents et ponctuation', function () {
    [$entreprise, $chef, $koli] = equipeAvecDoublons();

    Contact::factory()->for($koli, 'utilisateur')->create(['nom' => 'Pharmacie Sacré-Cœur', 'zone' => 'Sacré-Cœur']);
    Contact::factory()->for($koli, 'utilisateur')->create(['nom' => 'pharmacie sacre coeur', 'zone' => 'Sacre Coeur']);

    actingAs($chef);
    expect(app(DetectionDoublons::class)->paires($entreprise))->toHaveCount(1);
});

it('écarte les fiches sans zone : l’absence de zone n’est pas une zone commune', function () {
    [$entreprise, $chef, $koli] = equipeAvecDoublons();

    Contact::factory()->for($koli, 'utilisateur')->create(['nom' => 'Pharmacie Sahel', 'zone' => null]);
    Contact::factory()->for($koli, 'utilisateur')->create(['nom' => 'Pharmacie Sahel', 'zone' => null]);

    actingAs($chef);
    expect(app(DetectionDoublons::class)->paires($entreprise))->toHaveCount(0);
});

it('ne fusionne RIEN à l’affichage de la liste', function () {
    [, $chef, $koli] = equipeAvecDoublons();

    $a = Contact::factory()->for($koli, 'utilisateur')->create(['nom' => 'Pharmacie Sahel', 'zone' => 'Mermoz']);
    $b = Contact::factory()->for($koli, 'utilisateur')->create(['nom' => 'Pharmacie Sahel Mermoz', 'zone' => 'Mermoz']);

    actingAs($chef)->get(route('responsable.doublons'))->assertOk()->assertSee('Pharmacie Sahel');

    // Les deux fiches sont toujours là, vivantes (§2.6, §8).
    expect($a->fresh()->trashed())->toBeFalse()
        ->and($b->fresh()->trashed())->toBeFalse();
});

/*
|--------------------------------------------------------------------------
| Fusion : rien ne se perd
|--------------------------------------------------------------------------
*/

it('conserve l’historique des deux fiches, avec la mention de son origine', function () {
    [, $chef, $awa, $koli] = equipeAvecDoublons();

    $principale = Contact::factory()->for($koli, 'utilisateur')->create(['nom' => 'Pharmacie Sahel', 'zone' => 'Mermoz']);
    $absorbee = Contact::factory()->for($awa, 'utilisateur')->create(['nom' => 'Pharmacie Sahel Mermoz', 'zone' => 'Mermoz']);

    $ligneOrigine = Interaction::factory()->for($principale, 'contact')->create(['utilisateur_id' => $koli->id]);
    $ligneReprise = Interaction::factory()->for($absorbee, 'contact')->create(['utilisateur_id' => $awa->id]);

    actingAs($chef)->post(route('responsable.doublons.fusionner'), [
        'principale_id' => $principale->id,
        'absorbee_id' => $absorbee->id,
    ])->assertRedirect(route('responsable.doublons'));

    expect($principale->fresh()->interactions()->count())->toBe(2)
        // La ligne reprise porte sa provenance : conservée, jamais mélangée en
        // silence (§2.6).
        ->and($ligneReprise->fresh()->fusionne_depuis_contact_id)->toBe($absorbee->id)
        ->and($ligneReprise->fresh()->provientDUneFusion())->toBeTrue()
        ->and($ligneOrigine->fresh()->provientDUneFusion())->toBeFalse()
        // Et l'auteur d'origine reste l'auteur d'origine.
        ->and($ligneReprise->fresh()->utilisateur_id)->toBe($awa->id);
});

it('affiche « fusionné depuis … » dans le fil de la fiche principale', function () {
    [, $chef, $awa, $koli] = equipeAvecDoublons();

    $principale = Contact::factory()->for($koli, 'utilisateur')->create(['nom' => 'Pharmacie Sahel', 'zone' => 'Mermoz']);
    $absorbee = Contact::factory()->for($awa, 'utilisateur')->create(['nom' => 'Pharmacie Sahel Mermoz', 'zone' => 'Mermoz']);
    Interaction::factory()->for($absorbee, 'contact')->create(['utilisateur_id' => $awa->id]);

    actingAs($chef)->post(route('responsable.doublons.fusionner'), [
        'principale_id' => $principale->id,
        'absorbee_id' => $absorbee->id,
    ]);

    actingAs($chef)->get(route('contacts.show', $principale))
        ->assertOk()
        ->assertSee('Fusionné depuis Pharmacie Sahel Mermoz');
});

it('réunit les interlocuteurs des DEUX fiches', function () {
    [, $chef, $awa, $koli] = equipeAvecDoublons();

    $principale = Contact::factory()->for($koli, 'utilisateur')->create(['nom' => 'Pharmacie Sahel', 'zone' => 'Mermoz']);
    $absorbee = Contact::factory()->for($awa, 'utilisateur')->create(['nom' => 'Pharmacie Sahel Mermoz', 'zone' => 'Mermoz']);

    Interlocuteur::factory()->for($principale, 'contact')->create(['nom' => 'Dr Ndiaye']);
    Interlocuteur::factory()->for($absorbee, 'contact')->create(['nom' => 'Mme Fall']);

    actingAs($chef)->post(route('responsable.doublons.fusionner'), [
        'principale_id' => $principale->id,
        'absorbee_id' => $absorbee->id,
    ]);

    // C'est souvent la fiche la plus maigre qui porte le bon numéro de portable.
    expect($principale->fresh()->interlocuteurs()->pluck('nom')->sort()->values()->all())
        ->toBe(['Dr Ndiaye', 'Mme Fall']);
});

it('conserve les relances ouvertes des deux fiches, rattachées à la principale', function () {
    [, $chef, $awa, $koli] = equipeAvecDoublons();

    $principale = Contact::factory()->for($koli, 'utilisateur')->create(['nom' => 'Pharmacie Sahel', 'zone' => 'Mermoz']);
    $absorbee = Contact::factory()->for($awa, 'utilisateur')->create(['nom' => 'Pharmacie Sahel Mermoz', 'zone' => 'Mermoz']);

    Tache::factory()->for($principale, 'contact')->aVenir()->create();
    $reprise = Tache::factory()->for($absorbee, 'contact')->aVenir()->create();

    actingAs($chef)->post(route('responsable.doublons.fusionner'), [
        'principale_id' => $principale->id,
        'absorbee_id' => $absorbee->id,
    ]);

    expect($principale->fresh()->taches()->ouvertes()->count())->toBe(2)
        ->and($reprise->fresh()->contact_id)->toBe($principale->id)
        // La fusion ne réassigne rien : la relance reste à qui elle incombait.
        ->and($reprise->fresh()->utilisateur_id)->toBe($awa->id);
});

it('met la fiche absorbée en suppression douce, récupérable comme les autres', function () {
    [, $chef, $awa, $koli] = equipeAvecDoublons();

    $principale = Contact::factory()->for($koli, 'utilisateur')->create(['nom' => 'Pharmacie Sahel', 'zone' => 'Mermoz']);
    $absorbee = Contact::factory()->for($awa, 'utilisateur')->create(['nom' => 'Pharmacie Sahel Mermoz', 'zone' => 'Mermoz']);

    actingAs($chef)->post(route('responsable.doublons.fusionner'), [
        'principale_id' => $principale->id,
        'absorbee_id' => $absorbee->id,
    ]);

    expect($absorbee->fresh()->trashed())->toBeTrue()
        ->and($principale->fresh()->trashed())->toBeFalse();

    // Une fusion faite par erreur se rattrape depuis l'écran de restauration.
    actingAs($chef)->get(route('responsable.contacts-supprimes'))
        ->assertOk()
        ->assertSee('Pharmacie Sahel Mermoz');
});

it('autorise la fusion de deux fiches appartenant à deux agents différents', function () {
    [, $chef, $awa, $koli] = equipeAvecDoublons();

    $principale = Contact::factory()->for($koli, 'utilisateur')->create(['nom' => 'Pharmacie Sahel', 'zone' => 'Mermoz']);
    $absorbee = Contact::factory()->for($awa, 'utilisateur')->create(['nom' => 'Pharmacie Sahel Mermoz', 'zone' => 'Mermoz']);

    actingAs($chef)->post(route('responsable.doublons.fusionner'), [
        'principale_id' => $principale->id,
        'absorbee_id' => $absorbee->id,
    ])->assertRedirect(route('responsable.doublons'));

    expect($absorbee->fresh()->trashed())->toBeTrue();
});

it('garde l’origine PREMIÈRE d’une ligne déjà fusionnée', function () {
    [, $chef, $koli] = equipeAvecDoublons();

    $a = Contact::factory()->for($koli, 'utilisateur')->create(['nom' => 'Pharmacie Sahel', 'zone' => 'Mermoz']);
    $b = Contact::factory()->for($koli, 'utilisateur')->create(['nom' => 'Pharmacie Sahel Mermoz', 'zone' => 'Mermoz']);
    $c = Contact::factory()->for($koli, 'utilisateur')->create(['nom' => 'Pharmacie Sahel Mermoz Nord', 'zone' => 'Mermoz']);

    $ligne = Interaction::factory()->for($c, 'contact')->create(['utilisateur_id' => $koli->id]);

    // C rejoint B, puis B rejoint A. La visite a eu lieu chez C, pas chez B.
    actingAs($chef)->post(route('responsable.doublons.fusionner'), ['principale_id' => $b->id, 'absorbee_id' => $c->id]);
    actingAs($chef)->post(route('responsable.doublons.fusionner'), ['principale_id' => $a->id, 'absorbee_id' => $b->id]);

    expect($ligne->fresh()->contact_id)->toBe($a->id)
        ->and($ligne->fresh()->fusionne_depuis_contact_id)->toBe($c->id);
});

it('refuse la fusion à un agent — 403', function () {
    [, , $awa, $koli] = equipeAvecDoublons();

    $a = Contact::factory()->for($awa, 'utilisateur')->create(['nom' => 'Pharmacie Sahel', 'zone' => 'Mermoz']);
    $b = Contact::factory()->for($koli, 'utilisateur')->create(['nom' => 'Pharmacie Sahel Mermoz', 'zone' => 'Mermoz']);

    actingAs($awa)->get(route('responsable.doublons'))->assertForbidden();
    actingAs($awa)->post(route('responsable.doublons.fusionner'), [
        'principale_id' => $a->id,
        'absorbee_id' => $b->id,
    ])->assertForbidden();

    expect($b->fresh()->trashed())->toBeFalse();
});

it('refuse une fiche fusionnée avec elle-même', function () {
    [, $chef, $koli] = equipeAvecDoublons();
    $a = Contact::factory()->for($koli, 'utilisateur')->create();

    actingAs($chef)->post(route('responsable.doublons.fusionner'), [
        'principale_id' => $a->id,
        'absorbee_id' => $a->id,
    ])->assertSessionHasErrors('absorbee_id');

    expect($a->fresh()->trashed())->toBeFalse();
});
