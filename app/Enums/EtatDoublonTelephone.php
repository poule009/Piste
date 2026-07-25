<?php

namespace App\Enums;

/**
 * Résultat de la recherche de doublon sur le TÉLÉPHONE d'une officine (§3.2).
 *
 * Le téléphone d'une officine bloque la création — mais de deux façons très
 * différentes selon À QUI appartient le contact déjà enregistré :
 *
 *  - Mien : c'est un de MES contacts. On me le dit, on me propose d'ouvrir sa
 *    fiche. Informatif, sans dramatiser.
 *  - Collegue : quelqu'un d'autre de l'entreprise le suit. Blocage sec, et
 *    AUCUNE information sur le contact existant (ni nom, ni zone, ni
 *    propriétaire) : la seule action est de voir son responsable (§7).
 */
enum EtatDoublonTelephone: string
{
    case Aucun = 'aucun';
    case Mien = 'mien';
    case Collegue = 'collegue';
}
