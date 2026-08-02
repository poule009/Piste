<?php

namespace App\Services;

/**
 * Le mot de passe provisoire, mécanisme posé en Phase 1 et RÉUTILISÉ tel quel
 * par la réinitialisation de l'espace responsable (Phase 8 §2.2).
 *
 * Extrait de [[App\Http\Controllers\EquipeController]] pour que les deux écrans
 * qui le proposent — « Mon équipe » côté terrain et la liste des agents côté
 * pilotage — génèrent exactement le même objet. Deux générateurs, c'est deux
 * alphabets qui divergent au premier ajustement.
 *
 * Format XXX-XXXX, sans les caractères que l'on confond en le dictant au
 * téléphone : 0/O, 1/l/I. Le mot de passe ne transite que par un flash de
 * session, lisible une seule fois — jamais stocké en clair ni journalisé.
 */
class MotDePasseProvisoire
{
    private const ALPHABET = 'abcdefghijkmnpqrstuvwxyz23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

    public function generer(): string
    {
        return $this->tirer(3).'-'.$this->tirer(4);
    }

    /**
     * random_int et non rand() : c'est un secret d'accès, même provisoire.
     */
    private function tirer(int $longueur): string
    {
        $taille = strlen(self::ALPHABET);

        return implode('', array_map(
            fn (): string => self::ALPHABET[random_int(0, $taille - 1)],
            range(1, $longueur),
        ));
    }
}
