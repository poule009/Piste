<?php

namespace App\Enums;

/**
 * État de livraison d'un email envoyé (table emails_envoyes).
 *
 * En Phase 2, on ne fait que tracer l'état : aucun envoi réel, aucune gestion de
 * réessai (voir brief §5.6 et §10). L'envoi transactionnel viendra en Phase 6.
 */
enum EtatEmail: string
{
    case EnAttente = 'en_attente';
    case Envoye = 'envoye';
    case Echoue = 'echoue';

    /**
     * Libellé affiché à l'utilisateur.
     */
    public function libelle(): string
    {
        return match ($this) {
            self::EnAttente => 'En attente',
            self::Envoye => 'Envoyé',
            self::Echoue => 'Échoué',
        };
    }
}
