<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Marque si l'utilisateur a déjà vu la présentation (Phase 10 §2.3).
     *
     * Migration ADDITIVE, avec défaut : les comptes déjà en base passent donc à
     * `false` et verront la présentation à leur prochaine connexion. C'est le
     * comportement voulu — au moment où cette colonne apparaît, personne n'a
     * encore vu ces écrans.
     *
     * Un booléen suffit : il ne s'agit pas de mémoriser où l'utilisateur s'est
     * arrêté, ni combien de fois il a regardé. Le lien « Revoir la présentation »
     * du Profil rouvre la séquence sans toucher à cette colonne.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('onboarding_vu')->after('mode_travail')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('onboarding_vu');
        });
    }
};
