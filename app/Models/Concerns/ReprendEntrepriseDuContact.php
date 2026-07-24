<?php

namespace App\Models\Concerns;

use App\Models\Contact;
use Illuminate\Database\Eloquent\Model;

/**
 * Reprend `entreprise_id` du CONTACT parent à la création (voir brief §3.7).
 *
 * À poser sur tout modèle enfant d'un contact (interlocuteur, interaction, tâche,
 * email envoyé) EN PLUS de [[AppartientAEntreprise]].
 *
 * Pourquoi : `entreprise_id` n'est jamais renseigné à la main. Le renseigner
 * ailleurs qu'à partir du parent ouvrirait la porte à l'incohérence — une
 * interaction rattachée à l'entreprise A sur un contact de l'entreprise B. La
 * valeur est donc TOUJOURS reprise du contact, ce qui prime sur le remplissage
 * par défaut d'AppartientAEntreprise (qui, lui, ne s'applique que si la colonne
 * est vide). La contrainte est aussi posée en base par une FK composite, mais on
 * l'empêche ici en amont pour ne jamais tenter une écriture qui violerait la FK.
 */
trait ReprendEntrepriseDuContact
{
    public static function bootReprendEntrepriseDuContact(): void
    {
        static::creating(function (Model $model): void {
            $contactId = $model->getAttribute('contact_id');

            if (blank($contactId)) {
                return;
            }

            $entrepriseId = Contact::withoutGlobalScopes()
                ->whereKey($contactId)
                ->value('entreprise_id');

            if ($entrepriseId !== null) {
                $model->setAttribute('entreprise_id', $entrepriseId);
            }
        });
    }
}
