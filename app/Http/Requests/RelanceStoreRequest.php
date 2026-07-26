<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Relance directe créée depuis la fiche d'un contact, SANS compte-rendu
 * (brief Phase 5 §3.6, §6) — « je veux juste un rappel ».
 *
 * Le contact vient de l'URL et est résolu (scopé) par le contrôleur : il n'est
 * JAMAIS lu depuis le corps de requête, sans quoi un formulaire trafiqué
 * poserait une relance sur la pharmacie d'un collègue. L'utilisateur assigné est
 * l'utilisateur connecté, affecté en code.
 */
class RelanceStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        // L'accès au contact (résolution scopée + policy) est vérifié par le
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

            // Sans heure c'est un rappel dans la journée ; avec, un rendez-vous
            // (§3.2). L'absence d'heure est le cas NORMAL, pas un oubli.
            'heure' => ['nullable', 'date_format:H:i'],

            // Une relance a toujours besoin d'un intitulé : sans motif, elle ne
            // dit plus rien le jour où elle remonte dans Ma journée.
            'motif' => ['required', 'string', 'min:2', 'max:120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'echeance.required' => 'Indiquez la date de la relance.',
            'echeance.date' => 'Cette date n\'est pas valide.',
            'echeance.after_or_equal' => 'La relance ne peut pas être dans le passé.',
            'heure.date_format' => 'Indiquez une heure valide, par exemple 11:00.',
            'motif.required' => 'Indiquez ce que vous devez faire ce jour-là.',
            'motif.min' => 'Le motif est trop court.',
        ];
    }
}
