<?php

use App\Http\Middleware\ADejaVuLaPresentation;
use App\Http\Middleware\CompteActif;
use App\Http\Middleware\EstResponsable;
use App\Http\Middleware\PeutVoirLaCarte;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Alias des middlewares d'accès : le rôle réserve la gestion d'équipe au
        // responsable, le mode de travail réserve la carte à ceux qui se
        // déplacent (Phase 7 §2).
        $middleware->alias([
            'responsable' => EstResponsable::class,
            'carte' => PeutVoirLaCarte::class,
        ]);

        // Un compte désactivé (Phase 8 §2.3) ne doit pas survivre dans une
        // session déjà ouverte : le middleware la ferme au premier écran suivant.
        // Placé AVANT la présentation, pour qu'un compte fermé ne soit pas
        // d'abord dirigé vers /bienvenue.
        $middleware->appendToGroup('web', CompteActif::class);

        // La présentation s'ouvre avant tout autre écran à la première connexion
        // (Phase 10 §2.3) : le middleware est donc appliqué au groupe `web`
        // entier, et non route par route — une route ajoutée demain est couverte
        // sans qu'on ait à y penser. Il ne fait rien pour un visiteur non
        // authentifié.
        $middleware->appendToGroup('web', ADejaVuLaPresentation::class);

        // Les invités non authentifiés sont redirigés vers notre route francisée.
        $middleware->redirectGuestsTo(fn () => route('connexion'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Session expirée pendant l'envoi d'un formulaire (419) : on redirige
        // vers la connexion avec un message explicite, plutôt qu'une page brute.
        $exceptions->render(function (TokenMismatchException $e, Request $request) {
            return redirect()
                ->route('connexion')
                ->withInput($request->except('_token', 'password', 'password_confirmation', 'current_password'))
                ->with('status', 'Votre session a expiré. Reconnectez-vous puis renvoyez le formulaire.');
        });
    })->create();
