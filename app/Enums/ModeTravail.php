<?php

namespace App\Enums;

/**
 * Canal de travail d'un commercial.
 *
 * Posé dès la Phase 1 mais sans effet fonctionnel, à une exception près :
 * `Telephone` masque l'onglet Carte de la barre de navigation (voir
 * [[bottom-nav]]). Les autres différences de comportement viendront plus tard.
 *
 * Mapping libellé ↔ valeur (figé, ne pas écrire les libellés en dur ailleurs) :
 *   Mixte     → « Terrain et téléphone »   (défaut)
 *   Terrain   → « Terrain uniquement »
 *   Telephone → « Téléphone uniquement »
 */
enum ModeTravail: string
{
    case Mixte = 'mixte';
    case Terrain = 'terrain';
    case Telephone = 'telephone';

    /**
     * Libellé affiché à l'utilisateur.
     */
    public function libelle(): string
    {
        return match ($this) {
            self::Mixte => 'Terrain et téléphone',
            self::Terrain => 'Terrain uniquement',
            self::Telephone => 'Téléphone uniquement',
        };
    }

    /**
     * L'onglet Carte est masqué pour les commerciaux exclusivement téléphone.
     */
    public function carteVisible(): bool
    {
        return $this !== self::Telephone;
    }

    /**
     * Options prêtes à itérer dans un groupe de boutons radio.
     *
     * @return array<int, array{valeur: string, libelle: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $mode): array => ['valeur' => $mode->value, 'libelle' => $mode->libelle()],
            self::cases(),
        );
    }
}
