<?php

namespace Database\Factories;

use App\Enums\StatutContact;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Contact>
 */
class ContactFactory extends Factory
{
    protected $model = Contact::class;

    /**
     * entreprise_id n'est PAS défini ici : le modèle le reprend du propriétaire
     * à la création (§3.7). Les tests passent ->for($user, 'utilisateur') ou
     * ['utilisateur_id' => ...] pour rattacher le contact à un commercial précis.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // Quartiers réalistes de Dakar (approximatifs, au niveau du quartier).
        $zone = fake()->randomElement([
            'Mermoz', 'Point E', 'Ouakam', 'Liberté 6',
            'Sacré-Cœur', 'Almadies', 'Fann', 'Grand Dakar',
        ]);

        return [
            'utilisateur_id' => User::factory(),
            'nom' => 'Pharmacie '.fake()->unique()->lastName(),
            'statut' => StatutContact::Nouveau,
            'zone' => $zone,
            'adresse' => fake()->optional()->streetAddress(),
            'telephone' => fake()->optional()->numerify('33 8## ## ##'),
            'latitude' => fake()->randomFloat(6, 14.68, 14.78),
            'longitude' => fake()->randomFloat(6, -17.52, -17.42),
        ];
    }

    /**
     * Statut explicite.
     */
    public function statut(StatutContact $statut): static
    {
        return $this->state(fn (array $attributes) => [
            'statut' => $statut,
        ]);
    }

    /**
     * Créé à distance, sans coordonnées : aucun écran ne doit casser dessus
     * (§8). L'adresse en toutes lettres reste le moyen de retrouver l'officine.
     */
    public function sansCoordonnees(): static
    {
        return $this->state(fn (array $attributes) => [
            'latitude' => null,
            'longitude' => null,
        ]);
    }
}
