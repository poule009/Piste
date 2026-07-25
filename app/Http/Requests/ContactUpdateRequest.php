<?php

namespace App\Http\Requests;

/**
 * Modification d'un contact (brief §6).
 *
 * Mêmes règles que la création (elles ne divergent pas), d'où l'héritage. Le
 * statut reste hors requête : il n'est PAS modifiable dans cette phase (§3.4),
 * aucun écran ne le change, et surtout aucun sélecteur de statut n'existe. Le
 * propriétaire et l'entreprise restent également hors requête.
 *
 * L'autorisation (agent → ses contacts, responsable → son entreprise) est
 * portée par le contrôleur : il résout le contact via une requête scopée
 * (Contact::visiblePar) puis appelle la ContactPolicy — un identifiant hors
 * périmètre donne un 404 avant même d'arriver ici.
 */
class ContactUpdateRequest extends ContactStoreRequest
{
    //
}
