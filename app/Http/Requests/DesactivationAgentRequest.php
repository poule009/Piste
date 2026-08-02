<?php

namespace App\Http\Requests;

use App\Rules\AgentActifDeLEntreprise;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Désactivation d'un agent, avec la répartition de ses fiches (Phase 8 §2.3, §5).
 *
 * Deux formes acceptées, celles que le §2.3 autorise :
 *   - `proprietaire_id` seul : un destinataire unique pour tout le lot ;
 *   - `repartition[contact_id] = utilisateur_id` : une fiche, une destination.
 * Les deux peuvent coexister — la répartition l'emporte fiche par fiche, le
 * destinataire unique ramasse le reste. C'est le cas réel du responsable qui
 * place deux fiches particulières puis expédie les douze autres.
 *
 * AUCUNE des deux n'est requise ici : un agent SANS fiche active se désactive
 * directement, sans étape intermédiaire (§2.3). La règle « aucun contact sans
 * propriétaire » n'est donc pas une règle de validation de formulaire — elle se
 * vérifie contre l'état réel de la base, dans
 * [[App\Services\DesactivationAgent]], qui refuse par une exception.
 */
class DesactivationAgentRequest extends FormRequest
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
        $destinataireValide = new AgentActifDeLEntreprise($this->user()->entreprise_id);

        return [
            'proprietaire_id' => ['nullable', 'integer', $destinataireValide],
            'repartition' => ['sometimes', 'array'],
            'repartition.*' => ['nullable', 'integer', $destinataireValide],
        ];
    }

    /**
     * La répartition finale, fiche par fiche : `contact_id => utilisateur_id`.
     *
     * @param  array<int, int>  $contactIds  les fiches actives à couvrir
     * @return array<int, int>
     */
    public function repartitionPour(array $contactIds): array
    {
        $parFiche = collect($this->validated('repartition', []))
            ->filter(fn ($id): bool => filled($id))
            ->mapWithKeys(fn ($id, $contactId): array => [(int) $contactId => (int) $id]);

        $unique = $this->validated('proprietaire_id');

        return collect($contactIds)
            ->mapWithKeys(fn (int $contactId): array => [
                $contactId => $parFiche->get($contactId, $unique),
            ])
            ->filter(fn ($id): bool => filled($id))
            ->all();
    }
}
