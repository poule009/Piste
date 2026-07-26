<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Deux ajouts ADDITIFS sur les relances (brief Phase 5 §3.2, §3.3).
     *
     *  - `heure` : l'heure d'une relance est FACULTATIVE, et vit dans une colonne
     *    DISTINCTE de `echeance`. Ne pas fusionner les deux en un datetime : une
     *    relance sans heure se verrait attribuer minuit, ce qui la ferait passer
     *    pour un rendez-vous très matinal et fausserait le tri du jour. Date
     *    obligatoire, heure nullable — sans heure c'est un rappel à la journée,
     *    avec heure c'est un rendez-vous.
     *
     *  - `reports` : compteur factuel, incrémenté à chaque report. Il n'existe que
     *    pour être AFFICHÉ (« reportée 3× ») ; il ne bloque rien, ne déclenche
     *    rien, et l'application ne limite pas les reports.
     *
     * Le retard reste CALCULÉ, jamais stocké (§3.7) : aucune colonne ici pour lui.
     *
     * L'index métier de la Phase 2 (entreprise, utilisateur, échéance, fait_le)
     * couvre déjà la sélection de Ma journée ; l'heure n'y entre pas (elle ne sert
     * qu'à trier une poignée de lignes déjà filtrées), donc aucun index
     * supplémentaire n'est ajouté.
     */
    public function up(): void
    {
        Schema::table('taches', function (Blueprint $table) {
            $table->time('heure')->nullable()->after('echeance');
            $table->unsignedSmallInteger('reports')->default(0)->after('heure');
        });
    }

    public function down(): void
    {
        Schema::table('taches', function (Blueprint $table) {
            $table->dropColumn(['heure', 'reports']);
        });
    }
};
