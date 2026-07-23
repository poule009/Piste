<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Table racine du multi-tenant : chaque entreprise cliente est isolée.
     * Toutes les tables métier des phases suivantes porteront un entreprise_id
     * qui pointera vers cette table.
     */
    public function up(): void
    {
        Schema::create('entreprises', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 150);                 // Raison sociale
            $table->string('slug', 160)->unique();      // Unicité garantie en base
            $table->string('telephone', 30)->nullable();
            $table->string('email', 180);               // Email de contact
            $table->boolean('actif')->default(true);
            $table->timestamps();
            $table->softDeletes();                      // Jamais de suppression en dur
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entreprises');
    }
};
