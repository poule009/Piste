<?php

namespace App\Services;

use App\Models\Contact;

/**
 * Une PAIRE signalée par [[DetectionDoublons]] — une suggestion, rien de plus
 * (Phase 8 §2.6).
 *
 * Volontairement pas un modèle ni une table : rien n'est stocké. Le signalement
 * se recalcule à chaque ouverture de l'écran, parce qu'une paire cesse d'en être
 * une dès qu'une fiche est renommée, déplacée ou supprimée. Une table de
 * doublons « en attente » se serait mise à mentir au premier de ces gestes.
 */
class DoublonPossible
{
    public function __construct(
        public readonly Contact $premier,
        public readonly Contact $second,
        public readonly float $proximite,
    ) {}

    /**
     * Clé stable d'une paire, indépendante de l'ordre — sert à ne pas proposer
     * deux fois la même paire, et à identifier la paire soumise à la fusion.
     */
    public function cle(): string
    {
        $ids = [$this->premier->id, $this->second->id];
        sort($ids);

        return implode('-', $ids);
    }
}
