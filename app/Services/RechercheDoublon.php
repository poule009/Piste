<?php

namespace App\Services;

use App\Enums\EtatDoublonTelephone;
use App\Models\Contact;
use App\Models\Interlocuteur;
use App\Models\User;

/**
 * =====================================================================
 *  EXCEPTION À LA RÈGLE D'ISOLATION PAR AGENT — À LIRE (brief §3.1)
 * =====================================================================
 *
 * Toute requête de liste, de recherche ou de lecture unitaire filtre sur le
 * PROPRIÉTAIRE (Contact::visiblePar) : un agent ne voit que ses contacts.
 *
 * CE SERVICE EST LA SEULE ET UNIQUE EXCEPTION. La détection de doublon interroge
 * DÉLIBÉRÉMENT toute l'entreprise, au-delà du périmètre de l'agent — c'est tout
 * l'intérêt : empêcher deux commerciaux de suivre la même officine sans le
 * savoir. Il utilise donc Contact::query() (scope entreprise global conservé),
 * JAMAIS ->visiblePar().
 *
 * Contrepartie stricte : quand le doublon appartient à un collègue, RIEN de ce
 * contact ne doit remonter — ni nom, ni zone, ni propriétaire (§7). Le type
 * ResultatDoublonTelephone garantit cela : il ne porte le contact que dans le
 * cas `Mien`.
 * =====================================================================
 */
class RechercheDoublon
{
    public function __construct(
        private readonly NormalisationTelephone $normalisation,
    ) {}

    /**
     * Cherche, dans TOUTE l'entreprise, un contact dont le téléphone d'officine
     * (normalisé) est identique à celui saisi.
     *
     * @param  int|null  $ignorerContactId  Contact à exclure de la recherche —
     *                                      en édition, un contact n'est jamais son propre doublon.
     */
    public function telephoneOfficine(
        ?string $telephoneBrut,
        User $utilisateur,
        ?int $ignorerContactId = null,
    ): ResultatDoublonTelephone {
        $normalise = $this->normalisation->normaliser($telephoneBrut);

        if ($normalise === null) {
            return new ResultatDoublonTelephone(EtatDoublonTelephone::Aucun);
        }

        // Contact::query() garde le scope entreprise (multi-tenant) mais
        // N'APPLIQUE PAS visiblePar() : recherche à l'échelle de l'entreprise.
        $existant = Contact::query()
            ->where('telephone_normalise', $normalise)
            ->when($ignorerContactId, fn ($query) => $query->whereKeyNot($ignorerContactId))
            ->first();

        if ($existant === null) {
            return new ResultatDoublonTelephone(EtatDoublonTelephone::Aucun);
        }

        // Le contact n'est porté par le résultat que s'il m'appartient.
        if ($existant->utilisateur_id === $utilisateur->id) {
            return new ResultatDoublonTelephone(EtatDoublonTelephone::Mien, $existant);
        }

        return new ResultatDoublonTelephone(EtatDoublonTelephone::Collegue);
    }

    /**
     * L'email d'un interlocuteur est-il déjà utilisé dans l'entreprise ?
     *
     * Simple avertissement (§3.2) : un pharmacien qui gère deux officines
     * réutilise la même adresse, c'est légitime. Ne bloque jamais. Comparaison
     * en minuscules (les emails sont stockés en minuscules par le modèle).
     *
     * @param  int|null  $ignorerInterlocuteurId  Interlocuteur à exclure — en
     *                                            édition, on n'avertit pas d'un doublon avec soi-même.
     */
    public function emailInterlocuteurExiste(
        ?string $email,
        ?int $ignorerInterlocuteurId = null,
    ): bool {
        if (blank($email)) {
            return false;
        }

        $emailNormalise = mb_strtolower(trim($email));

        return Interlocuteur::query()
            ->where('email', $emailNormalise)
            ->when($ignorerInterlocuteurId, fn ($query) => $query->whereKeyNot($ignorerInterlocuteurId))
            ->exists();
    }
}
