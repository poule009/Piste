<?php

namespace App\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

/**
 * Global scope multi-tenant.
 *
 * Filtre automatiquement toutes les requêtes du modèle sur l'entreprise_id
 * de l'utilisateur connecté. C'est le garde-fou central du produit :
 * l'oubli d'un filtre entreprise est la faille la plus grave possible,
 * ce scope existe précisément pour rendre cet oubli impossible.
 *
 * Comportement défensif (voir Phase 0) :
 *  - Aucun utilisateur connecté (console, seeders, jobs, tests) → ne filtre pas.
 *  - Utilisateur connecté sans entreprise_id accessible → ne filtre pas
 *    plutôt que de lever une erreur (la Phase 1 traitera ce cas proprement).
 *  - Retirable explicitement via ->withoutGlobalScope(EntrepriseScope::class)
 *    pour les besoins d'administration.
 */
class EntrepriseScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $entrepriseId = static::entrepriseIdCourant();

        if ($entrepriseId === null) {
            return;
        }

        $builder->where(
            $model->qualifyColumn('entreprise_id'),
            $entrepriseId
        );
    }

    /**
     * Retourne l'entreprise_id de l'utilisateur connecté, ou null si
     * aucun filtrage ne doit s'appliquer (pas d'utilisateur, ou pas
     * d'entreprise_id accessible sur l'utilisateur).
     */
    public static function entrepriseIdCourant(): int|string|null
    {
        if (! Auth::hasUser() || ! Auth::check()) {
            return null;
        }

        $user = Auth::user();

        // Défensif : la colonne users.entreprise_id n'existe pas encore
        // en Phase 0. On lit l'attribut sans supposer sa présence.
        $entrepriseId = data_get($user, 'entreprise_id');

        return blank($entrepriseId) ? null : $entrepriseId;
    }
}
