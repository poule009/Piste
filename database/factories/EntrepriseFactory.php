<?php

namespace Database\Factories;

use App\Models\Entreprise;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Entreprise>
 */
class EntrepriseFactory extends Factory
{
    protected $model = Entreprise::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $nom = fake()->unique()->company();

        return [
            'nom' => $nom,
            // Le slug est généré automatiquement par le modèle si absent.
            'telephone' => fake()->optional()->phoneNumber(),
            'email' => fake()->unique()->companyEmail(),
            'actif' => true,
        ];
    }
}
