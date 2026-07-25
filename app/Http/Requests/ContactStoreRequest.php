<?php

namespace App\Http\Requests;

use App\Rules\NumeroTelephone;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Création d'un contact (brief §6).
 *
 * Le PÉRIMÈTRE de l'écran, c'est le contact seul : nom, zone, téléphone,
 * adresse, position. Rien d'autre.
 *
 * Trois champs ne sont JAMAIS lus depuis la requête (§6) et n'ont donc aucune
 * règle ici — le contrôleur et le modèle les fixent en code :
 *   - statut : forcé à `nouveau` (attribut par défaut du modèle) ;
 *   - utilisateur_id (propriétaire) : l'utilisateur connecté ;
 *   - entreprise_id : repris du propriétaire par le modèle.
 * Un champ caché injecté ne peut donc rien détourner.
 */
class ContactStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Tout utilisateur authentifié peut créer un contact (il en devient
        // propriétaire). L'accès est déjà verrouillé par le middleware `auth`.
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nom' => ['required', 'string', 'min:2', 'max:160'],
            'zone' => ['nullable', 'string', 'max:80'],
            'telephone' => ['nullable', 'string', 'max:30', new NumeroTelephone],
            'adresse' => ['nullable', 'string', 'max:255'],

            // Coordonnées : facultatives, bornées, et fournies ENSEMBLE ou pas du
            // tout (§6). `required_with` croisé garantit la paire.
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nom' => 'nom',
            'telephone' => 'téléphone',
        ];
    }
}
