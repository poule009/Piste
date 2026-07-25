<?php

namespace App\Services;

use App\Enums\EtatDoublonTelephone;
use App\Models\Contact;

/**
 * Résultat immuable d'une recherche de doublon sur le téléphone d'officine.
 *
 * Le contact existant n'est porté QUE dans le cas `Mien` : c'est la garantie,
 * au niveau du type, qu'aucun détail d'un contact de collègue ne peut fuiter
 * vers la vue ou le JSON de l'API (§7). Dans le cas `Collegue`, `$contact` est
 * null par construction.
 */
readonly class ResultatDoublonTelephone
{
    public function __construct(
        public EtatDoublonTelephone $etat,
        public ?Contact $contact = null,
    ) {}

    public function estMien(): bool
    {
        return $this->etat === EtatDoublonTelephone::Mien;
    }

    public function estCollegue(): bool
    {
        return $this->etat === EtatDoublonTelephone::Collegue;
    }

    /**
     * Un doublon a-t-il été trouvé, quel qu'en soit le propriétaire ? Sert au
     * blocage de l'enregistrement, commun aux deux cas.
     */
    public function existe(): bool
    {
        return $this->etat !== EtatDoublonTelephone::Aucun;
    }
}
