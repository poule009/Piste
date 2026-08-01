<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Le mot qui désigne la cible commerciale de l'entreprise (Phase 11 §2.1).
     *
     * DEUX colonnes et non une : le singulier et le pluriel sont saisis
     * explicitement. Le français a trop d'exceptions pour qu'une déclinaison
     * automatique soit fiable (« journal » → « journaux »), et le genre n'est
     * stocké nulle part — d'où la règle transversale de la phase : aucune vue
     * ne place de déterminant genré devant ce mot (§2.4).
     *
     * Colonnes NULLABLE, volontairement : le repli applicatif (§6) tient dans
     * Entreprise::cible(), qui rend « contact » plutôt qu'un texte vide. Une
     * contrainte NOT NULL avec valeur par défaut en base aurait installé
     * silencieusement un mot générique, ce que §5 interdit précisément.
     */
    public function up(): void
    {
        Schema::table('entreprises', function (Blueprint $table) {
            $table->string('nom_cible_singulier', 60)->nullable()->after('slug');
            $table->string('nom_cible_pluriel', 60)->nullable()->after('nom_cible_singulier');
        });

        // Rétrocompatibilité (§2.2) : toute entreprise DÉJÀ en base est celle de
        // Kóli, qui prospecte des pharmacies. Aucune ne doit se retrouver sans
        // vocabulaire après ce déploiement — un mot vide casserait le texte de
        // toutes les vues à la fois.
        //
        // DB::table et non le modèle : les entreprises archivées (softDeletes)
        // doivent être servies comme les autres, et aucun global scope ne doit
        // s'interposer.
        DB::table('entreprises')->update([
            'nom_cible_singulier' => 'pharmacie',
            'nom_cible_pluriel' => 'pharmacies',
        ]);
    }

    public function down(): void
    {
        Schema::table('entreprises', function (Blueprint $table) {
            $table->dropColumn(['nom_cible_singulier', 'nom_cible_pluriel']);
        });
    }
};
