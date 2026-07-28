<?php

namespace App\Http\Requests;

/**
 * Modification d'un modèle d'email (brief Phase 6 §6).
 *
 * Mêmes règles que la création. L'autorisation (le modèle appartient bien à
 * l'utilisateur connecté) est portée par le contrôleur, qui résout le modèle via
 * une requête déjà scopée puis vérifie ModeleEmailPolicy.
 */
class ModeleEmailUpdateRequest extends ModeleEmailStoreRequest
{
    //
}
