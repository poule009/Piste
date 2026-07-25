<?php

namespace App\Enums;

/**
 * Statut commercial d'un contact (une pharmacie).
 *
 * Six statuts, et « à relancer » n'en est PAS un (voir brief §3.1) : le statut
 * décrit où en est le prospect commercialement ; une relance est une tâche avec
 * une échéance. Les deux vivent à des endroits séparés pour ne pas créer deux
 * sources de vérité qui divergent. Les badges « À relancer » / « En retard » se
 * calculent à partir des tâches ouvertes, jamais stockés ici.
 *
 * `EnEssai` (Phase 4, §3.2) s'insère entre `Interesse` et `Signe` : le produit
 * est installé et tourne chez le prospect pendant une période d'essai, là où
 * `Interesse` ne fait qu'exprimer une demande. La colonne `statut` étant un texte
 * (string 20), l'ajout ne demande AUCUNE migration de schéma.
 */
enum StatutContact: string
{
    case Nouveau = 'nouveau';
    case EnReflexion = 'en_reflexion';
    case Interesse = 'interesse';
    case EnEssai = 'en_essai';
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
            self::EnEssai => 'En essai',
            self::Signe => 'Signé',
            self::PasInteresse => 'Pas intéressé',
        };
    }
}
