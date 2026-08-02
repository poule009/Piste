<?php

namespace App\Policies;

use App\Models\User;

/**
 * Ce qu'un responsable peut faire au COMPTE d'un membre de son équipe
 * (Phase 8 §2.2, §2.3).
 *
 * Doublure du middleware `responsable`, qui garde les routes : celui-ci vérifie
 * le rôle, la policy vérifie le rôle ET la personne visée. Le middleware ne sait
 * pas dire « pas celui-là ». Les deux ensemble donnent la règle complète.
 *
 * ⚠ Le premier argument est le responsable qui agit, le second le membre visé.
 * Deux User de suite : la confusion est facile et silencieuse.
 */
class AgentPolicy
{
    /**
     * Consulter la liste des agents et le tableau de bord de l'équipe.
     *
     * C'est ici que se joue le §2.1 : le classement par activité n'existe que
     * pour le responsable qui consulte SON tableau de bord. Un agent ne voit
     * jamais l'activité d'un collègue, ni sa propre position dans un classement.
     */
    public function viewAny(User $utilisateur): bool
    {
        return $utilisateur->estResponsable();
    }

    public function update(User $utilisateur, User $membre): bool
    {
        return $this->memeEquipe($utilisateur, $membre);
    }

    public function reinitialiserMotDePasse(User $utilisateur, User $membre): bool
    {
        return $this->memeEquipe($utilisateur, $membre);
    }

    /**
     * Désactiver un compte — trois refus en plus de la règle commune.
     *
     * SOI-MÊME : un responsable qui se désactive verrouille son entreprise. Plus
     * personne ne peut rouvrir un compte, puisque rouvrir demande un responsable
     * connecté. C'est irréversible depuis l'application.
     *
     * UN AUTRE RESPONSABLE : même raisonnement, à une personne près. Ce geste-là
     * relève d'une décision hors produit, pas d'un bouton dans une liste.
     *
     * UN COMPTE DÉJÀ FERMÉ : rien à faire, et redésactiver écraserait la date qui
     * dit depuis quand il l'est.
     */
    public function desactiver(User $utilisateur, User $membre): bool
    {
        if (! $this->memeEquipe($utilisateur, $membre)) {
            return false;
        }

        return $utilisateur->id !== $membre->id
            && ! $membre->estResponsable()
            && $membre->estActif();
    }

    /**
     * Règle commune : agir sur un compte suppose d'être responsable DE CETTE
     * entreprise-là. Le rôle dit « a le droit », l'entreprise dit « chez qui ».
     */
    private function memeEquipe(User $utilisateur, User $membre): bool
    {
        return $utilisateur->estResponsable()
            && $utilisateur->entreprise_id === $membre->entreprise_id;
    }
}
