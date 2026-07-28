<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Réserve la carte aux modes de travail `terrain` et `mixte` (brief Phase 7 §2).
 *
 * Le commercial exclusivement au téléphone ne se déplace pas : une carte de ses
 * pharmacies et un tri par éloignement ne lui servent à rien. L'onglet est donc
 * absent de sa barre de navigation depuis la Phase 1 — et ce middleware ferme la
 * porte que le masquage laissait entrouverte, celle de l'URL tapée à la main.
 * Masquer un lien n'a jamais protégé une route.
 *
 * 404 et non 403, contrairement à [[EstResponsable]], et la nuance a un sens :
 * un agent qui atteint /equipe se voit refuser un droit qui EXISTE et qu'il
 * pourrait un jour recevoir, d'où le 403. Pour un utilisateur en mode téléphone,
 * la carte n'est pas un droit manquant, c'est un écran qui n'appartient pas à sa
 * version du produit — mieux vaut dire « il n'y a rien ici » que « c'est
 * interdit », qui laisserait croire à une hiérarchie entre commerciaux.
 *
 * Le remède, si l'écran lui manque, n'est pas une permission : c'est de changer
 * son mode de travail depuis son profil, qu'il peut faire seul.
 */
class PeutVoirLaCarte
{
    public function handle(Request $request, Closure $next): Response
    {
        $utilisateur = $request->user();

        // Le repli « visible » reprend EXACTEMENT celui de [[bottom-nav]] : les
        // deux doivent trancher pareil, sans quoi l'onglet s'afficherait pour
        // mener à un 404. La colonne est NOT NULL avec une valeur par défaut, ce
        // repli ne sert donc qu'à garantir cet accord.
        abort_unless($utilisateur !== null && ($utilisateur->mode_travail?->carteVisible() ?? true), 404);

        return $next($request);
    }
}
