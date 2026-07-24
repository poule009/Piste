<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Les personnes d'un contact (le titulaire, l'adjoint, le préparateur…).
     * Plusieurs par contact, pas de notion d'« interlocuteur principal » : une
     * case à cocher/décocher pour une information que le poste porte déjà (§5.2).
     *
     * softDeletes : non pour une suppression réversible propre — la suppression
     * individuelle d'un interlocuteur est DÉFINITIVE (§3.9) et se fait par
     * forceDelete — mais pour suivre la suppression réversible du CONTACT parent,
     * qui masque et restaure ses interlocuteurs en cascade (voir modèle Contact).
     */
    public function up(): void
    {
        Schema::create('interlocuteurs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('entreprise_id')->constrained('entreprises')->restrictOnDelete();

            // FK composite (entreprise + contact) définie plus bas : cascade en
            // base au forceDelete du contact.
            $table->foreignId('contact_id');

            $table->string('nom', 120);
            $table->string('poste', 80)->nullable();
            $table->string('telephone', 30)->nullable(); // Portable de la personne
            $table->string('email', 190)->nullable();

            $table->timestamps();
            $table->softDeletes();

            // Cloisonnement fort : impossible de rattacher un interlocuteur à un
            // contact d'une autre entreprise. Cascade au forceDelete du contact.
            $table->foreign(['entreprise_id', 'contact_id'])
                ->references(['entreprise_id', 'id'])
                ->on('contacts')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('interlocuteurs');
    }
};
