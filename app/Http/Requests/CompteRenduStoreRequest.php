<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValideUnCompteRendu;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Compte-rendu enregistré depuis la fiche d'un contact existant (brief §5).
 *
 * Le contact vient de l'URL et est résolu (scopé) par le contrôleur avant d'ici :
 * il n'est jamais lu depuis la requête. L'auteur est l'utilisateur connecté,
 * affecté en code. Toutes les règles de champ sont partagées avec la création
 * enchaînée via le trait.
 */
class CompteRenduStoreRequest extends FormRequest
{
    use ValideUnCompteRendu;

    public function authorize(): bool
    {
        // L'accès au contact (résolution scopée + policy) est vérifié par le
        // contrôleur avant d'arriver ici.
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->preparerCompteRendu();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->reglesCompteRendu();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->messagesCompteRendu();
    }
}
