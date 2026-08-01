<?php

use App\Models\Contact;
use App\Models\Entreprise;
use App\Models\Interlocuteur;
use App\Models\ModeleEmail;
use App\Models\User;

use function Pest\Laravel\actingAs;

/*
|--------------------------------------------------------------------------
| Les modèles personnels et leurs DEUX portes de création (§3.4, §6).
|
| La principale : la case de l'écran d'écriture — un modèle naît de l'usage.
| La seconde : « Mes modèles », depuis le Profil et non la barre du bas.
|--------------------------------------------------------------------------
*/

function agentPourModeles(): User
{
    return User::factory()->for(Entreprise::factory())->create(['name' => 'Kóli Diagne']);
}

it('donne accès à « Mes modèles » depuis le profil, pas depuis la barre du bas', function () {
    $agent = agentPourModeles();

    $reponse = actingAs($agent)->get(route('profil'))->assertOk();

    $reponse->assertSee('Mes modèles')
        ->assertSee(route('modeles.index'), escape: false);

    // La barre du bas garde ses quatre entrées quotidiennes.
    $reponse->assertDontSee('nav-active');

    actingAs($agent)->get(route('ma-journee'))
        ->assertOk()
        ->assertDontSee(route('modeles.index'), escape: false);
});

it('crée un modèle depuis « Mes modèles »', function () {
    $agent = agentPourModeles();

    actingAs($agent)->get(route('modeles.create'))
        ->assertOk()
        ->assertSee('{interlocuteur}')
        ->assertSee('{etablissement}')
        ->assertSee('{moi}');

    actingAs($agent)->post(route('modeles.store'), [
        'nom' => 'Suivi après visite',
        'sujet' => 'Suite à notre rencontre',
        'corps' => 'Bonjour {interlocuteur}, suite à mon passage à {etablissement}.',
    ])->assertRedirect(route('modeles.index'));

    $modele = ModeleEmail::query()->firstOrFail();

    expect($modele->nom)->toBe('Suivi après visite')
        // Propriétaire affecté en code, jamais lu de la requête.
        ->and($modele->utilisateur_id)->toBe($agent->id)
        ->and($modele->entreprise_id)->toBe($agent->entreprise_id)
        // Les variables sont stockées TELLES QUELLES, résolues à l'envoi.
        ->and($modele->corps)->toContain('{interlocuteur}');

    actingAs($agent)->get(route('modeles.index'))
        ->assertOk()
        ->assertSee('Suivi après visite');
});

it('force le propriétaire même si un utilisateur_id est injecté', function () {
    $agent = agentPourModeles();
    $collegue = User::factory()->for($agent->entreprise)->create();

    actingAs($agent)->post(route('modeles.store'), [
        'nom' => 'Mon modèle',
        'sujet' => 'Sujet',
        'corps' => 'Corps du message.',
        // Champ trafiqué : à null il publierait le modèle à toute l'entreprise,
        // à l'identifiant d'un collègue il le lui attribuerait.
        'utilisateur_id' => $collegue->id,
    ])->assertRedirect();

    expect(ModeleEmail::query()->firstOrFail()->utilisateur_id)->toBe($agent->id);
});

it('modifie et supprime un modèle', function () {
    $agent = agentPourModeles();
    $modele = ModeleEmail::factory()->for($agent, 'utilisateur')->create(['nom' => 'Brouillon']);

    actingAs($agent)->get(route('modeles.edit', $modele))
        ->assertOk()
        ->assertSee('Brouillon');

    actingAs($agent)->patch(route('modeles.update', $modele), [
        'nom' => 'Envoi de devis',
        'sujet' => 'Votre devis',
        'corps' => 'Bonjour {interlocuteur}, voici le devis.',
    ])->assertRedirect(route('modeles.index'));

    expect($modele->refresh()->nom)->toBe('Envoi de devis');

    actingAs($agent)->delete(route('modeles.destroy', $modele))
        ->assertRedirect(route('modeles.index'));

    // Suppression DÉFINITIVE : pas de SoftDeletes sur cette table.
    expect(ModeleEmail::query()->count())->toBe(0);
});

it('refuse un modèle incomplet, en ciblant le champ', function () {
    $agent = agentPourModeles();

    actingAs($agent)->post(route('modeles.store'), ['nom' => '', 'sujet' => '', 'corps' => ''])
        ->assertSessionHasErrors(['nom', 'sujet', 'corps']);

    actingAs($agent)->post(route('modeles.store'), [
        'nom' => 'Trop long',
        'sujet' => 'Sujet',
        'corps' => str_repeat('a', 4001),
    ])->assertSessionHasErrors('corps');

    expect(ModeleEmail::query()->count())->toBe(0);
});

it('affiche un état vide qui dit où naissent les modèles', function () {
    actingAs(agentPourModeles())->get(route('modeles.index'))
        ->assertOk()
        ->assertSee('Aucun modèle')
        ->assertSee('Enregistrer ce texte comme modèle');
});

it('crée un modèle depuis la case de l\'écran d\'écriture', function () {
    $agent = agentPourModeles();
    $contact = Contact::factory()->for($agent, 'utilisateur')->create(['nom' => 'Pharmacie Sahel']);
    Interlocuteur::factory()->for($contact)->create(['nom' => 'Fatou Ndiaye', 'email' => 'fatou@sahel.sn']);

    // La case est bien présente sur l'écran d'écriture (porte principale).
    actingAs($agent)->get(route('emails.ecrire', $contact))
        ->assertOk()
        ->assertSee('Enregistrer ce texte comme modèle');

    // Elle appelle la même route, en attendant du JSON pour rester sur place :
    // l'utilisateur n'a pas fini son mail.
    actingAs($agent)->postJson(route('modeles.store'), [
        'nom' => 'Suite à notre rencontre',
        'sujet' => 'Suite à notre rencontre',
        'corps' => "Bonjour Fatou Ndiaye,\n\nSuite à mon passage à Pharmacie Sahel.",
    ])->assertCreated()->assertJsonStructure(['id', 'nom']);

    $modele = ModeleEmail::query()->firstOrFail();

    expect($modele->utilisateur_id)->toBe($agent->id)
        // Enregistré TEL QU'ÉCRIT : on ne re-généralise pas « Fatou Ndiaye » en
        // {interlocuteur}, deviner produirait des modèles faux (§3.4).
        ->and($modele->corps)->toContain('Fatou Ndiaye')
        ->and($modele->corps)->not->toContain('{interlocuteur}');
});

it('refuse en JSON un texte incomplet, sans rien enregistrer', function () {
    // Sujet vide : la case doit pouvoir se décocher et le dire, plutôt que de
    // laisser croire à un modèle enregistré qu'on ne retrouvera pas ce soir.
    actingAs(agentPourModeles())->postJson(route('modeles.store'), [
        'nom' => '', 'sujet' => '', 'corps' => 'Bonjour.',
    ])->assertStatus(422);

    expect(ModeleEmail::query()->count())->toBe(0);
});

it('affiche les modèles du plus récemment touché au plus ancien', function () {
    $agent = agentPourModeles();

    $ancien = ModeleEmail::factory()->for($agent, 'utilisateur')->create(['nom' => 'Ancien modèle']);
    $ancien->forceFill(['updated_at' => now()->subWeek()])->save();

    ModeleEmail::factory()->for($agent, 'utilisateur')->create(['nom' => 'Modèle récent']);

    actingAs($agent)->get(route('modeles.index'))
        ->assertOk()
        ->assertSeeInOrder(['Modèle récent', 'Ancien modèle']);
});
