<?php

use App\Enums\ModeTravail;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rattache chaque utilisateur à une entreprise et lui donne un rôle et un
     * mode de travail. L'unicité de l'email reste GLOBALE (posée par la
     * migration d'origine) : l'email est l'identifiant de connexion, deux
     * comptes de même email dans deux entreprises rendraient la connexion
     * ambiguë.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // NOT NULL, index, suppression restreinte : un utilisateur ne peut
            // pas exister sans entreprise, et on ne supprime pas une entreprise
            // qui a encore des utilisateurs.
            $table->foreignId('entreprise_id')
                ->after('id')
                ->constrained('entreprises')
                ->restrictOnDelete();

            $table->string('role', 20)->after('password');

            $table->string('mode_travail', 20)
                ->after('role')
                ->default(ModeTravail::Mixte->value);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['entreprise_id']);
            $table->dropColumn(['entreprise_id', 'role', 'mode_travail']);
        });
    }
};
