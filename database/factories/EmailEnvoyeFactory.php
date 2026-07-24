<?php

namespace Database\Factories;

use App\Enums\EtatEmail;
use App\Enums\TypeInteraction;
use App\Models\Contact;
use App\Models\EmailEnvoye;
use App\Models\Interaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmailEnvoye>
 */
class EmailEnvoyeFactory extends Factory
{
    protected $model = EmailEnvoye::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'contact_id' => Contact::factory(),
            'destinataire_email' => fake()->safeEmail(),
            'sujet' => 'Proposition commerciale',
            'corps' => fake()->paragraph(),
            'etat' => EtatEmail::EnAttente,
        ];
    }

    /**
     * Complète les rattachements techniques cohérents quand ils ne sont pas
     * fournis : l'expéditeur (propriétaire du contact) et l'interaction du
     * journal (une ligne de type email sur le même contact, interaction_id étant
     * NOT NULL). Le seeder passe ses propres identifiants et court-circuite tout.
     */
    public function configure(): static
    {
        return $this->afterMaking(function (EmailEnvoye $email): void {
            if (blank($email->contact_id)) {
                return;
            }

            $contact = Contact::withoutGlobalScopes()->find($email->contact_id);

            if ($contact === null) {
                return;
            }

            if (blank($email->utilisateur_id)) {
                $email->utilisateur_id = $contact->utilisateur_id;
            }

            if (blank($email->interaction_id)) {
                $email->interaction_id = Interaction::factory()->create([
                    'contact_id' => $contact->id,
                    'utilisateur_id' => $email->utilisateur_id,
                    'type' => TypeInteraction::Email,
                ])->id;
            }
        });
    }

    /**
     * Email parti avec succès.
     */
    public function envoye(): static
    {
        return $this->state(fn (array $attributes) => [
            'etat' => EtatEmail::Envoye,
            'envoye_le' => now(),
        ]);
    }

    /**
     * Email en échec, avec sa raison (§8).
     */
    public function echoue(string $raison = 'Adresse invalide'): static
    {
        return $this->state(fn (array $attributes) => [
            'etat' => EtatEmail::Echoue,
            'echoue_le' => now(),
            'raison_echec' => $raison,
        ]);
    }
}
