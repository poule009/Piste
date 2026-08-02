<?php

namespace App\Services;

use App\Models\Contact;
use App\Models\Interaction;
use App\Models\Interlocuteur;
use App\Models\Tache;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * =====================================================================
 *  FUSIONNER DEUX FICHES — RIEN NE SE PERD (Phase 8 §2.6)
 * =====================================================================
 *
 * La fusion n'est JAMAIS déclenchée par la détection : le §2.6 et le §8 sont
 * formels, seul le responsable la confirme, fiche principale désignée
 * explicitement. Ce service n'est appelé qu'après ce choix.
 *
 * La règle qui gouverne tout le reste : ce qui a été observé sur le terrain
 * survit. Une fusion mal faite fait disparaître du travail — un compte-rendu de
 * visite, un nom d'interlocuteur, une relance prévue — et personne ne s'en
 * aperçoit avant d'en avoir besoin. D'où :
 *
 *   - les INTERACTIONS des deux fiches rejoignent le fil de la principale, mais
 *     celles qui viennent de l'absorbée sont MARQUÉES (`fusionne_depuis_contact_id`)
 *     et affichées comme telles. Conservé n'est pas mélangé.
 *   - les INTERLOCUTEURS des deux fiches sont réunis sur la principale — pas
 *     seulement ceux de celle qui absorbe. C'est souvent la fiche la plus maigre
 *     qui porte le bon numéro de portable.
 *   - les TÂCHES ouvertes des deux fiches sont conservées et rattachées à la
 *     principale.
 *   - la fiche absorbée passe en suppression DOUCE. Récupérable via l'écran des
 *     contacts supprimés (§2.5), parce qu'une fusion peut être une erreur.
 *
 * ⚠ ORDRE CRITIQUE : on déplace les enfants AVANT de supprimer l'absorbée.
 * Contact::deleting masque en cascade interlocuteurs, interactions et tâches
 * (Phase 3). Supprimer d'abord emporterait donc tout ce qu'on cherche à sauver,
 * puisque les enfants seraient encore rattachés à elle. Déplacés d'abord, ils ne
 * sont plus les siens et la cascade ne trouve rien.
 * =====================================================================
 */
class FusionDeContacts
{
    /**
     * Absorbe `$absorbee` dans `$principale`. Retourne le décompte de ce qui a
     * été repris, pour le message de confirmation.
     *
     * @return array{interactions: int, interlocuteurs: int, taches: int}
     */
    public function fusionner(Contact $principale, Contact $absorbee): array
    {
        $this->verifier($principale, $absorbee);

        return DB::transaction(function () use ($principale, $absorbee): array {
            // Les lignes déjà marquées par une fusion antérieure gardent leur
            // origine PREMIÈRE : si B a absorbé C hier et que A absorbe B
            // aujourd'hui, les lignes venues de C restent « fusionné depuis C ».
            // Les réécrire ferait dire à l'historique que la visite a eu lieu
            // chez B, ce qui est faux.
            $interactions = Interaction::query()
                ->where('contact_id', $absorbee->id)
                ->update([
                    'contact_id' => $principale->id,
                    'fusionne_depuis_contact_id' => DB::raw(
                        'coalesce(fusionne_depuis_contact_id, '.(int) $absorbee->id.')'
                    ),
                ]);

            $interlocuteurs = Interlocuteur::query()
                ->where('contact_id', $absorbee->id)
                ->update(['contact_id' => $principale->id]);

            // TOUTES les tâches, pas seulement les ouvertes : une relance faite
            // est une trace de travail sur cette cible réelle, et la cible réelle
            // est désormais la fiche principale. Leur `utilisateur_id` n'est pas
            // touché — la fusion ne réassigne rien (§6 : les deux fiches peuvent
            // appartenir à deux agents différents, c'est autorisé).
            $taches = Tache::query()
                ->where('contact_id', $absorbee->id)
                ->update(['contact_id' => $principale->id]);

            // L'absorbée est maintenant vide de ses enfants : la cascade de
            // Contact::deleting n'a plus rien à masquer.
            $absorbee->delete();

            return [
                'interactions' => $interactions,
                'interlocuteurs' => $interlocuteurs,
                'taches' => $taches,
            ];
        });
    }

    /**
     * Garde en profondeur, doublée de la validation du Form Request (§5).
     *
     * L'appartenance à la même entreprise est vérifiée ici ET par le global
     * scope qui a servi à résoudre les deux fiches. Fusionner à travers deux
     * entreprises mélangerait les données de deux clients — la faute la plus
     * grave que ce produit puisse commettre.
     */
    private function verifier(Contact $principale, Contact $absorbee): void
    {
        if ($principale->id === $absorbee->id) {
            throw new RuntimeException('Fusion refusée : une fiche ne s\'absorbe pas elle-même.');
        }

        if ($principale->entreprise_id !== $absorbee->entreprise_id) {
            throw new RuntimeException('Fusion refusée : les deux fiches doivent appartenir à la même entreprise.');
        }

        if ($principale->trashed() || $absorbee->trashed()) {
            throw new RuntimeException('Fusion refusée : une fiche supprimée se restaure avant de fusionner.');
        }
    }
}
