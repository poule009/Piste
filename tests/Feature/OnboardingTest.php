<?php

use App\Enums\ModeTravail;
use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

/*
|--------------------------------------------------------------------------
| La présentation (Phase 10 §2) — ouverture automatique à la première
| connexion, contenu accordé au mode de travail, re-consultation depuis le
| Profil sans effet de bord.
|
| Rappel de lecture : la factory crée par défaut des utilisateurs ÉTABLIS
| (onboarding_vu = true). L'état ->jamaisConnecte() est ce qui distingue les
| tests ci-dessous du reste de la suite.
|--------------------------------------------------------------------------
*/

it('ouvre la présentation à la première connexion, avant tout autre écran', function () {
    $neuf = User::factory()->jamaisConnecte()->create();

    actingAs($neuf)->get(route('ma-journee'))->assertRedirect(route('onboarding.index'));
});

it('détourne aussi les autres écrans, pas seulement l\'accueil', function () {
    $neuf = User::factory()->jamaisConnecte()->create();

    // Masquer un seul chemin ne sert à rien : l'utilisateur qui tape une URL, ou
    // que `intended()` renvoie ailleurs après connexion, doit aussi être pris.
    foreach (['contacts.index', 'profil', 'modeles.index'] as $route) {
        actingAs($neuf)->get(route($route))->assertRedirect(route('onboarding.index'));
    }
});

it('laisse passer la déconnexion sans avoir vu la présentation', function () {
    $neuf = User::factory()->jamaisConnecte()->create();

    actingAs($neuf)->post(route('deconnexion'))->assertRedirect(route('connexion'));
});

it('ne détourne plus rien une fois la présentation vue', function () {
    $etabli = User::factory()->create();

    actingAs($etabli)->get(route('ma-journee'))->assertOk();
});

it('exige d\'être connecté pour voir la présentation', function () {
    get(route('onboarding.index'))->assertRedirect(route('connexion'));
    post(route('onboarding.termine'))->assertRedirect(route('connexion'));
    get(route('onboarding.revoir'))->assertRedirect(route('connexion'));
});

it('affiche les cinq écrans en une seule page', function () {
    $neuf = User::factory()->jamaisConnecte()->create();

    actingAs($neuf)->get(route('onboarding.index'))
        ->assertOk()
        ->assertSee('Bienvenue dans Piste')
        ->assertSee('Ma journée')
        ->assertSee('Le bouton +')
        ->assertSee('Le compte-rendu')
        ->assertSee('Installer Piste');
});

/*
|--------------------------------------------------------------------------
| Fin de séquence (§2.3)
|--------------------------------------------------------------------------
*/

it('marque la présentation comme vue en arrivant au bout', function () {
    $neuf = User::factory()->jamaisConnecte()->create();

    actingAs($neuf)->post(route('onboarding.termine'))->assertRedirect(route('ma-journee'));

    expect($neuf->fresh()->onboarding_vu)->toBeTrue();
});

it('marque aussi la présentation comme vue quand on la passe', function () {
    // « Passer » et « Commencer » poussent le même formulaire : quelqu'un qui a
    // décidé de ne pas lire ne doit pas la revoir à chaque connexion.
    $neuf = User::factory()->jamaisConnecte()->create();

    actingAs($neuf)->post(route('onboarding.termine'));

    // Et l'écran suivant s'ouvre normalement, sans nouveau détour.
    actingAs($neuf->fresh())->get(route('ma-journee'))->assertOk();
});

it('rouvre la présentation depuis le Profil sans rien écrire', function () {
    $etabli = User::factory()->create();

    actingAs($etabli)->get(route('onboarding.revoir'))
        ->assertOk()
        ->assertSee('Bienvenue dans Piste');

    expect($etabli->fresh()->onboarding_vu)->toBeTrue();
});

it('ne repasse pas onboarding_vu à faux en re-consultant', function () {
    // Le cas qui compte vraiment : la re-consultation ne doit PAS être une
    // remise à zéro déguisée.
    $etabli = User::factory()->create();

    actingAs($etabli)->get(route('onboarding.revoir'))->assertOk();
    actingAs($etabli->fresh())->get(route('ma-journee'))->assertOk();
});

it('propose l\'entrée « Revoir la présentation » dans le Profil', function () {
    $etabli = User::factory()->create();

    actingAs($etabli)->get(route('profil'))
        ->assertOk()
        ->assertSee('Revoir la présentation')
        ->assertSee(route('onboarding.revoir'));
});

/*
|--------------------------------------------------------------------------
| Contenu accordé au mode de travail (§2.2)
|--------------------------------------------------------------------------
*/

it('ne parle ni de terrain, ni de carte, ni de GPS à un commercial au téléphone', function () {
    $telephone = User::factory()->jamaisConnecte()->mode(ModeTravail::Telephone)->create();

    $reponse = actingAs($telephone)->get(route('onboarding.index'))->assertOk();

    foreach (['terrain', 'carte', 'GPS', 'visite', 'tournée'] as $mot) {
        expect(mb_strtolower($reponse->getContent()))->not->toContain(mb_strtolower($mot));
    }
});

it('parle de visite et de terrain aux commerciaux qui se déplacent', function () {
    foreach ([ModeTravail::Terrain, ModeTravail::Mixte] as $mode) {
        $utilisateur = User::factory()->jamaisConnecte()->mode($mode)->create();

        actingAs($utilisateur)->get(route('onboarding.index'))
            ->assertOk()
            ->assertSee('terrain')
            ->assertSee('visite');
    }
});

it('montre les cinq écrans quel que soit le mode de travail', function () {
    // Le mode change les phrases, jamais le nombre d'écrans : un parcours
    // amputé pour certains serait une deuxième interface à maintenir.
    foreach (ModeTravail::cases() as $mode) {
        $utilisateur = User::factory()->jamaisConnecte()->mode($mode)->create();

        actingAs($utilisateur)->get(route('onboarding.index'))
            ->assertOk()
            ->assertSee('Le bouton +')
            ->assertSee('Installer Piste');
    }
});

/*
|--------------------------------------------------------------------------
| Instructions d'installation adaptées à la plateforme (§3.3)
|--------------------------------------------------------------------------
*/

it('affiche les étapes de Safari sur iPhone', function () {
    $neuf = User::factory()->jamaisConnecte()->create();

    actingAs($neuf)
        ->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_5 like Mac OS X) AppleWebKit/605.1.15 Version/17.5 Mobile Safari/604.1')
        ->get(route('onboarding.index'))
        ->assertOk()
        ->assertSee('Partager')
        ->assertSee('Sur l\'écran d\'accueil')
        ->assertDontSee('trois points');
});

it('affiche le menu de Chrome sur Android', function () {
    $neuf = User::factory()->jamaisConnecte()->create();

    actingAs($neuf)
        ->withHeader('User-Agent', 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 Chrome/126.0 Mobile Safari/537.36')
        ->get(route('onboarding.index'))
        ->assertOk()
        ->assertSee('Installer l\'application')
        ->assertSee('trois points')
        ->assertDontSee('Safari');
});

it('donne les deux marches à suivre quand la plateforme est indéterminée', function () {
    $neuf = User::factory()->jamaisConnecte()->create();

    actingAs($neuf)
        ->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/126.0 Safari/537.36')
        ->get(route('onboarding.index'))
        ->assertOk()
        ->assertSee('Sur Android')
        ->assertSee('Sur iPhone');
});

it('ne promet jamais le fonctionnement hors connexion', function () {
    // La PWA rend Piste installable, pas utilisable sans réseau (§3.2) : le
    // texte de l'écran d'installation ne doit pas laisser croire l'inverse.
    $neuf = User::factory()->jamaisConnecte()->create();

    $contenu = mb_strtolower(actingAs($neuf)->get(route('onboarding.index'))->getContent());

    expect($contenu)->not->toContain('hors ligne')
        ->and($contenu)->not->toContain('hors-ligne')
        ->and($contenu)->not->toContain('sans connexion')
        ->and($contenu)->toContain('besoin d\'une connexion');
});
