<?php

namespace Database\Factories;

use App\Enums\ModeTravail;
use App\Enums\RoleUtilisateur;
use App\Models\Entreprise;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Mot de passe partagé, haché une seule fois (performance des tests).
     */
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // Par défaut, la factory crée sa propre entreprise. Les tests qui
            // veulent plusieurs utilisateurs dans la même entreprise passent
            // ->for($entreprise) ou ['entreprise_id' => ...].
            'entreprise_id' => Entreprise::factory(),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => RoleUtilisateur::Agent,
            'mode_travail' => ModeTravail::Mixte,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Responsable de l'entreprise.
     */
    public function responsable(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => RoleUtilisateur::Responsable,
        ]);
    }

    /**
     * Mode de travail explicite.
     */
    public function mode(ModeTravail $mode): static
    {
        return $this->state(fn (array $attributes) => [
            'mode_travail' => $mode,
        ]);
    }
}
