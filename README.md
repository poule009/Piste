# Piste

CRM de prospection commerciale, utilisé sur le terrain par des agents
commerciaux depuis leur téléphone.

- **Mobile-first strict** — largeur de référence 375px, aucun écran conçu en desktop.
- **Monolithique** — Laravel 12 + Blade + Alpine.js, pas d'API séparée ni de framework front.
- **Multi-tenant** — chaque entreprise cliente est isolée ; toutes les tables métier
  portent un `entreprise_id`, filtré automatiquement par un global scope Eloquent.

## Stack

Laravel 12 · PHP 8.3 (8.2 minimum) · Blade · Alpine.js 3 · Tailwind CSS v4 · MySQL (SQLite en local)
Hébergement : Hetzner via Laravel Forge.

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

Le point d'entrée `/` redirige vers `/test`, la page de démonstration du layout mobile
(header navy fixe, contenu défilant, bottom nav à 4 entrées, polices et couleurs du
design system, compteur Alpine).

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
