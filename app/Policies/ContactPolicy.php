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

    /**
     * Restaurer une fiche supprimée.
     *
     * Couvre les DEUX chemins, et il n'en faut pas un troisième : le bandeau
     * « Annuler » de la liste (Phase 3), où le propriétaire rattrape sa propre
     * suppression, et l'écran des contacts supprimés (Phase 8 §2.5), réservé au
     * responsable par le middleware de route. La règle est la même — même
     * entreprise, et responsable ou propriétaire ; c'est le point d'entrée qui
     * diffère, pas le droit.
     */
    public function restore(User $user, Contact $contact): bool
    {
        return $this->possede($user, $contact);
    }

    /**
     * Changer le propriétaire d'une fiche (Phase 8 §2.4).
     *
     * RÉSERVÉ AU RESPONSABLE, et c'est la différence avec toutes les méthodes
     * ci-dessus : un agent peut tout faire sur SES contacts — les lire, les
     * modifier, les supprimer — mais pas s'en défaire ni s'en attribuer.
     * Autrement, chacun réorganiserait le portefeuille de l'équipe, et le
     * cloisonnement entre agents ne voudrait plus rien dire.
     */
    public function reassigner(User $user, Contact $contact): bool
    {
        return $user->estResponsable() && $contact->entreprise_id === $user->entreprise_id;
    }

    /**
     * Fusionner deux fiches (Phase 8 §2.6). Même réserve que la réassignation :
     * la fusion fait disparaître une fiche de la liste de quelqu'un d'autre.
     *
     * À appeler sur les DEUX fiches de la paire, pas seulement la principale :
     * c'est l'absorbée qui est supprimée, et elle peut appartenir à un autre
     * agent — ce que le §6 autorise expressément.
     */
    public function fusionner(User $user, Contact $contact): bool
    {
        return $this->reassigner($user, $contact);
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
