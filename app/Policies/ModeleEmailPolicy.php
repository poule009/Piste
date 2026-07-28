<?php

namespace App\Policies;

use App\Models\ModeleEmail;
use App\Models\User;

/**
 * Accès à un modèle d'email (brief Phase 6 §3.3).
 *
 * Règle unique et volontairement plus stricte que partout ailleurs : on n'accède
 * qu'à SES PROPRES modèles. Pas de dérogation pour le responsable, contrairement
 * à ContactPolicy et TachePolicy — un modèle personnel est une plume, pas une
 * donnée de suivi commercial ; le responsable n'a aucune raison de lire ni de
 * modifier les brouillons de son équipe. Les modèles partagés d'entreprise sont
 * un cas RÉSERVÉ, non construit dans cette phase (§9) : un modèle sans
 * propriétaire n'appartient donc à personne et n'est atteignable par personne.
 *
 * Comme ailleurs, un identifiant hors périmètre doit produire un 404, jamais un
 * 403 qui confirmerait l'existence (§7) : le contrôleur résout le modèle via une
 * requête DÉJÀ scopée (appartenantA + findOrFail), si bien qu'un modèle interdit
 * n'atteint même pas cette policy. Elle reste la ceinture en plus des bretelles.
 */
class ModeleEmailPolicy
{
    public function view(User $user, ModeleEmail $modele): bool
    {
        return $this->luiAppartient($user, $modele);
    }

    public function update(User $user, ModeleEmail $modele): bool
    {
        return $this->luiAppartient($user, $modele);
    }

    public function delete(User $user, ModeleEmail $modele): bool
    {
        return $this->luiAppartient($user, $modele);
    }

    /**
     * Même entreprise ET propriétaire. Le contrôle d'entreprise reste utile bien
     * que `utilisateur_id` soit déjà unique au niveau global : il ferme la porte
     * au cas où deux entreprises viendraient à partager un identifiant après une
     * migration de données.
     */
    private function luiAppartient(User $user, ModeleEmail $modele): bool
    {
        if ($modele->entreprise_id !== $user->entreprise_id) {
            return false;
        }

        return $modele->utilisateur_id === $user->id;
    }
}
