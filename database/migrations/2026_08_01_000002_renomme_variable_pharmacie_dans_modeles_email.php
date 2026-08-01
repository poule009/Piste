<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * La variable d'email devient neutre (Phase 11 §2.5).
     *
     * `{pharmacie}` → `{etablissement}`. Le moteur de résolution
     * ([[PreparationEmail]]) ne change pas de fonctionnement ; seul le nom de la
     * variable change, et il ne dépendra JAMAIS du secteur de l'entreprise —
     * sinon un modèle changerait de sens en changeant de compte.
     *
     * Cette migration de données existe pour les modèles DÉJÀ écrits en Phase 6 :
     * sans elle, un `{pharmacie}` resté dans un texte ne serait plus reconnu,
     * partirait tel quel chez le prospect, et l'utilisateur n'y pourrait rien.
     * Elle passe sur TOUS les modèles, toutes entreprises confondues.
     *
     * REPLACE() plutôt qu'une boucle PHP : une seule requête, et le même SQL
     * fonctionne sur SQLite, MySQL et PostgreSQL. Les modèles sans occurrence
     * sont réécrits à l'identique.
     */
    public function up(): void
    {
        $this->remplacer('{pharmacie}', '{etablissement}');
    }

    /**
     * Le retour en arrière rétablit `{pharmacie}` : sans cela, un rollback
     * laisserait des modèles porteurs d'une variable que l'ancien moteur ne
     * saurait pas résoudre.
     */
    public function down(): void
    {
        $this->remplacer('{etablissement}', '{pharmacie}');
    }

    private function remplacer(string $ancien, string $nouveau): void
    {
        DB::table('modeles_email')->update([
            'sujet' => DB::raw($this->expression('sujet', $ancien, $nouveau)),
            'corps' => DB::raw($this->expression('corps', $ancien, $nouveau)),
        ]);
    }

    private function expression(string $colonne, string $ancien, string $nouveau): string
    {
        $grammaire = DB::connection()->getQueryGrammar();

        return sprintf(
            'replace(%s, %s, %s)',
            $grammaire->wrap($colonne),
            $this->litteral($ancien),
            $this->litteral($nouveau),
        );
    }

    private function litteral(string $valeur): string
    {
        return "'".str_replace("'", "''", $valeur)."'";
    }
};
