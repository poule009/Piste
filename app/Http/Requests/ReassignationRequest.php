<?php

namespace App\Http\Requests;

use App\Rules\AgentActifDeLEntreprise;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Réassignation d'une fiche ou d'un lot (Phase 8 §2.4, §5).
 *
 * Un seul Form Request pour les deux points d'entrée : la règle qui compte —
 * « le destinataire est un membre actif de la même entreprise » — est la même,
 * et c'est elle qu'il ne faut écrire qu'une fois. Seule la présence d'une liste
 * de fiches distingue le lot du geste unitaire.
 *
 * L'autorisation n'est PAS ici : elle est portée par le middleware `responsable`
 * sur la route et par ContactPolicy::reassigner dans le contrôleur, qui a le
 * contact sous la main. Un Form Request ne l'a pas encore résolu.
 */
class ReassignationRequest extends FormRequest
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

            // Présents pour le lot uniquement. `sometimes` et non `nullable` :
            // une liste vide envoyée par un formulaire où l'on n'a rien coché
            // doit échouer clairement, pas réassigner zéro fiche en silence.
            'contacts' => ['sometimes', 'array', 'min:1'],
            'contacts.*' => ['integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'proprietaire_id.required' => 'Choisissez la personne à qui confier ces fiches.',
            'contacts.min' => 'Sélectionnez au moins une fiche à réassigner.',
        ];
    }

    /**
     * Les identifiants de fiches soumis, dédoublonnés.
     *
     * @return array<int, int>
     */
    public function identifiantsDeFiches(): array
    {
        return collect($this->validated('contacts', []))
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }
}
