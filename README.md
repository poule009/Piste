# Piste

CRM de prospection commerciale, utilisé sur le terrain par des agents
commerciaux depuis leur téléphone.

- **Mobile-first strict** — largeur de référence 375px, aucun écran conçu en desktop.
- **Monolithique** — Laravel 12 + Blade + Alpine.js, pas d'API séparée ni de framework front.
- **Multi-tenant** — chaque entreprise cliente est isolée ; toutes les tables métier
  portent un `entreprise_id`, filtré automatiquement par un global scope Eloquent.

## Stack

Laravel 12 · PHP 8.3 (8.2 minimum) · Blade · Alpine.js 3 · Tailwind CSS v4 · MySQL (SQLite en local)
Hébergement : Laravel Cloud.

## Installation locale

Prérequis : PHP ≥ 8.2, Composer, Node.js ≥ 20.

```bash
# 1. Dépendances PHP et JS
composer install
npm install

# 2. Configuration
cp .env.example .env
php artisan key:generate

# 3. Base de données (SQLite par défaut, zéro configuration)
#    Crée le fichier si absent puis applique les migrations.
php artisan migrate

# 4. Lancer le serveur + Vite
npm run dev          # dans un terminal : build des assets en watch
php artisan serve    # dans un autre : http://localhost:8000
```

> Alternative tout-en-un : `composer run dev` lance en parallèle le serveur PHP,
> le worker de queue et Vite.

Le point d'entrée `/` est **Ma journée**, l'écran d'accueil quotidien : les relances
dues, groupées en retards, rendez-vous et rappels.

## Mise en production

Avant de confier l'application à un utilisateur, et après chaque déploiement :

```bash
php artisan piste:controle-production
```

La commande est en lecture seule et sort en erreur si un réglage sensible cloche —
`APP_DEBUG` resté allumé, journaux sans rotation, application servie hors HTTPS. Elle
doit être lancée **sur le serveur** : elle lit l'environnement réel, pas celui du poste
de développement.

### Application installable (PWA)

Piste s'installe sur l'écran d'accueil du téléphone : manifeste
[`public/manifest.json`](public/manifest.json), icônes dans [`public/icones/`](public/icones/)
dérivées de [`public/piste-logo.svg`](public/piste-logo.svg), service worker
[`public/sw.js`](public/sw.js).

> **Installable ne veut pas dire utilisable hors réseau.** Le service worker ne met
> rien en cache, délibérément — voir son en-tête. Sans connexion, l'utilisateur voit
> l'erreur réseau standard du navigateur. Aucune notification push non plus.

Pour régénérer les icônes après une retouche du logo, rastériser le SVG aux tailles
180, 192 et 512 (plus une variante 512 à fond carré pour `purpose: maskable`).

### Journaux

Rotation quotidienne obligatoire en production (`LOG_CHANNEL=daily`), rétention bornée
par `LOG_DAILY_DAYS`, niveau `error` — le niveau `debug` écrirait chaque requête SQL,
donc des données de contacts, dans le journal. Voir le bloc production de
[`.env.example`](.env.example).

Il n'y a **pas** de journal d'activité métier : pour un utilisateur unique, les journaux
d'erreur Laravel suffisent.

### Sauvegardes

Sauvegarde quotidienne de MySQL, gérée par l'hébergeur (Laravel Cloud) — **rétention
réglée à 7 jours**. Aucun mécanisme de sauvegarde côté code : il n'y en a pas besoin,
et un second mécanisme serait un second endroit où se tromper.

## Design system

Configuré en CSS-first dans [`resources/css/app.css`](resources/css/app.css) via
la directive `@theme` de Tailwind v4 (pas de `tailwind.config.js` en v4).

- **Couleurs** : `navy`, `amber`, `vert`, `rouge` (+ nuances `-700/-500`, `-dark/-soft/-border`).
  Utilisables via `bg-navy`, `text-amber`, `border-vert-border`, etc.
- **Polices** : `font-title` (Overpass), `font-sans` (IBM Plex Sans), `font-mono` (IBM Plex Mono),
  chargées depuis Google Fonts.
- **Tactile** : `min-h-tactile` = 48px, hauteur minimale de tout élément touchable.
- **Rayons** : `rounded-md` = 12px, `rounded-lg` = 16px.

## Multi-tenant

- [`app/Models/Entreprise.php`](app/Models/Entreprise.php) — entreprise cliente, slug unique auto-généré, SoftDeletes.
- [`app/Scopes/EntrepriseScope.php`](app/Scopes/EntrepriseScope.php) — global scope qui filtre chaque requête
  sur l'`entreprise_id` de l'utilisateur connecté.
- [`app/Models/Concerns/AppartientAEntreprise.php`](app/Models/Concerns/AppartientAEntreprise.php) — trait à appliquer
  sur **tous** les modèles métier à venir : relation `entreprise()`, enregistrement du scope,
  remplissage automatique de `entreprise_id` à la création.

Comportement défensif : sans utilisateur connecté (console, seeders, jobs, tests) ou sans
`entreprise_id` accessible, le scope ne filtre rien plutôt que de lever une erreur.
L'authentification et la table `users` finale arrivent en Phase 1.
