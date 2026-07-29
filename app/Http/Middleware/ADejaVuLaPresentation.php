<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ouvre la présentation à la toute première connexion, avant tout autre écran
 * (Phase 10 §2.3).
 *
 * POURQUOI UN MIDDLEWARE ET PAS UNE REDIRECTION DANS MaJourneeController :
 * parce qu'une redirection posée sur le seul écran d'accueil se contourne en
 * tapant n'importe quelle autre URL, et surtout parce que `redirect()->
 * intended()` ramène l'utilisateur là où il allait avant de se connecter — pas
 * nécessairement sur Ma journée. Ici, aucune porte d'entrée n'est oubliée.
 *
 * Trois familles de routes sont laissées passer, sans quoi l'utilisateur serait
 * enfermé :
 *  - la présentation elle-même (sinon : boucle de redirection) ;
 *  - la déconnexion (on doit toujours pouvoir sortir) ;
 *  - les requêtes qui n'attendent pas une page (JSON, appels de fond) : les
 *    rediriger vers du HTML ne produirait qu'une erreur de parsing.
 */
class ADejaVuLaPresentation
{
    /**
     * Routes atteignables sans avoir vu la présentation.
     *
     * @var list<string>
     */
    private const LIBRES = [
        'onboarding.index',
        'onboarding.termine',
        'onboarding.revoir',
        'deconnexion',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $utilisateur = $request->user();

        if ($utilisateur === null || $utilisateur->onboarding_vu) {
            return $next($request);
        }

        if (in_array($request->route()?->getName(), self::LIBRES, strict: true)) {
            return $next($request);
        }

        // Une requête de fond (fetch, vérification de doublon) suit son cours :
        // elle ne peut de toute façon rien afficher.
        if ($request->expectsJson() || ! $request->isMethod('GET')) {
            return $next($request);
        }

        return redirect()->route('onboarding.index');
    }
}
