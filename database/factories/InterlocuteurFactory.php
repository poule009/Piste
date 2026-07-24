<?php

namespace Database\Factories;

use App\Models\Contact;
use App\Models\Interlocuteur;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Interlocuteur>
 */
class InterlocuteurFactory extends Factory
{
    protected $model = Interlocuteur::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'contact_id' => Contact::factory(),
            'nom' => fake()->name(),
            'poste' => fake()->randomElement([
                'Titulaire', 'Pharmacien adjoint', 'Préparateur', 'Gérant',
            ]),
            'telephone' => fake()->optional()->numerify('77 ### ## ##'),
            'email' => fake()->optional()->safeEmail(),
        ];
    }
}
