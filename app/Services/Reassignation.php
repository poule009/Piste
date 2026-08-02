<?php

namespace App\Services;

use App\Models\Contact;
use App\Models\Tache;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * =====================================================================
 *  POINT DE VÉRITÉ UNIQUE DE LA RÉASSIGNATION (Phase 8 §2.4)
 * =====================================================================
 *
 * Trois chemins mènent à une réassignation :
 *   1. la fiche d'un contact — un champ propriétaire, réservé au responsable ;
 *   2. la liste de contacts — une sélection multiple, par lot ;
 *   3. la désactivation d'un agent — le lot de tous ses contacts actifs (§2.3).
 *
 * Les trois passent par ICI. Ce n'est pas une élégance : réassigner n'est pas
 * « changer une colonne ». Trois choses doivent bouger ensemble, et une
 * quatrième doit surtout NE PAS bouger. Trois écritures de ce geste dans trois
 * contrôleurs, c'est trois occasions d'en oublier une.
 *
 * CE QUI BOUGE :
 *   - le propriétaire de la fiche ;
 *   - les relances OUVERTES de cette fiche, qui suivent le nouveau propriétaire.
 *     Une relance chez un agent qui n'a plus le contact ne s'affiche nulle part :
 *     ni dans Ma journée du nouveau (elle n'est pas à lui), ni utilement chez
 *     l'ancien (il ne peut plus rien pour cette fiche). Elle serait perdue.
 *
 * CE QUI NE BOUGE JAMAIS :
 *   - l'historique. `interactions.utilisateur_id` est l'auteur d'ORIGINE, figé
 *     depuis la Phase 2, quel que soit le nombre de réassignations ultérieures.
 *     Le déplacer réécrirait le passé et fausserait rétroactivement toute
 *     mesure d'activité.
 *   - les modèles d'email personnels (§2.3). Ils appartiennent à l'utilisateur,
 *     pas au contact : rien à transférer.
 * =====================================================================
 */
class Reassignation
{
    /**
     * Confie une fiche à un autre commercial, relances ouvertes comprises.
     *
     * Retourne true si la fiche a réellement changé de main. Confier un contact
     * à celui qui l'a déjà n'est pas une erreur — c'est un geste sans effet, et
     * on ne lève rien pour ça.
     */
    public function unContact(Contact $contact, User $destinataire): bool
    {
        $this->verifierLeDestinataire($contact, $destinataire);

        return DB::transaction(function () use ($contact, $destinataire): bool {
            $aChange = $contact->reassignerA($destinataire);

            // Hors du `if` : même si la fiche était déjà à lui, une relance
            // ouverte a pu rester chez un ancien propriétaire (fiche réassignée
            // avant que ce service n'existe, ou relance créée entre-temps). On
            // réaligne dans tous les cas.
            Tache::suivreLeProprietaire($contact, $destinataire);

            return $aChange;
        });
    }

    /**
     * Réassigne un lot de fiches à un même commercial (§2.4, et §2.3 pour la
     * désactivation groupée). Retourne le nombre de fiches ayant changé de main.
     *
     * TOUT le lot dans UNE transaction : un lot à moitié réassigné laisserait
     * une partie des contacts chez un agent qu'on est peut-être en train de
     * désactiver — exactement le « contact sans propriétaire actif » que le §2.3
     * interdit.
     *
     * @param  Collection<int, Contact>  $contacts
     */
    public function unLot(Collection $contacts, User $destinataire): int
    {
        return DB::transaction(function () use ($contacts, $destinataire): int {
            $deplaces = 0;

            foreach ($contacts as $contact) {
                $this->verifierLeDestinataire($contact, $destinataire);

                if ($contact->reassignerA($destinataire)) {
                    $deplaces++;
                }

                Tache::suivreLeProprietaire($contact, $destinataire);
            }

            return $deplaces;
        });
    }

    /**
     * Garde en profondeur, doublée de la validation des Form Requests (§5).
     *
     * La validation renvoie un 422 lisible à l'utilisateur ; celle-ci refuse
     * d'écrire quoi qu'il arrive. Les deux sont nécessaires : la première protège
     * l'utilisateur d'une erreur de saisie, la seconde protège les données d'un
     * appelant qui aurait sauté la première. Un contact confié à un compte
     * désactivé, ou d'une autre entreprise, est une fuite de données doublée
     * d'une fiche orpheline.
     */
    private function verifierLeDestinataire(Contact $contact, User $destinataire): void
    {
        if ($destinataire->entreprise_id !== $contact->entreprise_id) {
            throw new RuntimeException(
                "Réassignation refusée : le destinataire n'appartient pas à l'entreprise du contact."
            );
        }

        if ($destinataire->estDesactive()) {
            throw new RuntimeException(
                'Réassignation refusée : le destinataire est un compte désactivé.'
            );
        }
    }
}
