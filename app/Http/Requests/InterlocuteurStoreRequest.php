<?php

namespace App\Http\Requests;

use App\Rules\NumeroTelephone;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Ajout d'un interlocuteur à un contact (brief §6).
 *
 * Le contact parent n'est JAMAIS lu depuis la requête : il vient de l'URL et est
 * vérifié par la policy (§6). L'email est facultatif ; un doublon d'email
 * AVERTIT sans jamais bloquer (§3.2) — cette validation ne le refuse donc pas.
 */
class InterlocuteurStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        // L'accès au contact parent est vérifié par le contrôleur (résolution
        // scopée + ContactPolicy) avant d'arriver ici.
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nom' => ['required', 'string', 'min:2', 'max:120'],
            'poste' => ['nullable', 'string', 'max:80'],
            'telephone' => ['nullable', 'string', 'max:30', new NumeroTelephone],
            'email' => ['nullable', 'email', 'max:190'],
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
