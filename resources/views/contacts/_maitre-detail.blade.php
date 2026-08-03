{{--
    ===================================================================
     LA SÉLECTION DU MAÎTRE-DÉTAIL (Phase 12 §2.4)
    ===================================================================

    Au-dessus du seuil, taper une carte de la liste charge la fiche dans le
    panneau de droite au lieu de quitter l'écran : la recherche, le filtre et la
    position de défilement restent en place pendant qu'on passe d'une fiche à
    l'autre.

    Le SEUIL EST LU À CHAQUE CLIC (`matchMedia`), jamais mémorisé : une fenêtre
    réduite en direct rend aussitôt aux cartes leur comportement de lien, sans
    recharger la page ni relire une préférence — il n'y en a pas (§2.1).

    DÉGRADATION. Sans JavaScript, ou avant qu'il ne s'exécute, chaque carte reste
    ce qu'elle est dans le HTML servi : un lien vers la fiche pleine page. Rien
    n'est perdu, l'écran est simplement moins confortable. C'est aussi pourquoi
    l'adresse affichée suit la sélection (`?selection=`) : rechargée, partagée ou
    reprise par le bouton Précédent, elle rend le même écran, le même contact
    ouvert — cette fois rendu par le serveur.

    L'ÉCHEC N'EFFACE RIEN : si le fragment ne vient pas (réseau coupé en
    tournée), on laisse le navigateur suivre le lien comme il l'aurait fait.
--}}
<script>
(function () {
    var liste = document.getElementById('liste-contacts');
    var panneau = document.querySelector('[data-detail-contact]');

    if (! liste || ! panneau) {
        return;
    }

    var large = window.matchMedia('(min-width: 900px)');
    var SELECTION = 'bureau:bg-amber-doux';

    function marquer(id) {
        liste.querySelectorAll('[data-contact]').forEach(function (carte) {
            carte.classList.toggle(SELECTION, carte.dataset.contact === String(id));
        });
    }

    /** L'adresse de la liste avec (ou sans) le contact ouvert. */
    function adresse(id) {
        var url = new URL(window.location.href);

        if (id === null) {
            url.searchParams.delete('selection');
        } else {
            url.searchParams.set('selection', id);
        }

        return url.pathname + (url.search === '?' ? '' : url.search);
    }

    /**
     * Remplace le contenu du panneau par la fiche demandée. `historique` est
     * faux quand on répond au bouton Précédent : l'entrée existe déjà.
     */
    function ouvrir(id, historique) {
        return fetch('{{ route('contacts.index') }}/' + id + '?fragment=detail', {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
        })
            .then(function (r) { return r.ok ? r.text() : Promise.reject(r); })
            .then(function (html) {
                panneau.innerHTML = html;
                marquer(id);
                panneau.scrollTop = 0;

                if (historique) {
                    window.history.pushState({ selection: id }, '', adresse(id));
                }
            });
    }

    liste.addEventListener('click', function (evenement) {
        if (! large.matches) {
            return; // sous le seuil : la carte est un lien, et le reste
        }

        var carte = evenement.target.closest('[data-contact]');
        if (! carte || evenement.metaKey || evenement.ctrlKey || evenement.shiftKey) {
            return; // « ouvrir dans un onglet » doit continuer de fonctionner
        }

        evenement.preventDefault();

        ouvrir(carte.dataset.contact, true).catch(function () {
            window.location.href = carte.href;
        });
    });

    // Bouton Précédent : on revient à la fiche (ou à l'état vide) que porte
    // l'adresse, sans recharger la liste.
    window.addEventListener('popstate', function () {
        var id = new URL(window.location.href).searchParams.get('selection');

        if (! id) {
            window.location.reload();

            return;
        }

        ouvrir(id, false).catch(function () { window.location.reload(); });
    });

    // Sélection rendue par le serveur (rechargement, lien partagé, retour d'un
    // enregistrement refusé) : la carte correspondante est marquée d'emblée.
    var initiale = new URL(window.location.href).searchParams.get('selection');
    if (initiale) {
        marquer(initiale);
    }
})();
</script>
