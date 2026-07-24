<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * LE journal du contact : tout ce qui lui arrive s'y écrit — visite, appel,
     * email, changement de statut isolé, note libre (voir brief §3.2).
     *
     * Décisions structurantes :
     *  - `date_evenement` (§3.3) trie le fil, JAMAIS `created_at`. Un commercial
     *    enchaîne dix appels puis saisit ; un agent rentre une visite oubliée le
     *    lendemain. Se trier sur l'horodatage d'enregistrement ferait mentir
     *    l'historique. Les deux dates sont donc distinctes.
     *  - `utilisateur_id` = auteur D'ORIGINE (§3.6), distinct du propriétaire du
     *    contact : à la réassignation en Phase 8, l'historique passé ne change
     *    pas de main, sinon les statistiques deviennent fausses rétroactivement.
     *  - AUCUNE coordonnée ici (§3.5) : tracer la position de chaque compte-rendu
     *    serait de la surveillance et pousserait à saisir plus tard, depuis chez
     *    soi. Le GPS est sur le contact uniquement.
     *  - `interlocuteur_id` nullable : « appel — absente, rappeler » est normal.
     */
    public function up(): void
    {
        Schema::create('interactions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('entreprise_id')->constrained('entreprises')->restrictOnDelete();

            // FK composite (entreprise + contact) plus bas : cascade au
            // forceDelete du contact.
            $table->foreignId('contact_id');

            // Auteur d'origine. Restreint : jamais supprimable tant qu'il a écrit.
            $table->foreignId('utilisateur_id')->constrained('users')->restrictOnDelete();

            // Mis à NULL si l'interlocuteur est supprimé définitivement : la ligne
            // du journal survit en perdant sa référence (§3.9). FK simple : une FK
            // composite nullOnDelete mettrait aussi entreprise_id à NULL.
            $table->foreignId('interlocuteur_id')->nullable()
                ->constrained('interlocuteurs')->nullOnDelete();

            $table->string('type', 20);
            $table->text('note')->nullable();               // Vide pour les lignes système
            $table->string('statut_resultant', 20)->nullable();
            $table->timestamp('date_evenement');            // C'est ELLE qui trie le fil

            $table->timestamps();                           // created_at = date de saisie
            $table->softDeletes();

            // Permet aux emails_envoyes de contraindre (entreprise + interaction).
            $table->unique(['entreprise_id', 'id']);

            // Cloisonnement fort + cascade au forceDelete du contact.
            $table->foreign(['entreprise_id', 'contact_id'])
                ->references(['entreprise_id', 'id'])
                ->on('contacts')
                ->cascadeOnDelete();

            // Index métier (§5.7) : historique d'un contact trié par événement.
            $table->index(['contact_id', 'date_evenement']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('interactions');
    }
};
