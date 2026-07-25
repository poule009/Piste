<?php

namespace App\Enums;

use Illuminate\Support\Carbon;

/**
 * Durée d'une période d'essai (brief §3.3).
 *
 * Elle ne SERT qu'à calculer l'échéance de la tâche « Fin d'essai » : elle n'est
 * jamais stockée sur le contact, aucun compteur de jours n'existe. La fin d'essai
 * est une relance ordinaire à une date, comme les autres.
 */
enum DureeEssai: string
{
    case DeuxSemaines = '2_semaines';
    case UnMois = '1_mois';
    case DeuxMois = '2_mois';

    /**
     * Libellé affiché à l'utilisateur.
     */
    public function libelle(): string
    {
        return match ($this) {
            self::DeuxSemaines => '2 semaines',
            self::UnMois => '1 mois',
            self::DeuxMois => '2 mois',
        };
    }

    /**
     * Échéance de la relance de fin d'essai, à partir d'une date de départ (en
     * pratique aujourd'hui). Une DATE, sans heure : on relance ce jour-là.
     */
    public function echeanceDepuis(Carbon $depart): Carbon
    {
        return (match ($this) {
            self::DeuxSemaines => $depart->copy()->addWeeks(2),
            self::UnMois => $depart->copy()->addMonth(),
            self::DeuxMois => $depart->copy()->addMonths(2),
        })->startOfDay();
    }

    /**
     * Options prêtes à itérer dans un groupe de boutons.
     *
     * @return array<int, array{valeur: string, libelle: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $duree): array => ['valeur' => $duree->value, 'libelle' => $duree->libelle()],
            self::cases(),
        );
    }
}
