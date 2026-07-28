<?php

use App\Services\DistanceVolDOiseau;

/*
|--------------------------------------------------------------------------
| La formule de distance (Phase 7 §4.4).
|
| Une seule formule dans toute l'application, et c'est ici qu'on vérifie qu'elle
| dit vrai — pas dans un test d'écran, où une erreur de calcul se cacherait
| derrière un ordre qui « a l'air bon ».
|
| Les distances de référence viennent de coordonnées réelles de Dakar, la ville
| du produit ; la tolérance (0,5 %) est celle du modèle sphérique face à la
| réalité de l'ellipsoïde, très en deçà de la précision d'un GPS de téléphone.
|--------------------------------------------------------------------------
*/

function distances(): DistanceVolDOiseau
{
    return new DistanceVolDOiseau;
}

it('mesure zéro entre un point et lui-même', function () {
    expect(distances()->entre(14.7167, -17.4677, 14.7167, -17.4677))->toBe(0.0);
});

it('mesure un degré de latitude à environ 111 km', function () {
    // Un degré de méridien vaut ~111,2 km partout sur le globe : c'est le
    // contrôle qui attrape une confusion degrés/radians ou un mauvais rayon.
    expect(distances()->entre(14.0, -17.0, 15.0, -17.0))
        ->toBeGreaterThan(111_000)
        ->toBeLessThan(111_400);
});

it('mesure la distance entre deux quartiers de Dakar', function () {
    // Mermoz → Almadies. Les deux composantes se vérifient à la main : 0,0416°
    // de latitude ≈ 4,62 km, et 0,0453° de longitude à cette latitude
    // ≈ 4,88 km — soit une hypoténuse d'environ 6,7 km.
    $metres = distances()->entre(14.7028, -17.4750, 14.7444, -17.5203);

    expect($metres)->toEqualWithDelta(6_718, 40);
});

it('est symétrique : l\'ordre des deux points ne change rien', function () {
    $aller = distances()->entre(14.7028, -17.4750, 14.7444, -17.5203);
    $retour = distances()->entre(14.7444, -17.5203, 14.7028, -17.4750);

    expect(round($aller, 6))->toBe(round($retour, 6));
});

it('reste finie aux antipodes, là où l\'arc sinus dérape', function () {
    // Le cas qui justifie atan2 plutôt qu'asin : l'argument frôle 1 et l'arrondi
    // flottant peut le dépasser, ce qui rendrait NAN.
    $metres = distances()->entre(0.0, 0.0, 0.0, 180.0);

    expect(is_nan($metres))->toBeFalse()
        ->and($metres)->toBeGreaterThan(20_000_000);
});

it('franchit l\'antiméridien sans faire le tour de la Terre', function () {
    // Deux points séparés de 2° de longitude, de part et d'autre de la ligne de
    // changement de date. Une soustraction naïve des longitudes donnerait 358°.
    expect(distances()->entre(0.0, 179.0, 0.0, -179.0))->toBeLessThan(230_000);
});

/*
|--------------------------------------------------------------------------
| La mise en forme. Elle a un jumeau en JS (resources/js/carte.js) : les deux
| doivent dire la même chose de la même distance.
|--------------------------------------------------------------------------
*/

it('affiche les courtes distances en mètres, arrondies à la dizaine', function () {
    // La dizaine de mètres est la précision d'un GPS de téléphone : « 412 m »
    // afficherait une exactitude qui n'existe pas.
    expect(DistanceVolDOiseau::lisible(412.0))->toBe('410 m')
        ->and(DistanceVolDOiseau::lisible(404.0))->toBe('400 m')
        ->and(DistanceVolDOiseau::lisible(999.0))->toBe('1000 m');
});

it('ne descend jamais sous 10 m', function () {
    // « 0 m » se lit comme une donnée manquante, pas comme « vous y êtes ».
    expect(DistanceVolDOiseau::lisible(0.0))->toBe('10 m')
        ->and(DistanceVolDOiseau::lisible(3.0))->toBe('10 m');
});

it('affiche les longues distances en kilomètres, avec la virgule française', function () {
    expect(DistanceVolDOiseau::lisible(1000.0))->toBe('1,0 km')
        ->and(DistanceVolDOiseau::lisible(1240.0))->toBe('1,2 km')
        ->and(DistanceVolDOiseau::lisible(5149.0))->toBe('5,1 km')
        ->and(DistanceVolDOiseau::lisible(12_000.0))->toBe('12,0 km');
});
