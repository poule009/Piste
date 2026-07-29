<?php

use App\Models\User;
use Illuminate\Testing\TestResponse;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
|--------------------------------------------------------------------------
| PWA (Phase 10 §3) — l'application doit être INSTALLABLE, et rien de plus.
|
| Les deux moitiés de ce fichier comptent autant l'une que l'autre : la
| première vérifie que les pièces de l'installation sont là, la seconde qu'on
| n'a pas commencé à construire un mode hors-ligne ni des notifications, tous
| deux explicitement hors périmètre (§3.2 et §3.4).
|--------------------------------------------------------------------------
*/

/**
 * Les fichiers de public/ sont servis par le serveur web, pas par Laravel : les
 * requêtes de test ne les atteignent pas. On les lit donc sur le disque.
 */
function fichierPublic(string $chemin): string
{
    expect(file_exists(public_path($chemin)))->toBeTrue("Fichier PWA manquant : public/{$chemin}");

    return (string) file_get_contents(public_path($chemin));
}

it('publie un manifeste complet et bien formé', function () {
    $manifeste = json_decode(fichierPublic('manifest.json'), true, flags: JSON_THROW_ON_ERROR);

    expect($manifeste['short_name'])->toBe('Piste')
        ->and($manifeste['name'])->toContain('Piste')
        ->and($manifeste['display'])->toBe('standalone')   // plein écran, sans barre d'adresse
        ->and($manifeste['theme_color'])->toBe('#1C2B3A')  // navy
        ->and($manifeste['background_color'])->toBe('#F5F2EA') // crème
        ->and($manifeste['start_url'])->toBe('/');
});

it('déclare les tailles d\'icône exigées par les magasins d\'applications', function () {
    $manifeste = json_decode(fichierPublic('manifest.json'), true, flags: JSON_THROW_ON_ERROR);

    $tailles = array_column($manifeste['icons'], 'sizes');

    expect($tailles)->toContain('192x192')->toContain('512x512');

    // Une icône `maskable` en plus : sans elle, Android encadre l'icône dans un
    // rond blanc au lieu de la rogner lui-même.
    expect(array_column($manifeste['icons'], 'purpose'))->toContain('maskable');
});

it('livre les fichiers d\'icône réellement annoncés par le manifeste', function () {
    $manifeste = json_decode(fichierPublic('manifest.json'), true, flags: JSON_THROW_ON_ERROR);

    foreach ($manifeste['icons'] as $icone) {
        $chemin = public_path(ltrim($icone['src'], '/'));

        expect(file_exists($chemin))->toBeTrue("Icône déclarée mais absente : {$icone['src']}");

        [$largeur, $hauteur] = getimagesize($chemin);
        expect("{$largeur}x{$hauteur}")->toBe($icone['sizes']);
    }

    // L'icône iOS n'est pas dans le manifeste (iOS ne le lit pas) mais doit
    // exister : c'est elle qui s'affiche sur l'écran d'accueil d'un iPhone.
    [$largeur] = getimagesize(public_path('icones/icone-180.png'));
    expect($largeur)->toBe(180);
});

/**
 * Les déclarations d'installation attendues dans le <head> de n'importe quel
 * écran (partial layouts/_pwa).
 */
function assertDeclarationsPwa(TestResponse $reponse): void
{
    $reponse->assertOk()
        ->assertSee('rel="manifest"', escape: false)
        ->assertSee('/manifest.json', escape: false)
        ->assertSee('apple-touch-icon', escape: false)
        ->assertSee('apple-mobile-web-app-title', escape: false)
        ->assertSee('#1C2B3A', escape: false);   // theme-color navy
}

it('déclare le manifeste et l\'icône iOS sur un écran connecté', function () {
    assertDeclarationsPwa(actingAs(User::factory()->create())->get(route('ma-journee')));
});

it('déclare le manifeste et l\'icône iOS sur l\'écran de connexion', function () {
    // Layout `invite` : quelqu'un peut très bien installer Piste depuis l'écran
    // de connexion, avant même d'avoir un compte ouvert. L'icône et le nom
    // doivent déjà être les bons.
    assertDeclarationsPwa(get(route('connexion')));
});

/*
|--------------------------------------------------------------------------
| Ce que la PWA ne doit PAS faire (§3.2, §3.4)
|--------------------------------------------------------------------------
*/

/**
 * Le code d'un fichier JS, commentaires retirés.
 *
 * Sans ce dépouillement, les tests ci-dessous se déclencheraient sur les
 * en-têtes qui EXPLIQUENT pourquoi il n'y a ni cache ni notification — un test
 * qui échoue à cause d'une explication est un test qui pousse à effacer
 * l'explication.
 */
function codeSansCommentaires(string $chemin): string
{
    return (string) preg_replace(['#/\*.*?\*/#s', '#//[^\n]*#'], '', (string) file_get_contents($chemin));
}

it('n\'installe aucun cache dans le service worker', function () {
    // Ce test est là pour échouer le jour où quelqu'un ajoutera « juste un
    // petit cache d'assets » : Piste lit des données serveur à chaque écran,
    // un cache servirait des relances périmées.
    fichierPublic('sw.js');
    $sw = codeSansCommentaires(public_path('sw.js'));

    foreach (['caches.open', 'caches.match', 'addAll', 'cache.put', 'CacheStorage'] as $interdit) {
        expect($sw)->not->toContain($interdit);
    }

    // Un gestionnaire `fetch` doit en revanche exister : les navigateurs
    // Chromium l'exigent pour proposer l'installation. Il n'intercepte rien,
    // donc pas de respondWith — la requête part au réseau comme d'habitude.
    expect($sw)->toContain("addEventListener('fetch'")
        ->and($sw)->not->toContain('respondWith');
});

it('ne demande aucune permission de notification', function () {
    // Décision de la Phase 5, reconduite ici (§3.4) : aucun rappel poussé.
    // Ma journée EST le rappel.
    foreach ([public_path('sw.js'), resource_path('js/app.js')] as $fichier) {
        $code = codeSansCommentaires($fichier);

        expect($code)->not->toContain('Notification')
            ->and($code)->not->toContain('pushManager')
            ->and($code)->not->toContain('showNotification');
    }
});

it('ne déclare aucune page de repli hors-ligne dans le manifeste', function () {
    $manifeste = json_decode(fichierPublic('manifest.json'), true, flags: JSON_THROW_ON_ERROR);

    // `display` standalone ne change rien au besoin de réseau : sans connexion,
    // l'utilisateur voit l'erreur réseau standard du navigateur (§3.2).
    expect($manifeste)->not->toHaveKey('offline_enabled')
        ->and($manifeste)->not->toHaveKey('serviceworker');
});
