<?php

namespace Database\Seeders;

use App\Enums\ModeTravail;
use App\Models\Entreprise;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Deux entreprises DISTINCTES, chacune avec un responsable et deux agents.
 * Indispensable pour tester l'étanchéité multi-tenant manuellement : un
 * responsable d'une entreprise ne doit jamais voir les utilisateurs de l'autre.
 *
 * Mot de passe commun (démo uniquement) : « password ».
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->creerEntreprise(
            nom: 'BIMO-tech',
            emailContact: 'contact@bimo-tech.sn',
            responsable: ['Malick Sow', 'malick@bimo-tech.sn', ModeTravail::Mixte],
            agents: [
                ['Kóli Diagne', 'koli@bimo-tech.sn', ModeTravail::Mixte],
                ['Awa Fall', 'awa@bimo-tech.sn', ModeTravail::Telephone],
            ],
        );

        $this->creerEntreprise(
            nom: 'Teranga Distribution',
            emailContact: 'contact@teranga.sn',
            responsable: ['Fatou Ndiaye', 'fatou@teranga.sn', ModeTravail::Mixte],
            agents: [
                ['Ibrahima Ba', 'ibrahima@teranga.sn', ModeTravail::Terrain],
                ['Sokhna Diop', 'sokhna@teranga.sn', ModeTravail::Telephone],
            ],
        );
    }

    /**
     * @param  array{0: string, 1: string, 2: ModeTravail}  $responsable
     * @param  array<int, array{0: string, 1: string, 2: ModeTravail}>  $agents
     */
    private function creerEntreprise(string $nom, string $emailContact, array $responsable, array $agents): void
    {
        $entreprise = Entreprise::factory()->create([
            'nom' => $nom,
            'email' => $emailContact,
        ]);

        User::factory()->for($entreprise)->responsable()->create([
            'name' => $responsable[0],
            'email' => $responsable[1],
            'mode_travail' => $responsable[2],
            'password' => Hash::make('password'),
        ]);

        foreach ($agents as [$agentNom, $agentEmail, $agentMode]) {
            User::factory()->for($entreprise)->create([
                'name' => $agentNom,
                'email' => $agentEmail,
                'mode_travail' => $agentMode,
                'password' => Hash::make('password'),
            ]);
        }
    }
}
