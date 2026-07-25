<?php

namespace App\Services;

/**
 * Unique point de vérité pour la normalisation d'un numéro de téléphone
 * (voir brief §3.3).
 *
 * Le numéro SAISI est toujours conservé tel quel pour l'affichage. Cette classe
 * ne produit QUE la forme de COMPARAISON, utilisée à deux endroits et à eux
 * seuls :
 *   - à l'écriture, pour remplir `telephone_normalise` (modèles Contact et
 *     Interlocuteur) ;
 *   - à la lecture, pour comparer un numéro saisi à ceux déjà enregistrés
 *     (service RechercheDoublon et règle de validation).
 *
 * Sans elle, « 77 123 45 67 », « +221 77 123 45 67 » et « 00221771234567 »
 * seraient trois numéros différents et la détection de doublon ne trouverait
 * presque rien.
 *
 * Fonction PURE et déterministe : aucune dépendance, testable en isolation.
 */
class NormalisationTelephone
{
    /**
     * Indicatif pays du Sénégal. Réduit à la forme locale quand il précède un
     * numéro national complet (9 chiffres) — jamais retiré d'un numéro local,
     * qui commence par 3 ou 7, jamais par 221.
     */
    private const INDICATIF_PAYS = '221';

    /**
     * Réduit un numéro à sa forme de comparaison : uniquement les chiffres, sans
     * espaces, points, tirets ni parenthèses, et sans préfixe international.
     *
     * Retourne null quand la valeur ne contient aucun chiffre (champ vide ou
     * ponctuation seule). Le SEUIL de six chiffres exigé à la saisie n'est PAS
     * appliqué ici : c'est une règle de validation, pas de normalisation — cette
     * méthode reste une simple mise en forme, indépendante de toute contrainte.
     */
    public function normaliser(?string $brut): ?string
    {
        if ($brut === null) {
            return null;
        }

        $chiffres = preg_replace('/\D+/', '', $brut) ?? '';

        if ($chiffres === '') {
            return null;
        }

        // Préfixe d'accès international « 00 » (ex. 00221…) → on le retire.
        if (str_starts_with($chiffres, '00')) {
            $chiffres = substr($chiffres, 2);
        }

        // Indicatif pays « 221 » présent (numéro plus long qu'un numéro local à
        // 9 chiffres) → on repasse à la forme locale, celle que l'agent tape le
        // plus souvent. Un numéro local (9 chiffres, commençant par 3 ou 7) n'est
        // jamais touché.
        if (str_starts_with($chiffres, self::INDICATIF_PAYS) && strlen($chiffres) > 9) {
            $chiffres = substr($chiffres, strlen(self::INDICATIF_PAYS));
        }

        return $chiffres === '' ? null : $chiffres;
    }

    /**
     * Nombre de chiffres significatifs après normalisation. Sert à la règle de
     * validation « au moins six chiffres » (§6), pour distinguer un champ vide
     * (0) d'un numéro trop court (1 à 5).
     */
    public function compteChiffres(?string $brut): int
    {
        return strlen($this->normaliser($brut) ?? '');
    }
}
