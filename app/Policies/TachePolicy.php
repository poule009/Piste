<?php

namespace App\Policies;

use App\Models\Tache;
use App\Models\User;

/**
 * Accès à une relance (brief Phase 5 §3.8).
 *
 * Une relance appartient à celui à qui elle INCOMBE, pas au propriétaire de la
 * pharmacie : c'est `utilisateur_id` de la tâche qui fait foi. Un agent n'agit
 * que sur les siennes ; un responsable peut agir sur celles de son entreprise
 * (il reste le seul à pouvoir dépanner un agent absent), même si Ma journée ne
 * lui montre jamais que les siennes.
 *
 * Comme pour ContactPolicy, un identifiant hors périmètre doit produire un 404,
 * jamais un 403 qui confirmerait l'existence : les contrôleurs résolvent donc la
 * relance via une requête DÉJÀ scopée (Tache::visiblePar + findOrFail). Cette
 * policy est la ceinture en plus des bretelles.
 *
 * Aucune méthode `delete` : une relance ne se supprime pas, elle se fait ou se
 * reporte.
 */
class TachePolicy
{
    public function view(User $user, Tache $tache): bool
    {
        return $this->luiIncombe($user, $tache);
    }

    /**
     * Couvre les deux gestes de l'écran : marquer faite et reporter.
     */
    public function update(User $user, Tache $tache): bool
    {
        return $this->luiIncombe($user, $tache);
    }

    /**
     * Règle commune : même entreprise, ET (responsable OU assigné).
     */
    private function luiIncombe(User $user, Tache $tache): bool
    {
        if ($tache->entreprise_id !== $user->entreprise_id) {
            return false;
        }

        return $user->estResponsable() || $tache->utilisateur_id === $user->id;
    }
}
