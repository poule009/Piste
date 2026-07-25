<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValideUnCompteRendu;
use App\Rules\NumeroTelephone;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Création d'un contact (brief §6), avec sa GREFFE de compte-rendu (Phase 4, §3.1).
 *
 * Le PÉRIMÈTRE de base reste le contact seul : nom, zone, téléphone, adresse,
 * position. La première visite d'une pharmacie inconnue enchaîne, sur le même
 * écran et en une seule validation, le compte-rendu : quand le formulaire porte
 * le marqueur `avec_compte_rendu`, les règles partagées du compte-rendu s'ajoutent
 * (mêmes règles que depuis une fiche existante). Sans ce marqueur, le comportement
 * strict de la Phase 3 est conservé.
 *
 * Trois champs ne sont JAMAIS lus depuis la requête (§6) et n'ont donc aucune
 * règle ici — le contrôleur et le modèle les fixent en code :
 *   - statut : à la création sèche, forcé à `nouveau` ; avec compte-rendu, il vient
 *     du bloc compte-rendu (le prospect a déjà un statut dès la première visite) ;
 *   - utilisateur_id (propriétaire) : l'utilisateur connecté ;
 *   - entreprise_id : repris du propriétaire par le modèle.
 */
class ContactStoreRequest extends FormRequest
{
    use ValideUnCompteRendu;

    public function authorize(): bool
    {
        // Tout utilisateur authentifié peut créer un contact (il en devient
        // propriétaire). L'accès est déjà verrouillé par le middleware `auth`.
        return true;
    }

    /**
     * Le compte-rendu est-il greffé à cette création ?
     */
    public function avecCompteRendu(): bool
    {
        return $this->boolean('avec_compte_rendu');
    }

    protected function prepareForValidation(): void
    {
        if ($this->avecCompteRendu()) {
            $this->preparerCompteRendu();
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $regles = [
            'nom' => ['required', 'string', 'min:2', 'max:160'],
            'zone' => ['nullable', 'string', 'max:80'],
            'telephone' => ['nullable', 'string', 'max:30', new NumeroTelephone],
            'adresse' => ['nullable', 'string', 'max:255'],

            // Coordonnées : facultatives, bornées, et fournies ENSEMBLE ou pas du
            // tout (§6). `required_with` croisé garantit la paire.
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
        ];

        return $this->avecCompteRendu()
            ? array_merge($regles, $this->reglesCompteRendu())
            : $regles;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->avecCompteRendu() ? $this->messagesCompteRendu() : [];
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
