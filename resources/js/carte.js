/*
 | Piste — La carte (Phase 7)
 |
 | Point d'entrée SÉPARÉ de app.js, et volontairement : Leaflet et son plugin de
 | regroupement pèsent plus que tout le reste du JS de l'application réunis. Les
 | charger sur Ma journée, sur une fiche ou sur un compte-rendu ferait payer la
 | carte à des écrans qui ne la montrent pas — sur une connexion de terrain, ce
 | n'est pas un détail. Seule resources/views/carte/index.blade.php appelle cette
 | entrée.
 |
 | AUCUN CDN (§3) : Leaflet et le plugin de regroupement sont des dépendances npm
 | empaquetées par Vite et servies par l'application, comme les polices. La SEULE
 | ressource externe de tout Piste, ce sont les TUILES d'OpenStreetMap — on ne
 | peut pas héberger les fonds de carte du monde. D'où le traitement explicite de
 | leur indisponibilité plus bas : un message, jamais un écran gris.
 |
 | Ce fichier ne dessine aucune interface : il pilote la carte et ÉMET des
 | évènements sur window. Les panneaux (carte-info, bandeaux, écran d'échec) sont
 | du Blade piloté par Alpine, qui écoute ces évènements — même découpage qu'en
 | Phase 5, où les cartes de relance émettent vers les panneaux de Ma journée. Le
 | design system reste donc entièrement dans les vues.
 */

import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

import 'leaflet.markercluster';
// MarkerCluster.css seulement : il porte le positionnement et les animations de
// regroupement. MarkerCluster.Default.css n'est PAS importé — il habille les
// pastilles en vert/jaune/bleu, couleurs étrangères au design system. Le
// regroupement est habillé par iconeRegroupement() ci-dessous.
import 'leaflet.markercluster/dist/MarkerCluster.css';

/*
 | Les marqueurs et pastilles sont des divIcon — du HTML, pas des images. Deux
 | raisons : les couleurs viennent des jetons Tailwind du design system (Tailwind
 | scanne ce fichier, voir @source dans app.css), et il n'y a aucune image de
 | marqueur à héberger ni à faire pointer au bon chemin.
 |
 | Les classes sont écrites EN TOUTES LETTRES, jamais construites par
 | concaténation : une classe assemblée à l'exécution est invisible pour Tailwind,
 | qui ne la générerait pas — le marqueur sortirait alors transparent.
 */
const PASTILLE = 'block h-[26px] w-[26px] -rotate-45 rounded-[50%_50%_50%_0] border-2 border-white shadow-[0_2px_5px_rgba(0,0,0,.3)]';

const TONS = {
    rouge: `${PASTILLE} bg-rouge`,
    amber: `${PASTILLE} bg-amber`,
    vert: `${PASTILLE} bg-vert`,
    mort: `${PASTILLE} bg-creme-fonce`,
    neutre: `${PASTILLE} bg-taupe-clair`,
};

/**
 * La distance telle qu'elle s'affiche. Jumeau exact de
 * DistanceVolDOiseau::lisible() côté PHP — mêmes seuils, même arrondi à la
 * dizaine de mètres, même virgule française. Les deux doivent bouger ensemble.
 */
function distanceLisible(metres) {
    if (metres < 1000) {
        return `${Math.max(10, Math.round(metres / 10) * 10)} m`;
    }

    return `${(metres / 1000).toFixed(1).replace('.', ',')} km`;
}

function iconeMarqueur(ton) {
    return L.divIcon({
        html: `<span class="${TONS[ton] || TONS.neutre}"></span>`,
        className: '', // sinon Leaflet ajoute son propre fond blanc
        iconSize: [26, 26],
        iconAnchor: [13, 26], // la pointe du repère, pas son centre
    });
}

/**
 * La pastille d'un groupe : le NOMBRE de pharmacies regroupées (§4.2). Elle se
 * sépare au zoom — c'est le plugin qui s'en charge.
 */
function iconeRegroupement(groupe) {
    return L.divIcon({
        html: `<span class="flex h-[38px] w-[38px] items-center justify-center rounded-full border-2 border-white bg-navy font-mono text-[15px] font-semibold text-white shadow-[0_2px_6px_rgba(0,0,0,.35)]">${groupe.getChildCount()}</span>`,
        className: '',
        iconSize: [38, 38],
        iconAnchor: [19, 19],
    });
}

function iconeMoi() {
    return L.divIcon({
        html: '<span class="flex h-11 w-11 items-center justify-center rounded-full bg-[#2f6fe0]/20"><span class="block h-4 w-4 rounded-full border-[3px] border-white bg-[#2f6fe0] shadow-[0_1px_4px_rgba(0,0,0,.4)]"></span></span>',
        className: '',
        iconSize: [44, 44],
        iconAnchor: [22, 22],
    });
}

function emettre(nom, detail = {}) {
    window.dispatchEvent(new CustomEvent(nom, { detail }));
}

function demarrer(conteneur) {
    const carte = L.map(conteneur, {
        zoomControl: false, // la commande par défaut tomberait sous la ligne de contrôle
        attributionControl: true,

        // Vue de repli : Dakar. Elle n'est visible que dans un cas étroit — un
        // filtre sans résultat, sur un appareil qui n'a pas donné sa position —
        // puisque l'écran sans aucune pharmacie située ne rend pas de carte du
        // tout. Mieux vaut alors la ville du produit qu'un océan au zoom 2.
        center: [14.7167, -17.4677],
        zoom: 12,
    });

    /*
     | LES TUILES — la seule ressource externe de l'application (§3).
     |
     | Aucune commande Leaflet n'est ajoutée à la carte au-delà de l'attribution :
     | ni zoom, ni barre d'échelle, ni sélecteur de couches. Elles ne figurent pas
     | dans la maquette, et ce qui n'y figure pas n'est pas créé (§0). Le zoom se
     | fait à deux doigts, comme partout ailleurs sur un téléphone.
     |
     | L'attribution, elle, n'est pas décorative : la licence ODbL d'OpenStreetMap
     | l'exige, avec un lien vers ses conditions. C'est le prix — le seul — d'un
     | fond de carte libre.
     |
     | ⚠ À SURVEILLER, sans rien changer aujourd'hui (§3) : les tuiles publiques
     | d'OpenStreetMap sont gratuites mais soumises à des limites d'usage, pensées
     | pour un trafic modéré. À l'échelle actuelle — quelques commerciaux, quelques
     | dizaines d'écrans par jour — la question ne se pose pas. Si le nombre
     | d'utilisateurs croissait fortement, il faudrait passer à un fournisseur de
     | tuiles payant : c'est l'URL ci-dessous qui changerait, et rien d'autre.
     |
     | On ne déclare l'échec qu'après une fenêtre d'attente, et seulement si
     | AUCUNE tuile n'a jamais abouti : quelques `tileerror` en bord de vue sont
     | normaux et ne doivent pas remplacer une carte qui s'affiche par un message
     | d'erreur. C'est l'absence totale de fond de carte qu'on veut attraper, pas
     | un trou dans un coin.
     */
    let uneTuileChargee = false;
    let echecAnnonce = false;

    const tuiles = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    });

    tuiles.on('tileload', () => {
        uneTuileChargee = true;
    });

    const constaterEchec = () => {
        if (uneTuileChargee || echecAnnonce) {
            return;
        }

        echecAnnonce = true;
        emettre('carte-tuiles-hs');
    };

    tuiles.on('tileerror', () => {
        // Un premier échec ne prouve rien ; on laisse le temps aux autres tuiles
        // d'aboutir avant de trancher.
        window.setTimeout(constaterEchec, 6000);
    });

    tuiles.addTo(carte);

    // Hors ligne, l'échec est certain : inutile d'attendre six secondes pour le
    // dire. Les pharmacies, elles, sont déjà dans la page.
    if (navigator.onLine === false) {
        constaterEchec();
    }

    /*
     | LES MARQUEURS. Ils viennent de carte.donnees, filtrés côté serveur par rôle
     | et par les filtres actifs — le JS ne décide de rien quant à ce qui est
     | visible, il place ce qu'on lui donne.
     */
    const groupe = L.markerClusterGroup({
        iconCreateFunction: iconeRegroupement,
        showCoverageOnHover: false, // le polygone de survol n'a pas de sens au doigt
        maxClusterRadius: 45,
    });

    carte.addLayer(groupe);

    let moi = null;          // L.Marker de la position, ou null
    let position = null;     // L.LatLng de la position, ou null
    let marqueurs = [];      // [{ point, donnees }]

    // Un filtre de zone ou de statut est-il actif ? Le serveur le sait, il le dit
    // ici — le JS n'a pas à relire l'URL pour le déduire. Voir recadrer().
    const filtreActif = conteneur.dataset.filtre === '1';

    /**
     * Le cadrage d'ouverture, appelé aussi bien quand les marqueurs arrivent que
     * quand la position se connaît — les deux sont asynchrones et peuvent tomber
     * dans n'importe quel ordre. Une seule fonction décide, sinon le second
     * arrivé défait le travail du premier.
     *
     * Deux règles, tirées de deux paragraphes du brief qui pourraient sembler se
     * contredire :
     *
     *   - à l'ouverture, la carte se centre SUR LA POSITION, les pharmacies
     *     autour (§4.1) ;
     *   - après un filtrage, elle se recadre sur CE QUI RESTE AFFICHÉ (§4.8).
     *
     * Elles ne se contredisent pas, elles répondent à deux questions : sans
     * filtre, « qu'est-ce qu'il y a autour de moi ? » ; avec un filtre,
     * « où sont les signées ? », et la réponse peut être à l'autre bout de la
     * ville. La position reste incluse dans le cadrage filtré, pour garder le
     * repère de là où on se trouve.
     */
    function recadrer() {
        if (! filtreActif && position) {
            carte.setView(position, Math.max(carte.getZoom(), 14));

            return;
        }

        const points = marqueurs.map((m) => m.point);

        if (position) {
            points.push(position);
        }

        if (points.length === 0) {
            return;
        }

        if (points.length === 1) {
            carte.setView(points[0], 15);

            return;
        }

        carte.fitBounds(L.latLngBounds(points), { padding: [60, 90] });
    }

    /**
     * Écrit la position courante dans le lien vers « Autour de moi ».
     *
     * C'est le SEUL endroit d'où la position peut partir vers le serveur, et elle
     * n'y va que si l'utilisateur tape ce lien — pour trier, le temps d'une
     * requête, sans que rien n'en soit conservé (voir [[ProximiteController]]).
     *
     * L'URL est toujours reconstruite depuis celle rendue par le serveur, gardée
     * intacte dans l'attribut `data-carte-proximite` : recentrer plusieurs fois
     * ne doit pas empiler `&lat=…&lon=…` à chaque tour.
     */
    function majLienProximite() {
        if (! position) {
            return;
        }

        document.querySelectorAll('[data-carte-proximite]').forEach((lien) => {
            const base = lien.dataset.carteProximite;
            const separateur = base.indexOf('?') === -1 ? '?' : '&';

            lien.href = `${base}${separateur}lat=${position.lat}&lon=${position.lng}`;
        });
    }

    /** La carte-info d'une pharmacie (§4.3) : de quoi décider, pas de quoi tout lire. */
    function ouvrirCarteInfo(donnees, point) {
        emettre('carte-info', {
            ...donnees,
            // La distance est calculée SUR L'APPAREIL, avec la formule sphérique
            // de Leaflet — la même que DistanceVolDOiseau côté PHP. La position
            // ne part donc pas au serveur pour afficher ce nombre (§4.6).
            distance: position ? distanceLisible(carte.distance(position, point)) : null,
        });
    }

    fetch(conteneur.dataset.donnees, { headers: { Accept: 'application/json' } })
        .then((r) => (r.ok ? r.json() : Promise.reject(r)))
        .then((charge) => {
            marqueurs = charge.marqueurs.map((donnees) => {
                const point = L.latLng(donnees.lat, donnees.lon);

                const marqueur = L.marker(point, {
                    icon: iconeMarqueur(donnees.ton),
                    // Le nom au survol et pour les lecteurs d'écran : un marqueur
                    // sans texte n'est rien d'autre qu'une tache colorée.
                    title: donnees.nom,
                    alt: donnees.nom,
                    keyboard: true,
                });

                marqueur.on('click', () => ouvrirCarteInfo(donnees, point));
                groupe.addLayer(marqueur);

                return { point, donnees };
            });

            emettre('carte-total', { total: marqueurs.length });
            recadrer();
        })
        .catch(() => {
            // Les points n'ont pas pu être chargés : la carte reste utilisable,
            // et le compte des pharmacies rendu par le serveur reste à l'écran.
            emettre('carte-total', { total: null });
        });

    // Taper à côté referme la carte-info — le geste attendu, sans bouton dédié.
    carte.on('click', () => emettre('carte-fermer'));

    /*
     | LA POSITION DE L'UTILISATEUR (§4.6).
     |
     | Affichée, et utilisée pour les distances. JAMAIS enregistrée : elle ne
     | quitte cette fonction que pour être écrite dans le lien vers « Autour de
     | moi », où le serveur s'en sert le temps d'un tri sans rien en conserver.
     |
     | Le refus n'est pas un échec : la carte continue, sans point bleu ni
     | distances, et l'écran propose d'activer. On ne redemande jamais de soi-même
     | — c'est l'utilisateur qui reprend la main, par « Activer » ou par le bouton
     | de recentrage.
     |
     | `recentrer` distingue les deux appelants : le bouton de recentrage EXIGE de
     | revenir sur la position, filtre actif ou non — c'est un geste explicite. Le
     | démarrage, lui, laisse recadrer() trancher selon le filtre.
     */
    function situer(recentrer) {
        if (! ('geolocation' in navigator)) {
            emettre('carte-position', { active: false });

            return;
        }

        navigator.geolocation.getCurrentPosition(
            (resultat) => {
                position = L.latLng(resultat.coords.latitude, resultat.coords.longitude);

                if (moi) {
                    moi.setLatLng(position);
                } else {
                    moi = L.marker(position, {
                        icon: iconeMoi(),
                        interactive: false, // ce n'est pas une pharmacie : rien à taper
                        zIndexOffset: 1000,
                    }).addTo(carte);
                }

                majLienProximite();
                emettre('carte-position', { active: true });

                if (recentrer) {
                    carte.setView(position, Math.max(carte.getZoom(), 14));
                } else {
                    recadrer();
                }
            },
            () => emettre('carte-position', { active: false }),
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 },
        );
    }

    // À l'ouverture, on demande la position mais on n'impose pas le recentrage :
    // c'est recadrer() qui décide, selon qu'un filtre est actif ou non.
    situer(false);

    window.addEventListener('carte-localiser', () => situer(true));
}

document.querySelectorAll('[data-carte]').forEach(demarrer);
