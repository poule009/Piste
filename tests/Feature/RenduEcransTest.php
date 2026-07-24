<?php

use App\Models\Entreprise;
use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
|--------------------------------------------------------------------------
| Rendu des 8 écrans : chaque vue se compile et s'affiche sans erreur.
|--------------------------------------------------------------------------
*/

it('affiche les écrans publics', function (string $url) {
    get($url)->assertOk();
})->with([
    'connexion' => fn () => route('connexion'),
    'inscription' => fn () => route('inscription'),
    'mot de passe oublié' => fn () => route('mot-de-passe.oubli'),
    'réinitialisation' => fn () => route('mot-de-passe.reinitialiser', ['token' => 'jeton-test']),
]);

it('affiche les écrans authentifiés (agent)', function () {
    $entreprise = Entreprise::factory()->create();
    $agent = User::factory()->for($entreprise)->create();

    actingAs($agent)->get(route('ma-journee'))->assertOk();
    actingAs($agent)->get(route('profil'))->assertOk();
    actingAs($agent)->get(route('profil.mot-de-passe'))->assertOk();
});

it('affiche les écrans responsable, dont le mot de passe provisoire', function () {
    $entreprise = Entreprise::factory()->create();
    $resp = User::factory()->for($entreprise)->responsable()->create();

    actingAs($resp)->get(route('equipe.index'))->assertOk();
    actingAs($resp)->get(route('equipe.create'))->assertOk();

    actingAs($resp)->withSession([
        'mot_de_passe_provisoire' => 'Kx7-mb42',
        'provisoire_nom' => 'Awa Fall',
        'provisoire_email' => 'awa@boite.sn',
    ])->get(route('equipe.mot-de-passe-provisoire'))
        ->assertOk()
        ->assertSee('Kx7-mb42');
});
