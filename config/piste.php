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

];
