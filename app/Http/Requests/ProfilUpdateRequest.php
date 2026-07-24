<?php

namespace App\Http\Requests;

use App\Enums\ModeTravail;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

/**
 * Mise à jour du profil de l'utilisateur connecté.
 *
 * L'email N'EST PAS modifiable en Phase 1 : le changer supposerait une
 * vérification par email, indisponible avant la Phase 6. Il n'est donc pas
 * dans les règles — un email injecté est ignoré.
 */
class ProfilUpdateRequest extends FormRequest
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
            'name' => ['required', 'string', 'min:2', 'max:120'],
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
