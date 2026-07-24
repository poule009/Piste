<?php

use App\Enums\ModeTravail;
use App\Enums\RoleUtilisateur;
use App\Models\Entreprise;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

use function Pest\Laravel\actingAs;

function responsableAvecEntreprise(): User
{
    $entreprise = Entreprise::factory()->create();

    return User::factory()->for($entreprise)->responsable()->create([
        'name' => 'Le Chef',
        'email' => 'chef@boite.sn',
    ]);
}

it('crée un commercial et affiche le mot de passe provisoire une seule fois', function () {
    $resp = responsableAvecEntreprise();

    $reponse = actingAs($resp)->post(route('equipe.store'), [
        'name' => 'Awa Fall',
        'email' => 'awa@boite.sn',
        'mode_travail' => ModeTravail::Telephone->value,
    ]);

    $reponse->assertRedirect(route('equipe.mot-de-passe-provisoire'));
    $reponse->assertSessionHas('mot_de_passe_provisoire');

    $agent = User::where('email', 'awa@boite.sn')->first();
    expect($agent)->not->toBeNull()
        ->and($agent->role)->toBe(RoleUtilisateur::Agent)
        ->and($agent->entreprise_id)->toBe($resp->entreprise_id)
        ->and($agent->mode_travail)->toBe(ModeTravail::Telephone);

    // L'écran provisoire s'affiche une fois via le flash…
    $premierAffichage = actingAs($resp)->withSession([
        'mot_de_passe_provisoire' => 'Kx7-mb42',
        'provisoire_nom' => 'Awa Fall',
        'provisoire_email' => 'awa@boite.sn',
    ])->get(route('equipe.mot-de-passe-provisoire'));
    $premierAffichage->assertOk()->assertSee('Kx7-mb42');

    // …et n'est plus consultable ensuite (flash consommé → retour liste).
    actingAs($resp)->get(route('equipe.mot-de-passe-provisoire'))
        ->assertRedirect(route('equipe.index'));
});

it('force le rôle agent même si un champ caché role=responsable est injecté', function () {
    $resp = responsableAvecEntreprise();

    actingAs($resp)->post(route('equipe.store'), [
        'name' => 'Pirate',
        'email' => 'pirate@boite.sn',
        'mode_travail' => ModeTravail::Mixte->value,
        'role' => 'responsable', // injection
    ]);

    expect(User::where('email', 'pirate@boite.sn')->first()->role)
        ->toBe(RoleUtilisateur::Agent);
});

it('ignore un champ caché entreprise_id injecté à la création d’un agent', function () {
    $resp = responsableAvecEntreprise();
    $autre = Entreprise::factory()->create();

    actingAs($resp)->post(route('equipe.store'), [
        'name' => 'Agent',
        'email' => 'agent@boite.sn',
        'mode_travail' => ModeTravail::Mixte->value,
        'entreprise_id' => $autre->id, // injection
    ]);

    expect(User::where('email', 'agent@boite.sn')->first()->entreprise_id)
        ->toBe($resp->entreprise_id);
});

it('réinitialise le mot de passe d’un membre depuis la liste d’équipe', function () {
    $resp = responsableAvecEntreprise();
    $agent = User::factory()->for($resp->entreprise)->create([
        'email' => 'agent@boite.sn',
        'password' => Hash::make('ancien'),
    ]);

    $reponse = actingAs($resp)->post(route('equipe.reinitialiser', $agent));

    $reponse->assertRedirect(route('equipe.mot-de-passe-provisoire'));
    $reponse->assertSessionHas('mot_de_passe_provisoire');
    // Le mot de passe a changé (l'ancien ne fonctionne plus).
    expect(Hash::check('ancien', $agent->refresh()->password))->toBeFalse();
});

it('le mot de passe provisoire n’apparaît jamais en clair en base', function () {
    $resp = responsableAvecEntreprise();

    actingAs($resp)->post(route('equipe.store'), [
        'name' => 'Awa',
        'email' => 'awa@boite.sn',
        'mode_travail' => ModeTravail::Mixte->value,
    ]);

    $agent = User::where('email', 'awa@boite.sn')->first();
    // Le champ password est un hash bcrypt, jamais le mot de passe lui-même.
    expect($agent->password)->toStartWith('$2y$');
});

/*
|--------------------------------------------------------------------------
| Affichage conditionnel
|--------------------------------------------------------------------------
*/

it('affiche le lien « Mon équipe » au responsable et le cache à l’agent', function () {
    $resp = responsableAvecEntreprise();
    $agent = User::factory()->for($resp->entreprise)->create();

    actingAs($resp)->get(route('profil'))->assertSee('Mon équipe');
    actingAs($agent)->get(route('profil'))->assertDontSee('Mon équipe');
});

it('marque le responsable « Vous » dans sa propre liste d’équipe', function () {
    $resp = responsableAvecEntreprise();
    User::factory()->for($resp->entreprise)->create(['name' => 'Un Agent']);

    actingAs($resp)->get(route('equipe.index'))
        ->assertSee('Le Chef')
        ->assertSee('Vous')
        ->assertSee('Un Agent');
});

it('masque l’onglet Carte pour un utilisateur en mode téléphone', function () {
    $resp = responsableAvecEntreprise();
    $tel = User::factory()->for($resp->entreprise)->mode(ModeTravail::Telephone)->create();
    $terrain = User::factory()->for($resp->entreprise)->mode(ModeTravail::Terrain)->create();

    actingAs($tel)->get(route('profil'))->assertDontSee('>Carte<', false);
    actingAs($terrain)->get(route('profil'))->assertSee('Carte');
});
