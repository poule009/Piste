{{--
    Demande de position pour « Autour de moi ».

    L'écran de proximité n'embarque pas Leaflet : il n'a besoin que d'un point de
    départ. Une poignée de lignes suffit donc, sans rien charger de plus.

    La position ne fait qu'un aller : le navigateur la donne, on recharge la page
    avec, le serveur trie et l'oublie. Rien n'est mémorisé — ni ici, ni en
    session, ni en base (§4.6). Revenir sur cet écran par un autre chemin
    redemandera donc la position, et c'est le comportement voulu : une position
    qu'on retrouve sans l'avoir redonnée est une position stockée.

    La demande est DÉCLENCHÉE PAR UN TAP, jamais au chargement : une page qui
    redirige toute seule sur une réponse du GPS peut boucler si la localisation
    échoue à chaque fois. L'utilisateur garde la main, et un refus laisse la liste
    en place, classée par nom.
--}}
<script>
window.pisteLocaliser = function () {
    if (! ('geolocation' in navigator)) {
        return;
    }

    navigator.geolocation.getCurrentPosition(
        function (resultat) {
            var url = new URL(window.location.href);
            url.searchParams.set('lat', resultat.coords.latitude);
            url.searchParams.set('lon', resultat.coords.longitude);
            window.location.replace(url.toString());
        },
        function () {
            // Refus ou échec : on ne redemande pas, on ne montre pas d'erreur.
            // La liste alphabétique est déjà à l'écran et reste utilisable.
            window.dispatchEvent(new CustomEvent('carte-position', { detail: { active: false } }));
        },
        { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 },
    );
};
</script>
