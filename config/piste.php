<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Délai de correction d'une interaction (brief §3.10)
    |--------------------------------------------------------------------------
    |
    | Une interaction reste MODIFIABLE pendant ce délai après sa création. Au-delà,
    | elle est figée : on ne réécrit plus le passé, on ajoute une correction datée
    | d'aujourd'hui. La valeur est ici pour être ajustable sans toucher au code.
    |
    */
    'delai_correction_heures' => 48,

    /*
    |--------------------------------------------------------------------------
    | Fenêtre d'activité du tableau de bord (Phase 8 §2.1)
    |--------------------------------------------------------------------------
    |
    | Le chiffre d'activité d'un agent — ses comptes-rendus créés — se lit sur
    | cette période glissante. En constante et non en dur : trente jours convient
    | à une prospection de pharmacies, une autre cadence commerciale voudra deux
    | semaines. Ce n'est PAS une courbe dans le temps (§8) : un seul chiffre, à
    | l'instant où l'écran est ouvert.
    |
    */
    'fenetre_activite_jours' => 30,

    /*
    |--------------------------------------------------------------------------
    | Signalement de doublons possibles (Phase 8 §2.6)
    |--------------------------------------------------------------------------
    |
    | Des seuils de SUGGESTION, jamais de décision : rien n'est fusionné sans
    | confirmation humaine. Les deux conditions se cumulent — nom proche ET zone
    | proche — parce que ni l'une ni l'autre ne suffit (deux « Pharmacie du
    | Marché » dans deux quartiers sont deux officines bien réelles).
    |
    | `plafond_contacts` borne le coût : la comparaison est quadratique à
    | l'intérieur d'un groupe de zone. Au-delà, l'écran affiche ce qu'il a pu
    | examiner plutôt que de faire attendre le responsable.
    |
    */
    'doublons' => [
        'seuil_nom' => 0.74,
        'seuil_zone' => 0.82,
        'plafond_contacts' => 2000,
    ],

];
