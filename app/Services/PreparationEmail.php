<?php

namespace App\Services;

use App\Models\Contact;
use App\Models\Interlocuteur;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * =====================================================================
 *  POINT DE VÉRITÉ UNIQUE DE LA PRÉPARATION D'UN EMAIL (brief §3.3, §3.6)
 * =====================================================================
 *
 * Deux responsabilités, et deux seulement :
 *   1. résoudre les variables d'un sujet ou d'un corps de modèle ;
 *   2. construire le lien `mailto:` correctement encodé.
 *
 * Rien de plus : Piste N'ENVOIE AUCUN EMAIL (§2). Ce service prépare un texte et
 * une URL, l'application mail du téléphone fait le reste, depuis l'adresse
 * personnelle du commercial. Il n'y a donc ici ni transport, ni file d'attente,
 * ni statut d'envoi — et aucune écriture dans `emails_envoyes`, table laissée en
 * sommeil pour une évolution future.
 */
class PreparationEmail
{
    /**
     * Les TROIS variables du produit, pas davantage (§3.3). Cette liste est aussi
     * ce que l'écran d'édition d'un modèle propose : un seul endroit à faire
     * évoluer si une quatrième variable devait exister un jour.
     *
     * `{etablissement}` et NON le mot configurable de l'entreprise (Phase 11
     * §2.5) : une variable dont le nom changerait d'un compte à l'autre ferait
     * qu'un modèle recopié ailleurs cesserait d'être résolu, sans que personne
     * ne comprenne pourquoi. Le vocabulaire habille l'interface ; il ne touche
     * pas au langage des modèles, qui reste universel.
     *
     * @var list<string>
     */
    public const VARIABLES = ['interlocuteur', 'etablissement', 'moi'];

    /**
     * Valeurs des variables pour un envoi donné.
     *
     * L'interlocuteur est nullable : on peut écrire à une adresse sans que la
     * personne porte un nom (cas rare, §3.3).
     *
     * @return array<string, string|null>
     */
    public function valeurs(Contact $contact, ?Interlocuteur $interlocuteur, User $moi): array
    {
        return [
            'interlocuteur' => $interlocuteur?->nom,
            'etablissement' => $contact->nom,
            'moi' => $moi->name,
        ];
    }

    /**
     * Remplace les variables d'un texte.
     *
     * DEUX règles, volontairement traitées par le même passage :
     *
     *  - une variable INCONNUE (`{devis}`) est laissée telle quelle : le modèle
     *    appartient à l'utilisateur, on ne mange pas silencieusement un morceau
     *    de son texte sous prétexte qu'il ressemble à une variable ;
     *  - une variable CONNUE mais SANS VALEUR (interlocuteur sans nom) est elle
     *    aussi laissée telle quelle, donc VISIBLE et repérable dans l'aperçu
     *    (§3.3, §7). Un blanc silencieux produirait « Bonjour ,  » et partirait
     *    tel quel chez le prospect ; `{interlocuteur}` en toutes lettres se
     *    remarque avant d'ouvrir l'app mail. Ce n'est jamais bloquant.
     *
     * Le remplacement est fait en UN passage (preg_replace_callback) et non par
     * str_replace successifs : une valeur qui contiendrait elle-même « {moi} »
     * — un nom d'établissement facétieux — ne doit pas être re-remplacée au tour
     * suivant.
     *
     * @param  array<string, string|null>  $valeurs
     */
    public function resoudre(string $texte, array $valeurs): string
    {
        return preg_replace_callback(
            '/\{([a-z_]+)\}/',
            function (array $trouve) use ($valeurs): string {
                $valeur = $valeurs[$trouve[1]] ?? null;

                // blank() couvre le null ET la chaîne vide : dans les deux cas
                // la variable reste affichée à l'écran.
                return blank($valeur) ? $trouve[0] : $valeur;
            },
            $texte,
        );
    }

    /**
     * Les variables CONNUES qu'un texte déjà résolu contient encore — donc
     * celles restées sans valeur (§3.3, §7).
     *
     * Ne remonte que les variables du produit : un `{devis}` écrit à la main
     * n'est pas un blanc à combler, c'est du texte que l'utilisateur assume.
     * Signaler tout ce qui ressemble à une accolade transformerait l'aide en
     * bruit, et une aide bruyante finit ignorée le jour où elle a raison.
     *
     * @return Collection<int, string>
     */
    public function variablesNonResolues(string $texte): Collection
    {
        return collect(self::VARIABLES)
            ->map(fn (string $variable): string => '{'.$variable.'}')
            ->filter(fn (string $jeton): bool => str_contains($texte, $jeton))
            ->values();
    }

    /**
     * Le lien `mailto:` (§3.6).
     *
     * rawurlencode et non urlencode : ce dernier code l'espace en « + », ce qui
     * est la règle des formulaires HTML, pas celle des URL `mailto:` (RFC 6068).
     * Un sujet accentué y arriverait avec des « + » à la place des espaces.
     * Les sauts de ligne du corps deviennent %0A, les accents leur forme UTF-8
     * percent-encodée : c'est ce que les applications mail attendent.
     *
     * L'adresse elle-même n'est PAS encodée — le « @ » et les points en font
     * partie ; sa validité est garantie en amont par la validation du champ.
     *
     * Aucune limite de longueur n'est imposée : certains environnements
     * tronquent les `mailto:` très longs, mais un lien tronqué reste réparable
     * dans l'app mail, alors qu'un envoi bloqué ne l'est pas (§7).
     */
    public function mailto(string $destinataire, string $sujet, string $corps): string
    {
        $parametres = http_build_query(
            ['subject' => $sujet, 'body' => $corps],
            arg_separator: '&',
            encoding_type: PHP_QUERY_RFC3986,
        );

        return 'mailto:'.$destinataire.'?'.$parametres;
    }
}
