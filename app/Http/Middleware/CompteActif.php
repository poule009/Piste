<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ferme la porte derrière un compte désactivé (Phase 8 §2.3).
 *
 * =====================================================================
 *  POURQUOI UN MIDDLEWARE ET PAS SEULEMENT UN REFUS À LA CONNEXION
 * =====================================================================
 *
 * Refuser l'authentification ne suffit pas. Un agent désactivé pendant qu'il
 * travaille garde une session ouverte et parfaitement valide : il continuerait à
 * consulter — et à modifier — les fiches qu'on vient de confier à quelqu'un
 * d'autre, jusqu'à ce qu'il ferme son navigateur. La désactivation ne serait
 * effective qu'à sa prochaine visite, c'est-à-dire au pire moment.
 *
 * Appliqué au groupe `web` entier, comme [[ADejaVuLaPresentation]] : une route
 * ajoutée demain est couverte sans qu'on ait à y penser. Ne fait rien pour un
 * visiteur non authentifié — l'écran de connexion doit rester atteignable.
 *
 * La session est DÉTRUITE, pas seulement oubliée : `logout` seul laisserait
 * l'identifiant de session en vie et réutilisable.
 */
class CompteActif
{
    public function handle(Request $request, Closure $next): Response
    {
        $utilisateur = $request->user();

        if ($utilisateur !== null && $utilisateur->estDesactive()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('connexion')
                ->with('status', 'Votre compte a été désactivé. Rapprochez-vous de votre responsable.');
        }

        return $next($request);
    }
}
