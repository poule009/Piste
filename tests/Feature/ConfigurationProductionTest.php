<?php

use App\Models\User;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Support\Facades\Log;

use function Pest\Laravel\artisan;
use function Pest\Laravel\from;

/*
|--------------------------------------------------------------------------
| CONFIGURATION DE PRODUCTION (Phase 10 §4.3 et §5.2)
|
| Ces tests ne peuvent pas lire le .env du serveur — ils tournent avec celui
| du développeur. Ils vérifient donc les deux choses qui sont, elles, dans le
| dépôt : que les DÉFAUTS sont sûrs quand une variable manque, et que la
| commande de contrôle sait reconnaître une production mal réglée.
|
| La vérification sur la vraie production se fait en une ligne, sur le
| serveur :  php artisan piste:controle-production
|--------------------------------------------------------------------------
*/

it('laisse le mode debug éteint quand la variable d\'environnement manque', function () {
    // Le DÉFAUT compte plus que la valeur du moment : une variable oubliée au
    // déploiement ne doit pas ouvrir les traces d'erreur au public. On lit donc
    // le fichier de configuration lui-même — la valeur calculée, elle, dépend
    // du .env de la machine qui lance les tests et ne prouverait rien.
    $source = (string) file_get_contents(config_path('app.php'));

    expect($source)->toMatch('/env\(\s*[\'"]APP_DEBUG[\'"]\s*,\s*false\s*\)/');
});

it('borne la rétention des journaux du canal de production', function () {
    // §5.2 : sans rétention, le fichier de log grossit jusqu'à remplir le
    // disque — et l'application s'arrête le jour où il le remplit.
    expect(config('logging.channels.daily.driver'))->toBe('daily')
        ->and(config('logging.channels.daily.days'))->toBeGreaterThan(0)
        ->and(config('logging.channels.daily.days'))->toBeLessThanOrEqual(30);
});

it('passe le contrôle de production dans l\'environnement de test', function () {
    artisan('piste:controle-production')->assertSuccessful();
});

it('signale une production dont le mode debug serait resté allumé', function () {
    // Le test qui donne sa valeur à la commande : si elle ne savait pas
    // échouer, la lancer ne prouverait rien.
    app()->detectEnvironment(fn () => 'production');
    config(['app.debug' => true]);

    artisan('piste:controle-production')->assertFailed();
});

it('signale une production dont les journaux ne tourneraient pas', function () {
    app()->detectEnvironment(fn () => 'production');
    config([
        'app.debug' => false,
        'app.url' => 'https://piste.example',
        'session.secure' => true,
        'logging.default' => 'single',   // fichier unique, sans rotation
    ]);

    artisan('piste:controle-production')->assertFailed();
});

/*
|--------------------------------------------------------------------------
| Rien de sensible dans les journaux (§4.3)
|--------------------------------------------------------------------------
*/

it('n\'écrit aucun mot de passe dans les journaux lors d\'une connexion ratée', function () {
    $journal = [];
    Log::listen(function ($message) use (&$journal) {
        $journal[] = $message->message.' '.json_encode($message->context);
    });

    $utilisateur = User::factory()->create();

    from(route('connexion'))->post(route('connexion.store'), [
        'email' => $utilisateur->email,
        'password' => 'MotDePasseTresReconnaissable123',
    ]);

    expect(implode("\n", $journal))->not->toContain('MotDePasseTresReconnaissable123');
});

it('exclut les mots de passe des données réaffichées après une erreur', function () {
    // `$dontFlash` du gestionnaire d'exceptions : sans lui, un mot de passe
    // saisi ressortirait dans la session, donc potentiellement dans le HTML de
    // la page suivante et dans les journaux qui capturent la session.
    $dontFlash = (new ReflectionClass(Handler::class))
        ->getDefaultProperties()['dontFlash'] ?? [];

    expect($dontFlash)->toContain('password')
        ->toContain('password_confirmation')
        ->toContain('current_password');
});

it('n\'écrit pas de donnée personnelle dans le relevé quotidien', function () {
    // La seule journalisation applicative du projet. Elle ne doit compter que
    // des relances, jamais nommer une pharmacie ni une personne.
    $journal = [];
    Log::listen(function ($message) use (&$journal) {
        $journal[] = json_encode($message->context, JSON_UNESCAPED_UNICODE);
    });

    artisan('piste:releve-relances')->assertSuccessful();

    $contexte = implode("\n", $journal);

    expect($contexte)->not->toContain('@')          // aucune adresse email
        ->and($contexte)->not->toContain('nom')
        ->and($contexte)->not->toContain('telephone');
});
