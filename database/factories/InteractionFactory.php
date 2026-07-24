<?php

namespace Database\Factories;

use App\Enums\TypeInteraction;
use App\Models\Contact;
use App\Models\Interaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Interaction>
 */
class InteractionFactory extends Factory
{
    protected $model = Interaction::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'contact_id' => Contact::factory(),
            'type' => TypeInteraction::Visite,
            'note' => fake()->optional()->sentence(),
            // date_evenement DISTINCTE de created_at, dans le passé récent, pour
            // que le tri du fil soit réellement testé (§3.3, §8).
            'date_evenement' => fake()->dateTimeBetween('-3 months', 'now'),
        ];
    }

    /**
     * Par défaut, l'auteur est le propriétaire du contact — cohérent avec la
     * réalité (on saisit une interaction sur un contact qu'on possède). Un test
     * peut forcer un autre auteur en passant utilisateur_id.
     */
    public function configure(): static
    {
        return $this->afterMaking(function (Interaction $interaction): void {
            if (blank($interaction->utilisateur_id) && $interaction->contact_id) {
                $interaction->utilisateur_id = Contact::withoutGlobalScopes()
                    ->whereKey($interaction->contact_id)
                    ->value('utilisateur_id');
            }
        });
    }

    public function type(TypeInteraction $type): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => $type,
        ]);
    }

    /**
     * Une interaction sans interlocuteur : l'appel où la personne était absente
     * (cas normal, §5.3).
     */
    public function sansInterlocuteur(): static
    {
        return $this->state(fn (array $attributes) => [
            'interlocuteur_id' => null,
        ]);
    }
}
