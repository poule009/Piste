<?php

namespace App\Services;

/**
 * =====================================================================
 *  LA DISTANCE À VOL D'OISEAU — ON TRIE, ON NE RÉSOUT PAS DE TRAJET
 * =====================================================================
 *
 * Point de vérité unique du calcul de distance (brief Phase 7 §4.4). Une seule
 * formule, sphérique (haversine), aucun service externe, aucune clé d'API.
 *
 * Ce qu'on NE fait pas, et qui n'est pas un oubli : aucun calcul d'itinéraire,
 * aucune optimisation de tournée, aucun problème du voyageur de commerce (§9).
 * Le commercial connaît sa ville mieux qu'un algorithme ; ce qu'il ne peut pas
 * faire de tête, c'est ordonner trente pharmacies par éloignement. C'est tout ce
 * que rend ce service.
 *
 * Le calcul vit en PHP, pas en SQL, et volontairement : les fonctions
 * trigonométriques ne sont pas garanties par SQLite (elles dépendent des options
 * de compilation), si bien qu'un ORDER BY haversine passerait en local et
 * échouerait ailleurs — ou l'inverse. À l'échelle d'un commercial — quelques
 * centaines de pharmacies au plus — trier en mémoire coûte moins qu'une
 * portabilité incertaine. Si un jour la volumétrie l'exigeait, la borne à
 * franchir serait celle d'un index géographique, pas d'un ORDER BY calculé.
 *
 * Un jumeau de ce calcul existe côté client — celui de Leaflet (`map.distance`),
 * la même formule sphérique — parce que la carte affiche une distance sans
 * repasser par le serveur. On ne réécrit donc pas la formule en JS : on utilise
 * celle que la bibliothèque de carte fournit déjà.
 */
class DistanceVolDOiseau
{
    /**
     * Rayon moyen de la Terre, en mètres. La sphère suffit : l'écart avec un
     * ellipsoïde est de l'ordre de 0,3 %, soit trois mètres sur un kilomètre —
     * invisible pour un tri par éloignement, et bien en deçà de la précision du
     * GPS d'un téléphone.
     */
    private const RAYON_TERRE_M = 6_371_000.0;

    /**
     * Distance en MÈTRES entre deux points, à vol d'oiseau.
     */
    public function entre(float $latA, float $lonA, float $latB, float $lonB): float
    {
        $phiA = deg2rad($latA);
        $phiB = deg2rad($latB);
        $deltaPhi = deg2rad($latB - $latA);
        $deltaLambda = deg2rad($lonB - $lonA);

        $a = sin($deltaPhi / 2) ** 2
            + cos($phiA) * cos($phiB) * sin($deltaLambda / 2) ** 2;

        // atan2 plutôt qu'asin : stable aux points antipodaux, là où l'argument
        // de l'arc sinus frôle 1 et où l'arrondi flottant peut le dépasser.
        return self::RAYON_TERRE_M * 2 * atan2(sqrt($a), sqrt(max(0.0, 1 - $a)));
    }

    /**
     * La distance telle qu'elle s'affiche : « 400 m », « 1,2 km ».
     *
     * Deux règles, pas trois. Sous le kilomètre, on arrondit à la dizaine de
     * mètres — le GPS d'un téléphone ne vaut pas mieux, et « 412 m » afficherait
     * une précision qui n'existe pas. Au-delà, un chiffre après la virgule, avec
     * la virgule française.
     *
     * Le plancher à 10 m évite le « 0 m » du commercial déjà sur le pas de la
     * porte, qui se lit comme une donnée manquante plutôt que comme « vous y
     * êtes ».
     *
     * Cette mise en forme est reproduite à l'identique dans le JS de la carte
     * (voir resources/js/carte.js) : la carte affiche une distance calculée sur
     * l'appareil, sans aller-retour serveur.
     */
    public static function lisible(float $metres): string
    {
        if ($metres < 1000) {
            return max(10, (int) round($metres / 10) * 10).' m';
        }

        return str_replace('.', ',', number_format($metres / 1000, 1, '.', '')).' km';
    }
}
