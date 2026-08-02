<?php

namespace App\Http\Requests;

use App\Enums\ModeTravail;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

/**
 * Modification des informations d'un agent par le responsable (Phase 8 §2.2).
 *
 * Miroir d'[[AgentStoreRequest]], à deux différences près :
 *   - l'unicité de l'email ignore le membre modifié, sans quoi enregistrer un
 *     formulaire sans toucher à l'email échouerait sur lui-même. L'unicité reste
 *     GLOBALE, pas par entreprise : l'email est l'identifiant de connexion
 *     (décision de la Phase 1, portée par la contrainte en base).
 *   - le mot de passe n'y figure pas. Le changer, c'est la réinitialisation
 *     (§2.2), un geste séparé qui produit un mot de passe provisoire à
 *     transmettre — pas un champ de formulaire.
 *
 * Ni `role` ni `entreprise_id` : comme partout depuis la Phase 1, ils sont hors
 * assignation de masse et ne se lisent JAMAIS dans une requête. Un champ caché
 * ne doit pas pouvoir promouvoir un agent responsable.
 */
class AgentUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Verrouillé par le middleware `responsable` sur la route, puis par
        // AgentPolicy::update dans le contrôleur, qui a le membre sous la main.
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => [
                'required', 'string', 'email', 'max:190',
                Rule::unique(User::class, 'email')->ignore($this->route('utilisateur')),
            ],
            'mode_travail' => ['required', new Enum(ModeTravail::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nom',
            'mode_travail' => 'mode de travail',
        ];
    }
}
