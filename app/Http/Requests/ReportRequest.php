<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Report d'une relance (brief Phase 5 §3.5, §6).
 *
 * La relance vient de l'URL et est résolue (scopée) par le contrôleur avant
 * d'arriver ici : elle n'est jamais lue depuis le corps de requête. Ne restent
 * donc que la nouvelle échéance et, facultativement, une nouvelle heure.
 *
 * Reporter est libre : l'application ne limite pas le nombre de reports et ne
 * juge pas. La seule borne est le passé — reporter à hier n'a aucun sens.
 */
class ReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        // L'accès à la relance (résolution scopée + policy) est vérifié par le
        // contrôleur avant d'arriver ici.
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'echeance' => ['required', 'date', 'after_or_equal:today'],

            // Facultative : reporter ne touche pas à l'heure existante tant que
            // l'utilisateur n'en fixe pas une nouvelle (§3.5).
            'heure' => ['nullable', 'date_format:H:i'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'echeance.required' => 'Indiquez la nouvelle date de la relance.',
            'echeance.date' => 'Cette date n\'est pas valide.',
            'echeance.after_or_equal' => 'On ne peut pas reporter une relance dans le passé.',
            'heure.date_format' => 'Indiquez une heure valide, par exemple 11:00.',
        ];
    }
}
