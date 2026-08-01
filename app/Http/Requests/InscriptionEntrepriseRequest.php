<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Inscription d'une nouvelle entreprise et de son premier utilisateur
 * (le responsable). Route publique (middleware guest).
 */
class InscriptionEntrepriseRequest extends FormRequest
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
            'entreprise' => ['required', 'string', 'min:2', 'max:120'],

            // Le vocabulaire de la cible (Phase 11 §5). Requis, et SANS valeur
            // par défaut proposée : un mot générique glissé en douce passerait
            // inaperçu et s'afficherait ensuite sur tous les écrans.
            'nom_cible_singulier' => ['required', 'string', 'min:2', 'max:60'],
            'nom_cible_pluriel' => ['required', 'string', 'min:2', 'max:60'],

            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:190', Rule::unique(User::class, 'email')],
            // Pas d'exigence de majuscule/chiffre : saisie au pouce sur mobile.
            'password' => ['required', 'string', 'min:8'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'entreprise' => "nom de l'entreprise",
            'nom_cible_singulier' => 'mot au singulier',
            'nom_cible_pluriel' => 'mot au pluriel',
            'name' => 'nom',
        ];
    }
}
