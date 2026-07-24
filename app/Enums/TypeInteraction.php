<?php

namespace App\Enums;

/**
 * Type d'une ligne du journal d'un contact (table interactions).
 *
 * Le journal est unique : visite, appel, email, changement de statut isolé et
 * note libre s'y écrivent tous (voir brief §3.2). Un historique reconstitué en
 * fusionnant plusieurs tables serait impaginable ; une table unique, c'est une
 * requête triée par date.
 *
 * Nuance importante (§3.4) : `ChangementStatut` n'est utilisé QUE lorsque le
 * statut est modifié seul depuis la fiche, sans compte-rendu. Un changement de
 * statut dans le cadre d'une visite ne produit pas de ligne à part : la visite
 * porte alors le statut résultant.
 */
enum TypeInteraction: string
{
    case Visite = 'visite';
    case Appel = 'appel';
    case Email = 'email';
    case ChangementStatut = 'changement_statut';
    case Note = 'note';

    /**
     * Libellé affiché à l'utilisateur.
     */
    public function libelle(): string
    {
        return match ($this) {
            self::Visite => 'Visite',
            self::Appel => 'Appel',
            self::Email => 'Email',
            self::ChangementStatut => 'Changement de statut',
            self::Note => 'Note',
        };
    }
}
