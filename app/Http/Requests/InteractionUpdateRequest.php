<?php

namespace App\Http\Requests;

use App\Enums\ModeTravail;
use App\Enums\StatutContact;
use App\Enums\TypeInteraction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Édition d'une interaction dans le délai de 48 h (brief §3.10).
 *
 * Édition complète mais BORNÉE aux champs de la ligne : note, type, interlocuteur,
 * statut résultant, date d'événement. La durée d'essai et la relance ne se
 * ré-éditent pas ici — elles ont produit des tâches propres à leur création.
 *
 * L'autorisation réelle (délai encore ouvert, auteur ou responsable) est portée
 * par InteractionPolicy, vérifiée dans le contrôleur.
 */
class InteractionUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Type forcé selon le mode de travail (§3.4), comme à la création.
        $mode = $this->user()?->mode_travail;

        if ($mode === ModeTravail::Terrain) {
            $this->merge(['type' => TypeInteraction::Visite->value]);
        } elseif ($mode === ModeTravail::Telephone) {
            $this->merge(['type' => TypeInteraction::Appel->value]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in([TypeInteraction::Visite->value, TypeInteraction::Appel->value])],
            'note' => ['required', 'string', 'min:1', 'max:4000'],
            'date_evenement' => ['required', 'date', 'before_or_equal:today'],
            'statut' => ['required', Rule::enum(StatutContact::class)],
            'interlocuteur_id' => ['nullable', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'note.required' => 'Notez au moins un mot sur cet échange.',
            'date_evenement.before_or_equal' => 'La date ne peut pas être dans le futur.',
        ];
    }
}
