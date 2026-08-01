<?php

namespace Database\Factories;

use App\Models\Entreprise;
use App\Models\ModeleEmail;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ModeleEmail>
 */
class ModeleEmailFactory extends Factory
{
    protected $model = ModeleEmail::class;

    /**
     * Par défaut un modèle PERSONNEL (rattaché à un utilisateur) : entreprise_id
     * en est repris à la création. Les variables sont stockées telles quelles.
     *
     * La syntaxe est celle que la Phase 6 a tranchée — accolades SIMPLES,
     * {etablissement} et non {{etablissement}} : la double accolade se confondait à la
     * lecture avec celle de Blade, sur un texte que l'utilisateur écrit lui-même
     * et relit dans un champ. Voir PreparationEmail, point de vérité unique de
     * la résolution.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'utilisateur_id' => User::factory(),
            'nom' => fake()->randomElement([
                'Présentation', 'Suite à notre visite', 'Envoi du catalogue',
            ]),
            'sujet' => 'Proposition pour {etablissement}',
            'corps' => "Bonjour {interlocuteur},\n\nSuite à notre échange, ".
                "je vous joins notre proposition pour {etablissement}.\n\n{moi}",
        ];
    }

    /**
     * Modèle d'ENTREPRISE (partagé, sans propriétaire). entreprise_id doit être
     * fourni puisqu'il ne peut être repris d'aucun utilisateur.
     */
    public function dEntreprise(Entreprise $entreprise): static
    {
        return $this->state(fn (array $attributes) => [
            'utilisateur_id' => null,
            'entreprise_id' => $entreprise->id,
        ]);
    }
}
