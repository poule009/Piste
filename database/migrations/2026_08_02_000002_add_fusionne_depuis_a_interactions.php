<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * La trace d'une fusion sur les lignes d'historique reprises (Phase 8 §2.6).
     *
     * À la fusion, les interactions de la fiche absorbée changent de `contact_id`
     * pour rejoindre le fil de la fiche principale. Sans cette colonne, elles s'y
     * mêleraient SILENCIEUSEMENT aux lignes d'origine — ce que le §2.6 interdit
     * expressément. Elle porte donc l'identifiant de la fiche d'où la ligne vient,
     * et le fil affiche « fusionné depuis {nom} ».
     *
     * L'identifiant SEUL, jamais une copie du nom : la fiche absorbée n'est que
     * supprimée en douceur (§2.6), elle reste lisible et son nom se relit chez
     * elle. Deux copies d'un même nom divergeraient au premier renommage.
     *
     * FK simple vers `contacts` (et non composite avec l'entreprise) : elle vise
     * `id` seul, ce qui autorise `nullOnDelete` sans risquer de mettre aussi
     * `entreprise_id` à NULL — le même raisonnement que pour `interlocuteur_id`
     * dans la migration d'origine.
     */
    public function up(): void
    {
        Schema::table('interactions', function (Blueprint $table) {
            $table->foreignId('fusionne_depuis_contact_id')
                ->nullable()
                ->after('contact_id')
                ->constrained('contacts')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('interactions', function (Blueprint $table) {
            $table->dropForeign(['fusionne_depuis_contact_id']);
            $table->dropColumn('fusionne_depuis_contact_id');
        });
    }
};
