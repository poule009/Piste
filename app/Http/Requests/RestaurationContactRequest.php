<?php

namespace App\Http\Requests;

use App\Rules\AgentActifDeLEntreprise;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Restauration d'une fiche supprimée (Phase 8 §2.5, §5).
 *
 * Le destinataire est REQUIS, alors que l'écran le pré-remplit avec l'ancien
 * propriétaire. Ce n'est pas une redondance : le pré-remplissage saute
 * précisément quand l'ancien propriétaire a quitté l'entreprise — son compte est
 * désactivé, il n'est plus proposé, et la fiche doit alors trouver quelqu'un
 * d'autre avant de revenir. Restaurer « chez lui » ferait réapparaître une fiche
 * que personne ne verrait.
 */
class RestaurationContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'proprietaire_id' => [
                'required',
                'integer',
                new AgentActifDeLEntreprise($this->user()->entreprise_id),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'proprietaire_id.required' => 'Choisissez la personne à qui cette fiche revient.',
        ];
    }
}
