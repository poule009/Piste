<?php

namespace App\Http\Requests;

use App\Enums\ModeTravail;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

/**
 * Création d'un commercial par le responsable.
 *
 * Le rôle est forcé à `agent` en code (jamais lu depuis la requête) et
 * l'entreprise est celle du responsable connecté (jamais lue depuis la
 * requête). Voir EquipeController::store().
 */
class AgentStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        // L'accès est déjà verrouillé par le middleware `responsable` sur la route.
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:190', Rule::unique(User::class, 'email')],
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
