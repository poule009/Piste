/*
 | Service worker de Piste — INSTALLATION UNIQUEMENT.
 |
 | ⚠ CE FICHIER NE MET RIEN EN CACHE, ET C'EST VOULU (Phase 10 §3.2).
 |
 | La PWA rend Piste INSTALLABLE sur l'écran d'accueil ; elle ne la rend pas
 | UTILISABLE SANS RÉSEAU. Piste lit et écrit des données serveur à chaque
 | écran : un cache servirait des relances périmées et des fiches obsolètes,
 | c'est-à-dire pire que rien pour un commercial qui décide de sa journée
 | d'après ce qu'il voit. Sans connexion, l'utilisateur voit le traitement
 | d'erreur réseau standard du navigateur, comme partout ailleurs.
 |
 | ⚠ N'AJOUTEZ PAS de stratégie de cache « juste pour les assets », ni de
 |   synchronisation différée, ni de notification push (Phase 5 : aucun push).
 |   Ces trois ajouts sont explicitement hors périmètre.
 |
 | Pourquoi un gestionnaire `fetch` alors, s'il ne fait rien ? Parce que les
 | navigateurs Chromium exigent qu'un service worker en déclare un pour
 | considérer l'application installable. Il ne rappelle pas `respondWith()` :
 | la requête suit donc son cours normal, directement vers le réseau.
 */

// Prend la main sans attendre la fermeture des onglets ouverts : une version
// corrigée de l'application ne doit pas rester bloquée derrière un ancien
// worker.
self.addEventListener('install', () => self.skipWaiting());

self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));

// Volontairement vide : pas de respondWith, donc pas d'interception.
self.addEventListener('fetch', () => {});
