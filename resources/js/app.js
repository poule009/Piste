import './bootstrap';

import Alpine from 'alpinejs';

// Alpine est exposé sur window pour faciliter le débogage et l'ajout
// futur de composants/directives globaux.
window.Alpine = Alpine;

Alpine.start();

/*
 | Service worker — le seul rôle est de rendre Piste installable sur l'écran
 | d'accueil (Phase 10 §3.2). Il ne met rien en cache : voir public/sw.js.
 |
 | Aucune permission n'est demandée ici — ni notification, ni géolocalisation.
 | La position n'est lue que sur les écrans qui en ont besoin, au geste de
 | l'utilisateur (Phase 7).
 |
 | L'enregistrement échoue silencieusement en HTTP simple (hors localhost) :
 | c'est sans conséquence, l'application reste entièrement utilisable, elle
 | n'est simplement pas proposée à l'installation.
 */
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}
