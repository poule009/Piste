{{--
    Défilement infini, sans bouton ni package (§5). Générique : observe toute
    sentinelle [data-sentinelle] à l'intérieur d'un conteneur [data-liste-infinie],
    récupère la page suivante (fragment de lignes) et l'ajoute à la suite.

    Dégradation : si le JS ne s'exécute pas, la première page reste lisible ; le
    reste n'est simplement pas chargé — aucune erreur, aucune donnée perdue.
--}}
<script>
(function () {
    document.querySelectorAll('[data-liste-infinie]').forEach(function (liste) {
        var chargement = false;

        var io = new IntersectionObserver(function (entrees) {
            entrees.forEach(function (entree) {
                if (!entree.isIntersecting || chargement) {
                    return;
                }

                var sentinelle = entree.target;
                var url = sentinelle.dataset.url;
                if (!url) {
                    return;
                }

                chargement = true;
                io.unobserve(sentinelle);

                fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(function (r) { return r.ok ? r.text() : Promise.reject(); })
                    .then(function (html) {
                        var tmp = document.createElement('div');
                        tmp.innerHTML = html;
                        sentinelle.remove();
                        while (tmp.firstElementChild) {
                            liste.appendChild(tmp.firstElementChild);
                        }
                        var suivante = liste.querySelector('[data-sentinelle]');
                        if (suivante) {
                            io.observe(suivante);
                        }
                    })
                    .catch(function () { /* échec silencieux */ })
                    .finally(function () { chargement = false; });
            });
        }, { rootMargin: '400px' });

        var initiale = liste.querySelector('[data-sentinelle]');
        if (initiale) {
            io.observe(initiale);
        }
    });
})();
</script>
