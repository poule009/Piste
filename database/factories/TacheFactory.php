<?php

namespace Database\Factories;

use App\Models\Contact;
use App\Models\Tache;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tache>
 */
class TacheFactory extends Factory
{
    protected $model = Tache::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'contact_id' => Contact::factory(),
            'libelle' => fake()->randomElement([
                'Rappeler', 'Repasser déposer un échantillon',
                'Relancer sur le devis', 'Confirmer la commande',
            ]),
            'echeance' => today()->addDays(fake()->numberBetween(1, 14)),
            // Sans heure par défaut : un rappel à la journée est le cas normal,
            // le rendez-vous est l'exception (Phase 5 §3.2).
            'heure' => null,
            'fait_le' => null,
        ];
    }

    /**
     * Par défaut, la relance incombe au propriétaire du contact.
     */
    public function configure(): static
    {
        return $this->afterMaking(function (Tache $tache): void {
            if (blank($tache->utilisateur_id) && $tache->contact_id) {
                $tache->utilisateur_id = Contact::withoutGlobalScopes()
                    ->whereKey($tache->contact_id)
                    ->value('utilisateur_id');
            }
        });
    }

    /**
     * Échéance dépassée, tâche ouverte → en retard (calculé).
     */
    public function enRetard(): static
    {
        return $this->state(fn (array $attributes) => [
            'echeance' => today()->subDays(3),
            'fait_le' => null,
        ]);
    }

    /**
     * Due aujourd'hui.
     */
    public function aujourdhui(): static
    {
        return $this->state(fn (array $attributes) => [
            'echeance' => today(),
            'fait_le' => null,
        ]);
    }

    /**
     * À venir.
     */
    public function aVenir(): static
    {
        return $this->state(fn (array $attributes) => [
            'echeance' => today()->addWeek(),
            'fait_le' => null,
        ]);
    }

    /**
     * Rendez-vous : une échéance AVEC heure (§3.2). Sans argument, un rendez-vous
     * du jour.
     */
    public function rendezVous(string $heure = '11:00'): static
    {
        return $this->state(fn (array $attributes) => [
            'echeance' => $attributes['echeance'] ?? today(),
            'heure' => $heure,
        ]);
    }

    /**
     * Déjà reportée N fois → la carte affiche le compteur (§3.3).
     */
    public function reportee(int $fois = 3): static
    {
        return $this->state(fn (array $attributes) => [
            'reports' => $fois,
        ]);
    }

    /**
     * Déjà faite → sort des listes de relances.
     */
    public function faite(): static
    {
        return $this->state(fn (array $attributes) => [
            'fait_le' => now(),
        ]);
    }
}
