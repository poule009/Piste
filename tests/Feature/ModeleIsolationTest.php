<?php

use App\Models\Contact;
use App\Models\Entreprise;
use App\Models\Interlocuteur;
use App\Models\ModeleEmail;
use App\Models\User;

use function Pest\Laravel\actingAs;

/*
|--------------------------------------------------------------------------
| Les modèles sont PERSONNELS (§3.3, §7).
|
| Chacun ne voit et n'atteint que les siens — y compris un responsable, qui n'a
| rien à faire dans les brouillons de son équipe. Ces tests échouent si le filtre
| par utilisateur (ModeleEmail::appartenantA) est retiré : c'est leur raison
| d'être, vérifiée en cassant le code, pas en le relisant.
|--------------------------------------------------------------------------
*/

/**
 * Deux agents de la MÊME entreprise, chacun avec un modèle. Le global scope
 * entreprise ne les sépare donc pas : seul le filtre par utilisateur le fait.
 *
 * @return array{0: User, 1: User, 2: ModeleEmail, 3: ModeleEmail}
 */
function deuxAgentsEtLeursModeles(): array
{
    $entreprise = Entreprise::factory()->create();

    $moi = User::factory()->for($entreprise)->create();
    $collegue = User::factory()->for($entreprise)->create();

    return [
        $moi,
        $collegue,
        ModeleEmail::factory()->for($moi, 'utilisateur')->create(['nom' => 'Mon modèle']),
        ModeleEmail::factory()->for($collegue, 'utilisateur')->create(['nom' => 'Le modèle du collègue']),
    ];
}

it('ne liste que mes modèles, jamais ceux d\'un collègue', function () {
    [$moi, , , $sien] = deuxAgentsEtLeursModeles();

    $reponse = actingAs($moi)->get(route('modeles.index'))->assertOk();

    expect($reponse->viewData('modeles')->pluck('nom')->all())->toBe(['Mon modèle']);

    $reponse->assertSee('Mon modèle')->assertDontSee($sien->nom);
});

it('renvoie 404 sur le modèle d\'un collègue, jamais 403', function () {
    [$moi, , , $sien] = deuxAgentsEtLeursModeles();

    // 404 et non 403 : un 403 confirmerait que le modèle existe.
    actingAs($moi)->get(route('modeles.edit', $sien))->assertNotFound();
    actingAs($moi)->patch(route('modeles.update', $sien), [
        'nom' => 'Détourné', 'sujet' => 'Sujet', 'corps' => 'Corps du message.',
    ])->assertNotFound();
    actingAs($moi)->delete(route('modeles.destroy', $sien))->assertNotFound();

    // Rien n'a bougé chez le collègue.
    expect($sien->refresh()->nom)->toBe('Le modèle du collègue');
});

it('ne montre pas au responsable les modèles de son équipe', function () {
    $entreprise = Entreprise::factory()->create();

    $responsable = User::factory()->for($entreprise)->create(['role' => 'responsable']);
    $agent = User::factory()->for($entreprise)->create();

    $sien = ModeleEmail::factory()->for($agent, 'utilisateur')->create(['nom' => 'Modèle de l\'agent']);

    // Règle plus stricte que pour les contacts et les relances : un modèle
    // d'email est une plume, pas une donnée de suivi commercial.
    actingAs($responsable)->get(route('modeles.index'))
        ->assertOk()
        ->assertDontSee('Modèle de l\'agent');

    actingAs($responsable)->get(route('modeles.edit', $sien))->assertNotFound();
});

it('renvoie 404 sur le modèle d\'une autre entreprise', function () {
    $moi = User::factory()->for(Entreprise::factory())->create();

    $ailleurs = User::factory()->for(Entreprise::factory())->create();
    $sien = ModeleEmail::factory()->for($ailleurs, 'utilisateur')->create();

    actingAs($moi)->get(route('modeles.edit', $sien))->assertNotFound();
});

it('ne propose pas le modèle d\'un collègue au moment d\'écrire', function () {
    [$moi, , , $sien] = deuxAgentsEtLeursModeles();

    $contact = Contact::factory()->for($moi, 'utilisateur')->create();
    Interlocuteur::factory()->for($contact)->create(['nom' => 'Fatou', 'email' => 'fatou@sahel.sn']);

    actingAs($moi)->get(route('emails.choix', $contact))
        ->assertOk()
        ->assertSee('Mon modèle')
        ->assertDontSee($sien->nom);
});

it('renvoie 404 quand on force le modèle d\'un collègue à l\'écriture', function () {
    [$moi, , , $sien] = deuxAgentsEtLeursModeles();

    $contact = Contact::factory()->for($moi, 'utilisateur')->create();
    Interlocuteur::factory()->for($contact)->create(['email' => 'fatou@sahel.sn']);

    // Partir du texte d'un collègue n'est pas un accident bénin : 404, et non
    // un repli silencieux sur un écran vide.
    actingAs($moi)->get(route('emails.ecrire', ['contact' => $contact, 'modele' => $sien]))
        ->assertNotFound();
});

it('exige d\'être connecté pour toucher aux modèles', function () {
    $modele = ModeleEmail::factory()->for(
        User::factory()->for(Entreprise::factory())->create(), 'utilisateur'
    )->create();

    $this->get(route('modeles.index'))->assertRedirect(route('connexion'));
    $this->get(route('modeles.create'))->assertRedirect(route('connexion'));
    $this->post(route('modeles.store'), [])->assertRedirect(route('connexion'));
    $this->get(route('modeles.edit', $modele))->assertRedirect(route('connexion'));
    $this->delete(route('modeles.destroy', $modele))->assertRedirect(route('connexion'));
});
