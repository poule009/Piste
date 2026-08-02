<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * La désactivation d'un compte (Phase 8 §2.3).
     *
     * Une DATE nullable, pas un booléen `actif` : « désactivé » n'est pas un état
     * binaire sans histoire, c'est un événement daté. La liste des agents peut
     * dire depuis quand, et l'écran des contacts supprimés peut expliquer pourquoi
     * un ancien propriétaire n'est plus proposé à la restauration.
     *
     * PAS de SoftDeletes sur users, et c'est délibéré : un compte désactivé doit
     * rester LISIBLE. Il est l'auteur figé d'interactions (§2.3, règle de la
     * Phase 2) ; masquer la ligne rendrait tout son historique anonyme. La
     * désactivation ferme la connexion, elle n'efface pas la personne.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('desactive_le')->nullable()->after('mode_travail');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('desactive_le');
        });
    }
};
