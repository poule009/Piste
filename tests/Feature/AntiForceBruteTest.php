<?php

use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;

use function Pest\Laravel\assertAuthenticated;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\from;
use function Pest\Laravel\post;

/*
|--------------------------------------------------------------------------
| ANTI-FORCE-BRUTE (Phase 10 §4.2)
|
| Le verrou vient de Breeze et n'est pas réécrit ici : ces tests VÉRIFIENT
| qu'il est bien actif et bien réglé, conformément au brief (« à vérifier
| plutôt qu'à reconstruire »). Ils échoueraient si quelqu'un retirait
| `ensureIsNotRateLimited()` de LoginRequest, ou relevait le seuil sans y
| penser.
|
| Réglage vérifié : 5 tentatives, clé email + IP, fenêtre d'une minute.
| Pourquoi la clé porte l'email ET l'IP : sur l'IP seule, deux commerciaux
| derrière la même connexion se bloqueraient l'un l'autre ; sur l'email seul,
| n'importe qui bloquerait le compte d'un autre à distance.
|--------------------------------------------------------------------------
*/

/**
 * Une tentative de connexion avec un mot de passe faux.
 */
function tentativeRatee(User $utilisateur): TestResponse
{
    return from(route('connexion'))->post(route('connexion.store'), [
        'email' => $utilisateur->email,
        'password' => 'ce-n-est-pas-le-bon',
    ]);
}

it('laisse passer cinq tentatives avant de verrouiller', function () {
    $utilisateur = User::factory()->create();

    for ($i = 1; $i <= 5; $i++) {
        tentativeRatee($utilisateur)
            ->assertSessionHasErrors('email')
            ->assertRedirect(route('connexion'));
    }

    // Jusqu'ici, le message reste celui d'un identifiant faux — volontairement
    // ambigu, il ne dit pas si c'est l'email ou le mot de passe qui cloche.
    expect(session('errors')->first('email'))->toBe(trans('auth.failed'));

    assertGuest();
});

it('verrouille à la sixième tentative', function () {
    $utilisateur = User::factory()->create();

    for ($i = 1; $i <= 6; $i++) {
        tentativeRatee($utilisateur);
    }

    expect(session('errors')->first('email'))->toContain('Trop de tentatives');
    assertGuest();
});

it('refuse même le BON mot de passe pendant le verrouillage', function () {
    // C'est tout l'intérêt du verrou : sans cela, un attaquant continuerait
    // simplement à essayer jusqu'à tomber juste.
    $utilisateur = User::factory()->create();

    for ($i = 1; $i <= 6; $i++) {
        tentativeRatee($utilisateur);
    }

    post(route('connexion.store'), [
        'email' => $utilisateur->email,
        'password' => 'password',
    ]);

    assertGuest();
});

it('affiche un message clair, sans jargon technique', function () {
    $utilisateur = User::factory()->create();

    for ($i = 1; $i <= 6; $i++) {
        tentativeRatee($utilisateur);
    }

    $message = session('errors')->first('email');

    // Ce que l'utilisateur doit comprendre : c'est temporaire, et combien de
    // temps il doit attendre.
    expect($message)->toContain('Réessayez')
        ->and($message)->toMatch('/\d+/');

    foreach (['429', 'throttle', 'RateLimiter', 'Exception', 'rate limit'] as $jargon) {
        expect($message)->not->toContain($jargon);
    }
});

it('émet un événement de verrouillage, traçable dans les journaux', function () {
    Event::fake([Lockout::class]);

    $utilisateur = User::factory()->create();

    for ($i = 1; $i <= 6; $i++) {
        tentativeRatee($utilisateur);
    }

    Event::assertDispatched(Lockout::class);
});

it('ne verrouille pas le compte d\'un collègue au passage', function () {
    // La clé porte l'email : bloquer l'un ne doit pas bloquer l'autre, sinon
    // n'importe qui mettrait hors service le compte d'un commercial en six
    // requêtes.
    $cible = User::factory()->create();
    $collegue = User::factory()->create();

    for ($i = 1; $i <= 6; $i++) {
        tentativeRatee($cible);
    }

    post(route('connexion.store'), [
        'email' => $collegue->email,
        'password' => 'password',
    ])->assertRedirect(route('ma-journee'));

    assertAuthenticated();
});

it('remet le compteur à zéro après une connexion réussie', function () {
    $utilisateur = User::factory()->create();

    for ($i = 1; $i <= 4; $i++) {
        tentativeRatee($utilisateur);
    }

    post(route('connexion.store'), [
        'email' => $utilisateur->email,
        'password' => 'password',
    ])->assertRedirect(route('ma-journee'));

    post(route('deconnexion'));

    // Le compteur reparti de zéro : quatre nouveaux essais ne verrouillent pas.
    for ($i = 1; $i <= 4; $i++) {
        tentativeRatee($utilisateur);
    }

    expect(session('errors')->first('email'))->toBe(trans('auth.failed'));
});

it('limite aussi les demandes de réinitialisation de mot de passe', function () {
    // Route publique qui envoie un email : sans limite, elle sert à la fois de
    // sonde d'existence de compte et de moyen de harcèlement par email.
    $utilisateur = User::factory()->create();

    for ($i = 1; $i <= 3; $i++) {
        post(route('mot-de-passe.lien'), ['email' => $utilisateur->email]);
    }

    post(route('mot-de-passe.lien'), ['email' => $utilisateur->email])
        ->assertStatus(429);
});

/*
|--------------------------------------------------------------------------
| Mots de passe et journaux (§4.3)
|--------------------------------------------------------------------------
*/

it('stocke les mots de passe hachés, jamais en clair', function () {
    $utilisateur = User::factory()->create(['password' => 'un-mot-de-passe-en-clair']);

    $enBase = DB::table('users')->where('id', $utilisateur->id)->value('password');

    expect($enBase)->not->toBe('un-mot-de-passe-en-clair')
        ->and($enBase)->toStartWith('$2y$')                       // bcrypt
        ->and(Hash::check('un-mot-de-passe-en-clair', $enBase))->toBeTrue();
});

it('ne renvoie jamais le mot de passe dans une représentation du modèle', function () {
    // $hidden protège les cas où un utilisateur finirait sérialisé — vue,
    // journal, réponse JSON.
    $utilisateur = User::factory()->create();

    expect($utilisateur->toArray())->not->toHaveKey('password')
        ->and($utilisateur->toArray())->not->toHaveKey('remember_token')
        ->and(json_encode($utilisateur))->not->toContain('$2y$');
});

it('ne réaffiche pas le mot de passe saisi après un échec de connexion', function () {
    // `withInput` sur un formulaire de connexion doit exclure le mot de passe :
    // il repartirait sinon dans le HTML de la page suivante.
    $utilisateur = User::factory()->create();

    tentativeRatee($utilisateur);

    expect(session()->getOldInput())->not->toHaveKey('password');
});
