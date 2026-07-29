<?php

namespace App\Enums;

/**
 * Le téléphone sur lequel Piste est ouvert, deviné à partir de l'agent
 * utilisateur — uniquement pour afficher les bonnes instructions d'installation
 * sur le dernier écran de la présentation (Phase 10 §3.3).
 *
 * DÉTECTION VOLONTAIREMENT GROSSIÈRE. L'agent utilisateur est déclaratif : il
 * se falsifie, il change à chaque version de navigateur, et aucune bibliothèque
 * ne le rend fiable. Ici l'enjeu est nul — au pire l'utilisateur lit les
 * instructions de l'autre plateforme — donc pas de dépendance, pas de table de
 * correspondance à maintenir.
 *
 * ⚠ NE PAS s'en servir pour autre chose. Aucune décision de sécurité, aucun
 *   accès à une donnée, aucune règle métier ne doit dépendre de cet enum.
 *
 * `Indeterminee` n'est pas un échec : c'est le cas d'un ordinateur de bureau ou
 * d'un navigateur inconnu, et il affiche les deux marches à suivre plutôt que
 * rien (§3.3).
 */
enum Plateforme: string
{
    case Ios = 'ios';
    case Android = 'android';
    case Indeterminee = 'indeterminee';

    /**
     * Devine la plateforme depuis l'en-tête User-Agent de la requête.
     */
    public static function depuisAgentUtilisateur(?string $agent): self
    {
        $agent = strtolower((string) $agent);

        if ($agent === '') {
            return self::Indeterminee;
        }

        // Android d'abord : certains navigateurs Android se déclarent « like
        // Mac OS X », ce qui les ferait passer pour iOS dans l'ordre inverse.
        if (str_contains($agent, 'android')) {
            return self::Android;
        }

        // iPadOS 13+ se présente comme un Mac ; « macintosh » seul ne suffit
        // donc pas à trancher et reste indéterminé, ce qui est le bon résultat
        // pour un vrai Mac de bureau.
        if (str_contains($agent, 'iphone') || str_contains($agent, 'ipad') || str_contains($agent, 'ipod')) {
            return self::Ios;
        }

        return self::Indeterminee;
    }
}
