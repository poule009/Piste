<?php

namespace App\Exceptions;

use App\Models\Contact;
use Illuminate\Support\Collection;
use RuntimeException;

/**
 * La désactivation d'un agent a été tentée sans destinataire pour toutes ses
 * fiches actives (Phase 8 §2.3, §6).
 *
 * Elle porte la liste des fiches NON COUVERTES, parce que le message d'erreur
 * doit les nommer : « il en reste trois » n'aide personne à finir le geste.
 */
class DesactivationIncomplete extends RuntimeException
{
    /**
     * @param  Collection<int, Contact>  $nonCouverts
     */
    public function __construct(public readonly Collection $nonCouverts)
    {
        parent::__construct(
            'Désactivation refusée : '.$nonCouverts->count().' fiche(s) sans destinataire.'
        );
    }

    /**
     * Les noms des fiches restées sans destinataire, pour le message affiché.
     *
     * @return array<int, string>
     */
    public function noms(): array
    {
        return $this->nonCouverts->pluck('nom')->all();
    }
}
