<?php

namespace App\Policies;

use App\Models\Interlocuteur;
use App\Models\User;

/**
 * Accès à un interlocuteur : entièrement DÉRIVÉ de l'accès au contact parent
 * (brief §3.1). On ne possède pas un interlocuteur « en propre » — on le gère
 * parce qu'on gère sa pharmacie.
 *
 * Toute décision est déléguée à ContactPolicy sur le contact parent : aucune
 * règle d'isolation n'est réécrite ici, il n'y a donc qu'un seul endroit à faire
 * évoluer.
 */
class InterlocuteurPolicy
{
    public function __construct(
        private readonly ContactPolicy $contacts,
    ) {}

    public function view(User $user, Interlocuteur $interlocuteur): bool
    {
        return $this->contacts->view($user, $interlocuteur->contact);
    }

    public function update(User $user, Interlocuteur $interlocuteur): bool
    {
        return $this->contacts->update($user, $interlocuteur->contact);
    }

    public function delete(User $user, Interlocuteur $interlocuteur): bool
    {
        return $this->contacts->delete($user, $interlocuteur->contact);
    }
}
