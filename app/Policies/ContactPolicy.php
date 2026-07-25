<?php

namespace App\Policies;

use App\Models\Contact;
use App\Models\User;

/**
 * Accès à un contact selon le rôle (brief §3.1) : un agent n'agit que sur ses
 * propres contacts, un responsable sur tous ceux de son entreprise.
 *
 * Complète — sans le remplacer — le double garde-fou des requêtes :
 *   1. le global scope entreprise (multi-tenant) ;
 *   2. la portée explicite Contact::visiblePar (isolation par agent).
 *
 * Un identifiant hors périmètre doit produire un 404, jamais un 403 (§5) : les
 * contrôleurs résolvent donc le contact via une requête DÉJÀ scopée
 * (visiblePar + findOrFail), si bien qu'un contact interdit n'atteint même pas
 * cette policy. Cette policy reste la ceinture en plus des bretelles.
 */
class ContactPolicy
{
    public function view(User $user, Contact $contact): bool
    {
        return $this->possede($user, $contact);
    }

    public function update(User $user, Contact $contact): bool
    {
        return $this->possede($user, $contact);
    }

    public function delete(User $user, Contact $contact): bool
    {
        return $this->possede($user, $contact);
    }

    public function restore(User $user, Contact $contact): bool
    {
        return $this->possede($user, $contact);
    }

    /**
     * Règle commune : même entreprise, ET (responsable OU propriétaire).
     */
    private function possede(User $user, Contact $contact): bool
    {
        if ($contact->entreprise_id !== $user->entreprise_id) {
            return false;
        }

        return $user->estResponsable() || $contact->utilisateur_id === $user->id;
    }
}
