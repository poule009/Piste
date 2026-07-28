<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Ajout de l'adresse email d'un interlocuteur, depuis le flux d'envoi
 * (brief Phase 6 §3.5, §6).
 *
 * Un seul champ : sans adresse, il n'y a pas d'email à préparer. Plutôt qu'un
 * bouton muet ou grisé sur la fiche, on emmène l'utilisateur la saisir, puis on
 * le ramène au flux là où il l'avait laissé.
 *
 * L'adresse est enregistrée sur la fiche de l'interlocuteur, pas seulement pour
 * cet envoi : la fois suivante, le détour n'aura plus lieu. La normalisation en
 * minuscules est faite par le modèle Interlocuteur à l'écriture (Phase 3 §3.3),
 * pas ici — un seul endroit décide de la forme stockée.
 */
class AdresseInterlocuteurRequest extends FormRequest
{
    public function authorize(): bool
    {
        // L'accès à l'interlocuteur (résolution scopée sur son contact + policy)
        // est vérifié par le contrôleur avant d'arriver ici.
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // 190 caractères : la borne de la colonne. `email` sans `dns` — on ne
            // fait pas d'appel réseau sur le terrain, souvent en connexion lente.
            'email' => ['required', 'email', 'max:190'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => 'Indiquez l\'adresse email pour pouvoir écrire.',
            'email.email' => 'Cette adresse ne semble pas valide.',
            'email.max' => 'Cette adresse est trop longue.',
        ];
    }
}
