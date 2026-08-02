<?php

use App\Models\Contact;
use App\Models\Entreprise;
use App\Models\Interaction;
use App\Models\ModeleEmail;
use App\Models\Tache;
use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\post;

/*
|--------------------------------------------------------------------------
| Désactivation d'un agent — Phase 8 §2.3
|
| La règle unique dont tout découle : AUCUN contact ne reste sans propriétaire
| actif. La désactivation et la réassignation sont un seul geste, et le second
| conditionne le premier.
|--------------------------------------------------------------------------
*/

function equipeADesactiver(): array
{
    $entreprise = Entreprise::factory()->create();

    return [
        User::factory()->for($entreprise)->responsable()->create(['name' => 'Le Chef']),
        User::factory()->for($entreprise)->create(['name' => 'Malick Diallo']),
        User::factory()->for($entreprise)->create(['name' => 'Kóli Diagne']),
    ];
}

it('bloque la désactivation tant qu’une fiche active n’a pas de destinataire', function () {
    [$chef, $malick] = equipeADesactiver();

    Contact::factory()->for($malick, 'utilisateur')->create(['nom' => 'Pharmacie Sahel']);
    Contact::factory()->for($malick, 'utilisateur')->create(['nom' => 'Pharmacie Fann Hock']);

    $reponse = actingAs($chef)->post(route('responsable.agents.desactiver', $malick), []);

    $reponse->assertSessionHasErrors('repartition');

    // Le message NOMME les fiches non couvertes (§6) : « il en reste deux »
    // n'aiderait personne à finir le geste.
    $message = session('errors')->first('repartition');
    expect($message)->toContain('Pharmacie Sahel')
        ->and($message)->toContain('Pharmacie Fann Hock');

    expect($malick->fresh()->estActif())->toBeTrue();
});

it('réassigne tout le lot puis désactive, en un seul geste', function () {
    [$chef, $malick, $koli] = equipeADesactiver();

    $fiches = Contact::factory()->count(3)->for($malick, 'utilisateur')->create();
    $relance = Tache::factory()->for($fiches->first(), 'contact')->aVenir()->create();

    actingAs($chef)
        ->post(route('responsable.agents.desactiver', $malick), ['proprietaire_id' => $koli->id])
        ->assertRedirect(route('responsable.agents.index'));

    expect($malick->fresh()->estDesactive())->toBeTrue()
        ->and($fiches->fresh()->pluck('utilisateur_id')->unique()->all())->toBe([$koli->id])
        ->and($relance->fresh()->utilisateur_id)->toBe($koli->id);
});

it('accepte une répartition fiche par fiche, et le destinataire global pour le reste', function () {
    [$chef, $malick, $koli] = equipeADesactiver();
    $awa = User::factory()->for($chef->entreprise)->create(['name' => 'Awa Sarr']);

    $particuliere = Contact::factory()->for($malick, 'utilisateur')->create();
    $reste = Contact::factory()->count(2)->for($malick, 'utilisateur')->create();

    actingAs($chef)->post(route('responsable.agents.desactiver', $malick), [
        'proprietaire_id' => $koli->id,
        'repartition' => [$particuliere->id => $awa->id],
    ])->assertRedirect(route('responsable.agents.index'));

    expect($particuliere->fresh()->utilisateur_id)->toBe($awa->id)
        ->and($reste->fresh()->pluck('utilisateur_id')->unique()->all())->toBe([$koli->id])
        ->and($malick->fresh()->estDesactive())->toBeTrue();
});

it('désactive directement un agent sans fiche active, sans étape intermédiaire', function () {
    [$chef, $malick] = equipeADesactiver();

    actingAs($chef)->get(route('responsable.agents.desactiver.confirmer', $malick))
        ->assertOk()
        ->assertSee('ne suit aucune fiche active');

    actingAs($chef)->post(route('responsable.agents.desactiver', $malick), [])
        ->assertRedirect(route('responsable.agents.index'));

    expect($malick->fresh()->estDesactive())->toBeTrue();
});

it('n’oblige pas à replacer les fiches SUPPRIMÉES de l’agent', function () {
    [$chef, $malick] = equipeADesactiver();

    $supprimee = Contact::factory()->for($malick, 'utilisateur')->create();
    $supprimee->delete();

    actingAs($chef)->post(route('responsable.agents.desactiver', $malick), [])
        ->assertRedirect(route('responsable.agents.index'));

    // Elle reste chez lui, et retrouvera un destinataire à la restauration (§2.5).
    expect($malick->fresh()->estDesactive())->toBeTrue()
        ->and($supprimee->fresh()->utilisateur_id)->toBe($malick->id);
});

it('laisse à l’agent désactivé l’historique qu’il a écrit', function () {
    [$chef, $malick, $koli] = equipeADesactiver();

    $contact = Contact::factory()->for($malick, 'utilisateur')->create();
    $ligne = Interaction::factory()->for($contact, 'contact')->create(['utilisateur_id' => $malick->id]);

    actingAs($chef)->post(route('responsable.agents.desactiver', $malick), ['proprietaire_id' => $koli->id]);

    expect($ligne->fresh()->utilisateur_id)->toBe($malick->id);
});

it('ne transfère PAS les modèles d’email personnels de l’agent désactivé', function () {
    [$chef, $malick, $koli] = equipeADesactiver();

    Contact::factory()->for($malick, 'utilisateur')->create();
    $modele = ModeleEmail::factory()->create([
        'utilisateur_id' => $malick->id,
        'entreprise_id' => $malick->entreprise_id,
    ]);

    actingAs($chef)->post(route('responsable.agents.desactiver', $malick), ['proprietaire_id' => $koli->id]);

    // Ils lui appartiennent, pas aux fiches (§2.3, §8) : ils restent à lui,
    // simplement inaccessibles puisque son compte est fermé.
    expect($modele->fresh()->utilisateur_id)->toBe($malick->id);
});

/*
|--------------------------------------------------------------------------
| Ce qu'un compte désactivé ne peut plus faire
|--------------------------------------------------------------------------
*/

it('refuse la connexion d’un compte désactivé, avec un message qui dit pourquoi', function () {
    $ferme = User::factory()->for(Entreprise::factory())->desactive()->create([
        'email' => 'malick@boite.sn',
    ]);

    $reponse = post(route('connexion.store'), [
        'email' => 'malick@boite.sn',
        'password' => 'password',
    ]);

    $reponse->assertSessionHasErrors('email');
    expect(session('errors')->first('email'))->toContain('désactivé');

    $this->assertGuest();
});

it('coupe la session d’un agent désactivé pendant qu’il travaille', function () {
    [$chef, $malick, $koli] = equipeADesactiver();
    Contact::factory()->for($malick, 'utilisateur')->create();

    // Malick est connecté et travaille normalement.
    actingAs($malick)->get(route('ma-journee'))->assertOk();

    actingAs($chef)->post(route('responsable.agents.desactiver', $malick), ['proprietaire_id' => $koli->id]);

    // L'écran suivant le déconnecte : sa session ne survit pas à la fermeture
    // de son compte.
    actingAs($malick->fresh())->get(route('ma-journee'))->assertRedirect(route('connexion'));
});

it('n’autorise pas un responsable à se désactiver lui-même ni à fermer un autre responsable', function () {
    [$chef] = equipeADesactiver();
    $autreChef = User::factory()->for($chef->entreprise)->responsable()->create();

    actingAs($chef)->post(route('responsable.agents.desactiver', $chef), [])->assertForbidden();
    actingAs($chef)->post(route('responsable.agents.desactiver', $autreChef), [])->assertForbidden();

    expect($chef->fresh()->estActif())->toBeTrue()
        ->and($autreChef->fresh()->estActif())->toBeTrue();
});

it('n’ouvre l’écran de désactivation qu’au responsable', function () {
    [, $malick, $koli] = equipeADesactiver();

    actingAs($malick)->get(route('responsable.agents.desactiver.confirmer', $koli))->assertForbidden();
    actingAs($malick)->post(route('responsable.agents.desactiver', $koli), [])->assertForbidden();
});

it('écarte un compte désactivé des destinataires proposés', function () {
    [$chef, $malick] = equipeADesactiver();
    $ferme = User::factory()->for($chef->entreprise)->desactive()->create(['name' => 'Parti Ailleurs']);

    Contact::factory()->for($malick, 'utilisateur')->create();

    $reponse = actingAs($chef)->get(route('responsable.agents.desactiver.confirmer', $malick));

    $reponse->assertOk()->assertDontSee('Parti Ailleurs');

    // Et le refus tient jusqu'au bout, pas seulement dans le menu déroulant.
    actingAs($chef)->post(route('responsable.agents.desactiver', $malick), ['proprietaire_id' => $ferme->id])
        ->assertSessionHasErrors('proprietaire_id');
});
