<?php

namespace App\Http\Requests;

/**
 * Modification d'un interlocuteur (brief §6).
 *
 * Mêmes règles que l'ajout. L'autorisation est dérivée de l'accès au contact
 * parent (InterlocuteurPolicy → ContactPolicy), portée par le contrôleur.
 */
class InterlocuteurUpdateRequest extends InterlocuteurStoreRequest
{
    //
}
