<?php

use App\Enums\ModeTravail;
use App\Enums\RoleUtilisateur;
use App\Models\Entreprise;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertAuthenticated;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\from;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

/*
|--------------------------------------------------------------------------
| Inscription entreprise
|--------------------------------------------------------------------------
*/

it('crée une entreprise et connecte le visiteur comme responsable', function () {
    $reponse = post(route('inscription.store'), [
        'entreprise' => 'BIMO-tech',
        // Le vocabulaire de la cible est requis depuis la Phase 11.
        'nom_cible_singulier' => 'pharmacie',
        'nom_cible_pluriel' => 'pharmacies',
        'name' => 'Malick Sow',
        'email' => 'malick@bimo-tech.sn',
        'password' => 'motdepasse',
    ]);

    $reponse->assertRedirect(route('ma-journee'));
    assertAuthenticated();

    $entreprise = Entreprise::where('nom', 'BIMO-tech')->first();
    expect($entreprise)->not->toBeNull();

    $user = User::where('email', 'malick@bimo-tech.sn')->first();
    expect($user->role)->toBe(RoleUtilisateur::Responsable)
        ->and($user->entreprise_id)->toBe($entreprise->id);
});

it("annule l'entreprise si la création du responsable échoue (transaction)", function () {
    // Email déjà pris → l'insertion du user échoue, l'entreprise doit être annulée.
    $entreprise = Entreprise::factory()->create();
    User::factory()->for($entreprise)->create(['email' => 'doublon@bimo.sn']);

    $avant = Entreprise::count();

    post(route('inscription.store'), [
        'entreprise' => 'Nouvelle Boite',
        'nom_cible_singulier' => 'pharmacie',
        'nom_cible_pluriel' => 'pharmacies',
        'name' => 'Test',
        'email' => 'doublon@bimo.sn',
        'password' => 'motdepasse',
    ]);

    expect(Entreprise::count())->toBe($avant)
        ->and(Entreprise::where('nom', 'Nouvelle Boite')->exists())->toBeFalse();
});

it('ignore un champ caché role/entreprise_id injecté à l’inscription', function () {
    $autre = Entreprise::factory()->create();

    post(route('inscription.store'), [
        'entreprise' => 'BIMO-tech',
        'nom_cible_singulier' => 'pharmacie',
        'nom_cible_pluriel' => 'pharmacies',
        'name' => 'Malick',
        'email' => 'malick@bimo-tech.sn',
        'password' => 'motdepasse',
        'role' => 'agent',                 // tentative d'injection
        'entreprise_id' => $autre->id,     // tentative d'injection
    ]);

    $user = User::where('email', 'malick@bimo-tech.sn')->first();
    expect($user->role)->toBe(RoleUtilisateur::Responsable)
        ->and($user->entreprise_id)->not->toBe($autre->id);
});

/*
|--------------------------------------------------------------------------
| Connexion / déconnexion
|--------------------------------------------------------------------------
*/

function creerResponsable(array $attrs = []): User
{
    $entreprise = Entreprise::factory()->create();

    return User::factory()->for($entreprise)->responsable()->create(array_merge([
        'email' => 'chef@bimo.sn',
        'password' => Hash::make('motdepasse'),
    ], $attrs));
}

it('connecte avec des identifiants valides', function () {
    creerResponsable();

    $reponse = post(route('connexion.store'), [
        'email' => 'chef@bimo.sn',
        'password' => 'motdepasse',
    ]);

    $reponse->assertRedirect(route('ma-journee'));
    assertAuthenticated();
});

it("régénère l'identifiant de session après connexion", function () {
    creerResponsable();

    get(route('connexion'));
    $idAvant = session()->getId();

    post(route('connexion.store'), [
        'email' => 'chef@bimo.sn',
        'password' => 'motdepasse',
    ]);

    expect(session()->getId())->not->toBe($idAvant);
});

it('refuse des identifiants invalides avec un message générique et conserve l’email', function () {
    creerResponsable();

    $reponse = from(route('connexion'))->post(route('connexion.store'), [
        'email' => 'chef@bimo.sn',
        'password' => 'mauvais',
    ]);

    $reponse->assertRedirect(route('connexion'));
    $reponse->assertSessionHasErrors('email');
    assertGuest();

    // Message unique, ne révèle pas lequel des deux est faux.
    expect(session('errors')->first('email'))->toBe('Email ou mot de passe incorrect.');
    // L'email est conservé, le mot de passe non.
    expect(old('email'))->toBe('chef@bimo.sn');
});

it('bloque après 6 tentatives de connexion consécutives', function () {
    creerResponsable();

    foreach (range(1, 5) as $i) {
        post(route('connexion.store'), ['email' => 'chef@bimo.sn', 'password' => 'faux']);
    }

    $reponse = from(route('connexion'))->post(route('connexion.store'), [
        'email' => 'chef@bimo.sn',
        'password' => 'faux',
    ]);

    expect(session('errors')->first('email'))->toContain('Trop de tentatives');
});

it('déconnecte en POST et rend la connexion inaccessible ensuite', function () {
    $user = creerResponsable();

    actingAs($user)->post(route('deconnexion'))->assertRedirect(route('connexion'));
    assertGuest();
});

it('interdit la déconnexion en GET', function () {
    $user = creerResponsable();

    actingAs($user)->get('/deconnexion')->assertStatus(405);
});

/*
|--------------------------------------------------------------------------
| Mot de passe oublié — anti-énumération
|--------------------------------------------------------------------------
*/

it('affiche la même confirmation pour un email connu et un email inconnu', function () {
    creerResponsable(['email' => 'connu@bimo.sn']);

    $connu = from(route('mot-de-passe.oubli'))->post(route('mot-de-passe.lien'), ['email' => 'connu@bimo.sn']);
    $inconnu = from(route('mot-de-passe.oubli'))->post(route('mot-de-passe.lien'), ['email' => 'inconnu@nulle-part.sn']);

    $connu->assertRedirect(route('mot-de-passe.oubli'));
    $inconnu->assertRedirect(route('mot-de-passe.oubli'));

    expect(session('status'))->not->toBeNull();
    $connu->assertSessionHasNoErrors();
    $inconnu->assertSessionHasNoErrors();
});

/*
|--------------------------------------------------------------------------
| Profil
|--------------------------------------------------------------------------
*/

it('met à jour le nom et le mode de travail', function () {
    $user = creerResponsable(['mode_travail' => ModeTravail::Mixte]);

    actingAs($user)->patch(route('profil.update'), [
        'name' => 'Nouveau Nom',
        'mode_travail' => ModeTravail::Telephone->value,
    ])->assertRedirect(route('profil'));

    $user->refresh();
    expect($user->name)->toBe('Nouveau Nom')
        ->and($user->mode_travail)->toBe(ModeTravail::Telephone);
});

it("ne modifie pas l'email depuis le profil", function () {
    $user = creerResponsable(['email' => 'fixe@bimo.sn']);

    actingAs($user)->patch(route('profil.update'), [
        'name' => 'Nom',
        'mode_travail' => ModeTravail::Mixte->value,
        'email' => 'pirate@ailleurs.sn',
    ]);

    expect($user->refresh()->email)->toBe('fixe@bimo.sn');
});

it('change le mot de passe depuis le profil et permet de se reconnecter', function () {
    $user = creerResponsable(['password' => Hash::make('ancien-mdp')]);

    actingAs($user)->put(route('profil.mot-de-passe.update'), [
        'current_password' => 'ancien-mdp',
        'password' => 'nouveau-mdp',
        'password_confirmation' => 'nouveau-mdp',
    ])->assertRedirect(route('profil'));

    expect(Hash::check('nouveau-mdp', $user->refresh()->password))->toBeTrue();
});

it('refuse le changement de mot de passe si le mot de passe actuel est faux', function () {
    $user = creerResponsable(['password' => Hash::make('ancien-mdp')]);

    actingAs($user)->from(route('profil.mot-de-passe'))->put(route('profil.mot-de-passe.update'), [
        'current_password' => 'pas-le-bon',
        'password' => 'nouveau-mdp',
        'password_confirmation' => 'nouveau-mdp',
    ])->assertSessionHasErrors('current_password');

    expect(Hash::check('ancien-mdp', $user->refresh()->password))->toBeTrue();
});
