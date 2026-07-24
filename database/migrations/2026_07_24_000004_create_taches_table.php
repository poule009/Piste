<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Une relance : toujours rattachée à un contact (pas de tâche libre, l'écran
     * Ma journée doit rester une liste de relances, pas une liste de courses).
     *
     * Décisions (voir brief §3.1, §5.4) :
     *  - Pas de machine à états : le seul état est `fait_le` vide (ouverte) ou
     *    rempli (faite). Reporter une relance = déplacer `echeance`.
     *  - Le RETARD est CALCULÉ, jamais stocké : le stocker imposerait un
     *    traitement nocturne, et le jour où il échoue, l'application ment.
     *  - `echeance` est une DATE sans heure : on relance « ce jour-là », pas à
     *    14h07.
     *  - `interaction_id` nullable : une tâche déclenchée par une interaction
     *    SURVIT si celle-ci est supprimée, en perdant son lien d'origine (§3.9).
     */
    public function up(): void
    {
        Schema::create('taches', function (Blueprint $table) {
            $table->id();

            $table->foreignId('entreprise_id')->constrained('entreprises')->restrictOnDelete();

            // FK composite (entreprise + contact) plus bas : cascade au
            // forceDelete du contact.
            $table->foreignId('contact_id');

            // À qui la relance incombe. Restreint : jamais supprimable si assigné.
            $table->foreignId('utilisateur_id')->constrained('users')->restrictOnDelete();

            // Mise à NULL si l'interaction d'origine est supprimée : la tâche
            // survit sans lien.
            $table->foreignId('interaction_id')->nullable()
                ->constrained('interactions')->nullOnDelete();

            $table->string('libelle', 120);   // Motif court
            $table->date('echeance');         // Sans heure
            $table->timestamp('fait_le')->nullable(); // Vide = ouverte, rempli = faite

            $table->timestamps();
            $table->softDeletes();

            // Cloisonnement fort + cascade au forceDelete du contact.
            $table->foreign(['entreprise_id', 'contact_id'])
                ->references(['entreprise_id', 'id'])
                ->on('contacts')
                ->cascadeOnDelete();

            // Index métier (§5.7) : écran Ma journée — relances ouvertes d'un
            // agent, échues ou du jour.
            $table->index(['entreprise_id', 'utilisateur_id', 'echeance', 'fait_le']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('taches');
    }
};
