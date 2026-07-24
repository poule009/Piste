<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Modèles d'email réutilisables (voir brief §5.5).
     *
     *  - `utilisateur_id` NULLABLE : vide = modèle d'entreprise (imposé à tous),
     *    rempli = modèle personnel. Les modèles sont PERSONNELS par défaut : le
     *    commercial rédige les siens, ils naissent de l'usage. Restreint : un
     *    modèle personnel est une donnée, l'utilisateur qui le possède n'est pas
     *    supprimable (§3.9) et son modèle ne doit pas basculer silencieusement en
     *    modèle d'entreprise.
     *  - Suppression DÉFINITIVE (pas de softDeletes, §3.9) : les emails déjà
     *    envoyés survivent en perdant leur référence.
     *  - Les variables ({{pharmacie}}, {{interlocuteur}}) sont stockées telles
     *    quelles et résolues à l'envoi (Phase 6).
     */
    public function up(): void
    {
        Schema::create('modeles_email', function (Blueprint $table) {
            $table->id();

            $table->foreignId('entreprise_id')->constrained('entreprises')->restrictOnDelete();

            $table->foreignId('utilisateur_id')->nullable()
                ->constrained('users')->restrictOnDelete();

            $table->string('nom', 120);
            $table->string('sujet', 200);
            $table->text('corps');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('modeles_email');
    }
};
