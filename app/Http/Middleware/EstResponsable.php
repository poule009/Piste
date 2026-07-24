<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Réserve une route au responsable de l'entreprise.
 *
 * ⚠ Ce middleware vérifie le RÔLE, pas l'entreprise. Il ne remplace jamais le
 * filtre d'entreprise (global scope + scopeDeLEntreprise sur User). Les deux
 * sont nécessaires : le rôle dit « a le droit de gérer une équipe », le filtre
 * d'entreprise dit « laquelle ». Voir brief §9.
 *
 * Un agent qui atteint une route responsable reçoit un 403 (page francisée).
 */
class EstResponsable
{
    public function handle(Request $request, Closure $next): Response
    {
        $utilisateur = $request->user();

        abort_unless($utilisateur !== null && $utilisateur->estResponsable(), 403);

        return $next($request);
    }
}
