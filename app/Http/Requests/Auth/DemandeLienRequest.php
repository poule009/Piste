<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Demande de lien de réinitialisation de mot de passe.
 *
 * PAS de règle d'existence sur l'email : la réponse doit être identique que le
 * compte existe ou non (anti-énumération, voir brief §8). La limitation
 * (3/min/IP) est posée en middleware sur la route.
 */
class DemandeLienRequest extends FormRequest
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
            'email' => ['required', 'email'],
        ];
    }
}
