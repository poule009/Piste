<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Modification du vocabulaire de l'entreprise (Phase 11 §5).
 *
 * Les mêmes règles qu'à la création, au même endroit qu'elles : 2 à 60
 * caractères, champ libre. Pas de liste fermée de secteurs — le système doit
 * fonctionner pour le troisième client sans une ligne de code de plus (§8).
 *
 * authorize() rend true : le droit est porté par le middleware `responsable` de
 * la route, comme pour toute la gestion d'entreprise déjà en place. Le doubler
 * ici donnerait deux endroits à tenir d'accord, donc un endroit qui finira
 * oublié.
 */
class EntrepriseReglagesRequest extends FormRequest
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
            'nom_cible_singulier' => ['required', 'string', 'min:2', 'max:60'],
            'nom_cible_pluriel' => ['required', 'string', 'min:2', 'max:60'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nom_cible_singulier' => 'mot au singulier',
            'nom_cible_pluriel' => 'mot au pluriel',
        ];
    }
}
