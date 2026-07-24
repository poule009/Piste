<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Pas de trait WithoutModelEvents ici : la génération automatique du slug
     * d'entreprise repose sur l'événement `creating` du modèle.
     */
    public function run(): void
    {
        $this->call(DemoSeeder::class);
    }
}
