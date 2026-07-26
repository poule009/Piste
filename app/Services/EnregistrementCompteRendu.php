<?php

namespace App\Services;

use App\Enums\DureeEssai;
use App\Enums\StatutContact;
use App\Models\Contact;
use App\Models\Interaction;
use App\Models\Tache;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * =====================================================================
 *  POINT DE VÉRITÉ UNIQUE DU COMPTE-RENDU (brief §3.1, §4)
 * =====================================================================
 *
 * À partir d'un compte-rendu VALIDÉ, écrit dans UNE SEULE transaction tout ce
 * qu'il implique :
 *   - l'interlocuteur nouveau, s'il y en a un ;
 *   - l'interaction (la ligne d'historique), avec son auteur d'origine ;
 *   - la mise à jour du statut du contact, si le statut a bougé (§3.8) ;
 *   - la tâche « Fin d'essai » quand le statut passe à `en_essai` (§3.3) ;
 *   - la relance « quand je repasse », si une date a été saisie (§6) ;
 *   - la CLÔTURE de la relance d'origine, quand le compte-rendu a été ouvert
 *     depuis « Fait, avec un mot » (Phase 5 §3.4).
 *
 * Appelé par les DEUX points d'entrée (création enchaînée d'une pharmacie et
 * compte-rendu depuis une fiche existante), pour qu'il n'existe qu'un seul
 * endroit où cette logique vit. L'atomicité est la garantie clé : si l'écriture
 * de la tâche échoue, l'interaction n'est pas enregistrée non plus (§7).
 */
class EnregistrementCompteRendu
{
    /**
     * @param  array<string, mixed>  $donnees  Données déjà validées d'un compte-rendu.
     * @param  Tache|null  $relance  Relance à clore, déjà résolue et autorisée par
     *                               l'appelant. La clôture a lieu DANS la même
     *                               transaction que l'interaction : tant que le
     *                               compte-rendu n'est pas enregistré, la relance
     *                               reste ouverte et réapparaît dans Ma journée
     *                               (Phase 5 §3.4, §7).
     */
    public function enregistrer(Contact $contact, User $auteur, array $donnees, ?Tache $relance = null): Interaction
    {
        return DB::transaction(function () use ($contact, $auteur, $donnees, $relance): Interaction {
            $interlocuteurId = $this->resoudreInterlocuteur($contact, $donnees);

            $statut = StatutContact::from($donnees['statut']);

            // Le statut n'est porté par la ligne que s'il CHANGE réellement (§3.8) :
            // choisir la valeur déjà en place ne crée pas de « changement ».
            $aChange = $contact->statut !== $statut;

            $interaction = $contact->interactions()->make([
                'interlocuteur_id' => $interlocuteurId,
                'type' => $donnees['type'],
                'note' => $donnees['note'],
                'statut_resultant' => $aChange ? $statut : null,
                'date_evenement' => $this->dateEvenement($donnees['date_evenement']),
            ]);
            // Auteur d'ORIGINE, jamais assignable en masse (§3.6).
            $interaction->utilisateur_id = $auteur->id;
            $interaction->save();

            if ($aChange) {
                $contact->refleterStatut($statut);
            }

            if ($statut === StatutContact::EnEssai && filled($donnees['duree_essai'] ?? null)) {
                $this->creerTacheFinEssai($contact, $interaction, DureeEssai::from($donnees['duree_essai']));
            }

            if (filled($donnees['relance_date'] ?? null)) {
                $this->creerRelance($contact, $interaction, $donnees);
            }

            // « Fait, avec un mot » : la relance d'origine est close ICI, et pas
            // avant. Idempotent — une relance déjà close n'est pas re-close.
            $relance?->marquerFaite();

            return $interaction;
        });
    }

    /**
     * Détermine l'interlocuteur visé, ou null si le compte-rendu n'en vise aucun
     * (cas normal, §3.7).
     *
     *  - `interlocuteur_id` fourni : il DOIT appartenir au contact (§6). La
     *    recherche est scopée sur la relation ; un identifiant étranger (formulaire
     *    trafiqué) lève une erreur de validation plutôt que de rattacher la ligne
     *    à la personne d'un autre.
     *  - sinon, un interlocuteur nouveau est créé dès que son nom est renseigné.
     */
    private function resoudreInterlocuteur(Contact $contact, array $donnees): ?int
    {
        if (filled($donnees['interlocuteur_id'] ?? null)) {
            $interlocuteur = $contact->interlocuteurs()
                ->whereKey($donnees['interlocuteur_id'])
                ->first();

            if ($interlocuteur === null) {
                throw ValidationException::withMessages([
                    'interlocuteur_id' => 'Cette personne n\'appartient pas à cette pharmacie.',
                ]);
            }

            return $interlocuteur->id;
        }

        $nouveau = $donnees['nouvel_interlocuteur'] ?? [];

        if (filled($nouveau['nom'] ?? null)) {
            // create() sur la relation fixe contact_id et entreprise_id (repris du
            // contact par le trait) ; téléphone et email sont normalisés par le
            // modèle Interlocuteur à l'écriture.
            return $contact->interlocuteurs()->create([
                'nom' => $nouveau['nom'],
                'poste' => $nouveau['poste'] ?? null,
                'telephone' => $nouveau['telephone'] ?? null,
                'email' => $nouveau['email'] ?? null,
            ])->id;
        }

        return null;
    }

    /**
     * Date d'ÉVÉNEMENT de la ligne (§3.9). Le formulaire fournit une date seule,
     * pré-remplie à aujourd'hui et modifiable pour saisir une visite oubliée.
     *
     *  - aujourd'hui → l'instant présent, pour un horodatage fin dans le fil ;
     *  - un jour passé → ce jour-là, à l'heure courante, afin que l'ordre au sein
     *    de la journée reste stable.
     *
     * La validation garantit déjà que la date n'est pas dans le futur.
     */
    private function dateEvenement(string $date): Carbon
    {
        $jour = Carbon::parse($date);

        return $jour->isToday() ? Carbon::now() : $jour->setTimeFrom(Carbon::now());
    }

    /**
     * Tâche automatique de fin d'essai (§3.3). Échéance = aujourd'hui + durée
     * choisie. AUCUN compteur de jours, aucune date de fin stockée sur le contact :
     * une relance ordinaire, à une date, rattachée au contact et à l'interaction.
     */
    private function creerTacheFinEssai(Contact $contact, Interaction $interaction, DureeEssai $duree): void
    {
        $tache = $contact->taches()->make([
            'interaction_id' => $interaction->id,
            'libelle' => 'Fin d\'essai — faire le point',
            'echeance' => $duree->echeanceDepuis(Carbon::today()),
        ]);
        // La relance incombe au PROPRIÉTAIRE du contact (jamais assignable en masse).
        $tache->utilisateur_id = $contact->utilisateur_id;
        $tache->save();
    }

    /**
     * Relance « quand je repasse » (§6). Le motif alimente le libellé ; à défaut,
     * un libellé neutre, car une relance a toujours besoin d'un intitulé.
     */
    private function creerRelance(Contact $contact, Interaction $interaction, array $donnees): void
    {
        $tache = $contact->taches()->make([
            'interaction_id' => $interaction->id,
            'libelle' => filled($donnees['relance_motif'] ?? null) ? $donnees['relance_motif'] : 'Repasser',
            'echeance' => Carbon::parse($donnees['relance_date'])->startOfDay(),
        ]);
        $tache->utilisateur_id = $contact->utilisateur_id;
        $tache->save();
    }
}
