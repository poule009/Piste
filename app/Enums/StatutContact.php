<?php

namespace App\Enums;

/**
 * Statut commercial d'un contact (une pharmacie).
 *
 * Cinq statuts, et « à relancer » n'en est PAS un (voir brief §3.1) : le statut
 * décrit où en est le prospect commercialement ; une relance est une tâche avec
 * une échéance. Les deux vivent à des endroits séparés pour ne pas créer deux
 * sources de vérité qui divergent. Les badges « À relancer » / « En retard » se
 * calculent à partir des tâches ouvertes, jamais stockés ici.
 */
enum StatutContact: string
{
    case Nouveau = 'nouveau';
    case EnReflexion = 'en_reflexion';
    case Interesse = 'interesse';
    case Signe = 'signe';
    case PasInteresse = 'pas_interesse';

    /**
     * Libellé affiché à l'utilisateur. Aucune vue ne doit traduire la valeur
     * brute : elle passe toujours par ici.
     */
    public function libelle(): string
    {
        return match ($this) {
            self::Nouveau => 'Nouveau',
            self::EnReflexion => 'En réflexion',
            self::Interesse => 'Intéressé',
            self::Signe => 'Signé',
            self::PasInteresse => 'Pas intéressé',
        };
    }
}
