{{--
    État Alpine PARTAGÉ du compte-rendu. Défini comme fonction globale pour servir
    deux hôtes : les pages dédiées (compte-rendu depuis une fiche, correction) via
    x-data="compteRenduData({...})", et la création de contact, dont le x-data plus
    large l'agrège par décomposition (spread).

    On ne stocke ici que ce qui pilote l'affichage : le type choisi, le statut (qui
    fait apparaître l'encart d'essai), la personne visée, la durée d'essai. Aucune
    valeur métier n'est calculée côté client — le serveur reste la seule autorité.
--}}
<script>
    function compteRenduData(config) {
        config = config || {};
        return {
            type: config.typeDefaut || 'visite',
            typeTouche: false,
            statut: config.statutDefaut || 'nouveau',
            interlocuteurChoix: (config.interlocuteurDefaut ?? '').toString(),
            dureeEssai: config.dureeEssaiDefaut || '',
        };
    }
</script>
