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
            // Le vocabulaire du premier client (Phase 11) : c'est le cas de
            // référence de la suite de tests. Les phases sensibles au genre
            // passent par ->cible() ci-dessous pour prendre un mot masculin.
            'nom_cible_singulier' => 'pharmacie',
            'nom_cible_pluriel' => 'pharmacies',
        ];
    }

    /**
     * Une entreprise d'un autre secteur — mot au choix.
     *
     * Sert à vérifier qu'aucune phrase n'accorde un déterminant sur le mot
     * configurable : « hôpital » (masculin) et « pharmacie » (féminin) doivent
     * produire des textes également corrects (Phase 11 §2.4).
     */
    public function cible(string $singulier, string $pluriel): static
    {
        return $this->state(fn (): array => [
            'nom_cible_singulier' => $singulier,
            'nom_cible_pluriel' => $pluriel,
        ]);
    }

    /**
     * Une entreprise SANS vocabulaire — l'état que la migration est censée
     * rendre impossible. Sert uniquement à éprouver le repli du §6.
     */
    public function sansVocabulaire(): static
    {
        return $this->state(fn (): array => [
            'nom_cible_singulier' => null,
            'nom_cible_pluriel' => null,
        ]);
    }
}
