<?php

namespace App\Http\Requests\Concerns;

use App\Enums\DureeEssai;
use App\Enums\ModeTravail;
use App\Enums\StatutContact;
use App\Enums\TypeInteraction;
use App\Rules\NumeroTelephone;
use Illuminate\Validation\Rule;

/**
 * Règles PARTAGÉES du compte-rendu (brief §6), pour que la création enchaînée
 * d'une pharmacie et le compte-rendu depuis une fiche valident exactement les
 * mêmes champs — un seul endroit à faire évoluer.
 *
 * Le type est FORCÉ côté serveur selon le mode de travail (§3.4) : un commercial
 * terrain ne peut enregistrer qu'une visite, un commercial téléphone qu'un appel,
 * quoi qu'un formulaire trafiqué envoie. Seul le mode mixte laisse le choix.
 */
trait ValideUnCompteRendu
{
    /**
     * @return array<string, mixed>
     */
    protected function reglesCompteRendu(): array
    {
        return [
            // Restreint à visite|appel : les autres types (email, note, changement
            // de statut) ne se saisissent pas via un compte-rendu.
            'type' => ['required', Rule::in([TypeInteraction::Visite->value, TypeInteraction::Appel->value])],

            // La note est le minimum d'un compte-rendu : sans elle, la ligne n'a
            // pas de sens (§7).
            'note' => ['required', 'string', 'min:1', 'max:4000'],

            // Date d'événement : jamais dans le futur (§3.9).
            'date_evenement' => ['required', 'date', 'before_or_equal:today'],

            'statut' => ['required', Rule::enum(StatutContact::class)],

            // Durée obligatoire SEULEMENT si le statut est « en essai » (§3.3),
            // ignorée sinon.
            'duree_essai' => [
                'nullable',
                Rule::requiredIf(fn (): bool => $this->input('statut') === StatutContact::EnEssai->value),
                Rule::enum(DureeEssai::class),
            ],

            // Interlocuteur EXISTANT choisi : l'appartenance au contact est
            // revérifiée à l'écriture (service), le contact n'étant pas toujours
            // connu ici (création enchaînée).
            'interlocuteur_id' => ['nullable', 'integer'],

            // Interlocuteur NOUVEAU : le nom est requis dès qu'un autre champ du
            // bloc est renseigné (§3.7) ; sinon le bloc entier est facultatif.
            'nouvel_interlocuteur' => ['nullable', 'array'],
            'nouvel_interlocuteur.nom' => [
                'nullable', 'string', 'min:2', 'max:120',
                'required_with:nouvel_interlocuteur.poste,nouvel_interlocuteur.telephone,nouvel_interlocuteur.email',
            ],
            'nouvel_interlocuteur.poste' => ['nullable', 'string', 'max:80'],
            'nouvel_interlocuteur.telephone' => ['nullable', 'string', 'max:30', new NumeroTelephone],
            'nouvel_interlocuteur.email' => ['nullable', 'email', 'max:190'],

            // Relance facultative ; si un motif est saisi, la date devient
            // obligatoire et ne peut pas être dans le passé (§6).
            'relance_date' => ['nullable', 'date', 'after_or_equal:today', 'required_with:relance_motif'],
            'relance_motif' => ['nullable', 'string', 'max:120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messagesCompteRendu(): array
    {
        return [
            'note.required' => 'Notez au moins un mot sur cet échange.',
            'duree_essai.required' => 'Indiquez la durée de l\'essai.',
            'date_evenement.before_or_equal' => 'La date ne peut pas être dans le futur.',
            'nouvel_interlocuteur.nom.required_with' => 'Indiquez le nom de la personne.',
            'relance_date.required_with' => 'Indiquez la date de la relance.',
            'relance_date.after_or_equal' => 'La relance ne peut pas être dans le passé.',
        ];
    }

    /**
     * Force le type selon le mode de travail et nettoie le bloc interlocuteur
     * avant validation. À appeler depuis prepareForValidation().
     */
    protected function preparerCompteRendu(): void
    {
        $mode = $this->user()?->mode_travail;

        if ($mode === ModeTravail::Terrain) {
            $this->merge(['type' => TypeInteraction::Visite->value]);
        } elseif ($mode === ModeTravail::Telephone) {
            $this->merge(['type' => TypeInteraction::Appel->value]);
        }

        // Un interlocuteur existant a été choisi : le bloc de création est ignoré,
        // pour qu'un champ resté rempli ne déclenche pas une création parasite.
        if (filled($this->input('interlocuteur_id'))) {
            $this->merge(['nouvel_interlocuteur' => null]);
        }
    }
}
