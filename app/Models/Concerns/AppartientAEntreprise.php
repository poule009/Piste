<?php

namespace App\Models\Concerns;

use App\Models\Entreprise;
use App\Scopes\EntrepriseScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Trait à appliquer sur TOUS les modèles métier des phases suivantes
 * (contacts, visites, etc.). Il assure l'isolation multi-tenant :
 *
 *  1. Déclare la relation entreprise() (belongsTo).
 *  2. Enregistre le global scope EntrepriseScope au boot du modèle, qui
 *     filtre automatiquement les requêtes sur l'entreprise de l'utilisateur
 *     connecté — aucune requête applicative n'a besoin d'écrire
 *     ->where('entreprise_id', ...) à la main.
 *  3. Remplit automatiquement entreprise_id à la création, depuis
 *     l'entreprise de l'utilisateur connecté.
 *
 * Prérequis pour le modèle qui l'utilise : disposer d'une colonne
 * entreprise_id (à ajouter dans sa propre migration).
 *
 * Voir [[EntrepriseScope]] pour le détail du comportement défensif quand
 * aucun utilisateur n'est connecté.
 */
trait AppartientAEntreprise
{
    public static function bootAppartientAEntreprise(): void
    {
        static::addGlobalScope(new EntrepriseScope);

        static::creating(function (Model $model): void {
            if (blank($model->getAttribute('entreprise_id'))) {
                $entrepriseId = EntrepriseScope::entrepriseIdCourant();

                if ($entrepriseId !== null) {
                    $model->setAttribute('entreprise_id', $entrepriseId);
                }
            }
        });
    }

    public function entreprise(): BelongsTo
    {
        return $this->belongsTo(Entreprise::class);
    }
}
