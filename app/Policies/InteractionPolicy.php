<?php

namespace App\Policies;

use App\Models\Interaction;
use App\Models\User;

/**
 * Accès à une interaction (brief §3.10), DÉRIVÉ du contact parent.
 *
 * On agit sur une ligne d'historique parce qu'on gère sa pharmacie : la lecture
 * et le point d'entrée « corriger » suivent l'accès au contact (délégué à
 * ContactPolicy). L'ÉDITION ajoute deux conditions propres à la Phase 4 :
 *   - la ligne est encore dans le délai de 48 h (au-delà, elle est figée : on
 *     corrige par ajout, jamais en réécrivant) ;
 *   - l'utilisateur en est l'AUTEUR, ou il est responsable de l'entreprise.
 *
 * Aucune méthode `delete` : une interaction ne se supprime jamais, ni dans le
 * délai ni après (§3.10). Une visite est une preuve de travail.
 */
class InteractionPolicy
{
    public function __construct(
        private readonly ContactPolicy $contacts,
    ) {}

    public function view(User $user, Interaction $interaction): bool
    {
        return $this->contacts->view($user, $interaction->contact);
    }

    /**
     * Édition en place : réservée au délai encore ouvert, à l'auteur ou au
     * responsable, et bien sûr limitée à un contact que l'utilisateur peut gérer.
     */
    public function update(User $user, Interaction $interaction): bool
    {
        if (! $this->contacts->update($user, $interaction->contact)) {
            return false;
        }

        if (! $interaction->estModifiable()) {
            return false;
        }

        return $user->estResponsable() || $interaction->utilisateur_id === $user->id;
    }
}
