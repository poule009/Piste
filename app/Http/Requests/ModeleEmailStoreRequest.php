<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Création d'un modèle d'email personnel (brief Phase 6 §6).
 *
 * `utilisateur_id` n'est PAS dans les règles et n'est jamais lu de la requête :
 * le propriétaire est toujours l'utilisateur connecté, affecté en code par le
 * contrôleur. Le laisser entrer ici permettrait, en forçant le champ à null, de
 * publier son modèle à toute l'entreprise — le cas « modèle d'entreprise » que
 * la Phase 2 réserve et que cette phase ne construit pas (§9).
 *
 * Les variables ({interlocuteur}, {etablissement}, {moi}) ne sont pas validées :
 * elles sont stockées TELLES QUELLES et résolues à la préparation du mail. Une
 * variable inconnue n'est pas une faute de saisie à refuser, c'est du texte
 * (§3.3).
 */
class ModeleEmailStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Créer un modèle ne vise aucune ressource existante : tout utilisateur
        // connecté crée les siens. La portée est assurée à l'écriture.
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nom' => ['required', 'string', 'min:2', 'max:120'],
            'sujet' => ['required', 'string', 'min:2', 'max:200'],

            // 4000 caractères : large pour un email de suivi, et une borne haute
            // garde le `mailto:` dans des longueurs que les applications mail
            // savent digérer (§3.6).
            'corps' => ['required', 'string', 'min:2', 'max:4000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nom.required' => 'Donnez un nom à ce modèle, pour le retrouver.',
            'nom.min' => 'Ce nom est trop court.',
            'nom.max' => 'Ce nom est trop long.',
            'sujet.required' => 'Indiquez le sujet de l\'email.',
            'sujet.min' => 'Ce sujet est trop court.',
            'corps.required' => 'Écrivez le message.',
            'corps.min' => 'Ce message est trop court.',
            'corps.max' => 'Ce message dépasse 4000 caractères.',
        ];
    }
}
