<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Colonne de téléphone NORMALISÉ, sur les deux tables qui portent un numéro
     * (voir brief §3.3). Sans elle, la détection de doublon ne trouve presque
     * rien : « 77 123 45 67 », « +221771234567 » et « 00221 77 123 45 67 » sont
     * le même numéro et doivent se comparer à l'identique.
     *
     * Additive et NULLABLE : le numéro saisi reste conservé tel quel pour
     * l'affichage (colonne `telephone`) ; cette colonne-ci ne sert QU'À la
     * comparaison, remplie automatiquement à chaque écriture par le modèle
     * (voir Contact::booted() et Interlocuteur::booted()).
     *
     * Indexée par entreprise : la recherche de doublon interroge toute
     * l'entreprise (l'exception documentée de la §3.1), jamais le seul périmètre
     * d'un agent — l'index colle donc à (entreprise_id, telephone_normalise).
     */
    public function up(): void
    {
        Schema::table('contacts', function (Blueprint $table): void {
            $table->string('telephone_normalise', 30)->nullable()->after('telephone');
            $table->index(['entreprise_id', 'telephone_normalise']);
        });

        Schema::table('interlocuteurs', function (Blueprint $table): void {
            $table->string('telephone_normalise', 30)->nullable()->after('telephone');
            $table->index(['entreprise_id', 'telephone_normalise']);
        });
    }

    public function down(): void
    {
        Schema::table('contacts', function (Blueprint $table): void {
            $table->dropIndex(['entreprise_id', 'telephone_normalise']);
            $table->dropColumn('telephone_normalise');
        });

        Schema::table('interlocuteurs', function (Blueprint $table): void {
            $table->dropIndex(['entreprise_id', 'telephone_normalise']);
            $table->dropColumn('telephone_normalise');
        });
    }
};
