<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Confirmation d'une fusion par le responsable (Phase 8 §2.6, §5).
 *
 * La fiche principale est DÉSIGNÉE EXPLICITEMENT, jamais déduite. On aurait pu
 * garder « celle qui a le plus d'interactions » ou « la plus ancienne » — ce
 * serait une décision automatique déguisée en commodité, et le §8 l'interdit :
 * jamais de fusion sans confirmation humaine. Le responsable sait laquelle des
 * deux porte le bon nom ; l'application ne le sait pas.
 *
 * L'appartenance des deux fiches à l'entreprise n'est pas vérifiée ici mais à la
 * RÉSOLUTION, dans le contrôleur : les deux sont cherchées par une requête déjà
 * scopée, si bien qu'une fiche d'un autre client donne un 404 — jamais un 422
 * qui confirmerait son existence (§6, cohérent avec toutes les phases).
 */
class FusionDoublonRequest extends FormRequest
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
            'principale_id' => ['required', 'integer'],
            'absorbee_id' => ['required', 'integer', 'different:principale_id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'principale_id.required' => 'Désignez la fiche à conserver.',
            'absorbee_id.different' => 'Les deux fiches d\'une fusion sont forcément distinctes.',
        ];
    }
}
