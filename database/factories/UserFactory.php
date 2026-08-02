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

            // Utilisateur ÉTABLI par défaut : la présentation est derrière lui.
            // Sans ce vrai, chaque test authentifié serait intercepté par
            // [[ADejaVuLaPresentation]] et redirigé vers /bienvenue au lieu de
            // l'écran qu'il vérifie. Les tests de la présentation elle-même
            // prennent l'état ->jamaisConnecte() ci-dessous.
            'onboarding_vu' => true,

            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Compte tout neuf, qui n'a pas encore vu la présentation (Phase 10 §2.3).
     */
    public function jamaisConnecte(): static
    {
        return $this->state(fn (array $attributes) => [
            'onboarding_vu' => false,
        ]);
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
     * Compte fermé (Phase 8 §2.3) : ne se connecte plus, n'est plus proposé
     * comme destinataire, mais reste l'auteur de son historique.
     */
    public function desactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'desactive_le' => now()->subDay(),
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
