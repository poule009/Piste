<?php

use App\Enums\StatutContact;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * L'unité de base du produit : une pharmacie. Un contact appartient à une
     * entreprise cliente et à un commercial (utilisateur_id) de cette entreprise.
     *
     * Points d'architecture (voir brief §3 et §5.1) :
     *  - Suppression RÉVERSIBLE (softDeletes) : ses interactions, interlocuteurs
     *    et tâches disparaissent et réapparaissent avec lui.
     *  - Coordonnées nullables en décimal(9,6), jamais en flottant : l'absence de
     *    GPS est un état NORMAL (contact créé au téléphone), pas une anomalie.
     *  - `zone` est une colonne texte, pas une table : une table obligerait à
     *    créer une zone avant sa première pharmacie — friction inacceptable.
     *  - AUCUNE unicité sur `nom`, même par entreprise : deux « Pharmacie du
     *    Marché » dans deux quartiers sont légitimes. Le doublon est un
     *    avertissement de Phase 3, jamais un blocage en base.
     */
    public function up(): void
    {
        Schema::create('contacts', function (Blueprint $table) {
            $table->id();

            // Multi-tenant : NOT NULL, restreint (on ne supprime pas une
            // entreprise qui a encore des contacts).
            $table->foreignId('entreprise_id')->constrained('entreprises')->restrictOnDelete();

            // Propriétaire ACTUEL du contact. Restreint : un utilisateur rattaché
            // à des contacts n'est jamais supprimable (§3.9).
            $table->foreignId('utilisateur_id')->constrained('users')->restrictOnDelete();

            $table->string('nom', 160);
            $table->string('statut', 20)->default(StatutContact::Nouveau->value);
            $table->string('zone', 80)->nullable();
            $table->text('adresse')->nullable();         // Libre : retrouver une officine sans GPS
            $table->string('telephone', 30)->nullable(); // Ligne fixe de l'officine
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();

            $table->timestamps();
            $table->softDeletes();

            // Clé composite indispensable aux FK composites des enfants : elles
            // référencent (entreprise_id, id) pour qu'il soit IMPOSSIBLE en base
            // de rattacher un enfant à un contact d'une autre entreprise (§3.7).
            $table->unique(['entreprise_id', 'id']);

            // Index métier (§5.7) : liste des contacts filtrée par statut.
            $table->index(['entreprise_id', 'utilisateur_id', 'statut']);

            // Index métier (§5.7) : détection de doublon à l'échelle de
            // l'entreprise, au-delà du périmètre d'un agent.
            $table->index(['entreprise_id', 'nom']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contacts');
    }
};
