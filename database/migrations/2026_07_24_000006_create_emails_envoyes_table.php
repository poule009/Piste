<?php

use App\Enums\EtatEmail;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Trace TECHNIQUE d'un email (voir brief §3.2 et §5.6). La ligne visible dans
     * le fil est une `interaction` de type email ; cet enregistrement lui est
     * rattaché (interaction_id NOT NULL) et ne porte que le technique.
     *
     *  - Le texte (sujet, corps, destinataire) est FIGÉ à l'envoi et stocké EN
     *    ENTIER, jamais par référence au modèle : un modèle modifié six mois plus
     *    tard ne doit pas réécrire l'historique. C'est ce que le destinataire a
     *    reçu qui fait foi.
     *  - `utilisateur_id` = expéditeur, conservé pour que l'adresse de réponse
     *    soit la sienne en Phase 6 (sinon les réponses partent dans le vide).
     *  - `modele_email_id` nullable : un mail écrit à la main n'en a pas ; mis à
     *    NULL si le modèle est supprimé.
     *  - Aucune gestion de réessai en Phase 2, seulement la trace de l'échec.
     */
    public function up(): void
    {
        Schema::create('emails_envoyes', function (Blueprint $table) {
            $table->id();

            $table->foreignId('entreprise_id')->constrained('entreprises')->restrictOnDelete();

            // FK composites (entreprise + parent) plus bas : cascade au
            // forceDelete du contact et de l'interaction.
            $table->foreignId('contact_id');
            $table->foreignId('interaction_id'); // NOT NULL : la ligne du journal

            $table->foreignId('interlocuteur_id')->nullable()
                ->constrained('interlocuteurs')->nullOnDelete();

            // Expéditeur. Restreint : jamais supprimable s'il a envoyé.
            $table->foreignId('utilisateur_id')->constrained('users')->restrictOnDelete();

            $table->foreignId('modele_email_id')->nullable()
                ->constrained('modeles_email')->nullOnDelete();

            $table->string('destinataire_email', 190); // Figé à l'envoi
            $table->string('sujet', 200);              // Texte réellement parti
            $table->text('corps');                     // Texte réellement parti
            $table->string('etat', 20)->default(EtatEmail::EnAttente->value);
            $table->timestamp('envoye_le')->nullable();
            $table->timestamp('echoue_le')->nullable();
            $table->text('raison_echec')->nullable();

            $table->timestamps();

            $table->foreign(['entreprise_id', 'contact_id'])
                ->references(['entreprise_id', 'id'])
                ->on('contacts')
                ->cascadeOnDelete();

            $table->foreign(['entreprise_id', 'interaction_id'])
                ->references(['entreprise_id', 'id'])
                ->on('interactions')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('emails_envoyes');
    }
};
