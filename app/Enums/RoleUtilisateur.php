<?php

namespace App\Enums;

/**
 * Rôle d'un utilisateur dans son entreprise.
 *
 * Deux rôles seulement, et c'est délibéré (voir brief §11) : deux rôles se
 * gèrent avec une colonne, sans package de permissions.
 *
 * Le responsable AJOUTE des droits (gestion d'équipe) sans en retirer : il
 * prospecte lui-même comme un agent. Ne jamais raisonner « responsable = pas
 * agent ».
 */
enum RoleUtilisateur: string
{
    case Responsable = 'responsable';
    case Agent = 'agent';

    /**
     * Libellé affiché à l'utilisateur.
     */
    public function libelle(): string
    {
        return match ($this) {
            self::Responsable => 'Responsable',
            self::Agent => 'Agent',
        };
    }

    /**
     * Le responsable voit et gère toute l'entreprise.
     */
    public function estResponsable(): bool
    {
        return $this === self::Responsable;
    }
}
