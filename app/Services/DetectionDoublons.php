<?php

namespace App\Services;

use App\Models\Contact;
use App\Models\Entreprise;
use Illuminate\Support\Collection;

/**
 * =====================================================================
 *  SIGNALEMENT ASSISTÉ — JAMAIS AUTOMATIQUE NI CERTAIN (Phase 8 §2.6)
 * =====================================================================
 *
 * Ce service SUGGÈRE des paires à examiner. Il ne fusionne rien, ne bloque rien,
 * n'écrit rien. La décision est humaine, toujours (§2.6, §8) — et ce n'est pas
 * de la prudence de façade : « Pharmacie du Marché » à Mermoz et « Pharmacie du
 * Marché » à Ouakam sont deux officines bien réelles, qu'une fusion automatique
 * aurait écrasées l'une sur l'autre.
 *
 * LES DEUX CONDITIONS SE CUMULENT, comme le §2.6 l'impose :
 *   1. nom proche, ET
 *   2. zone identique ou très proche.
 * Cohérent avec la Phase 3 : ni le nom seul, ni la proximité seule, ne suffit.
 * Le doublon TÉLÉPHONE, lui, reste bloquant à la création (Phase 3) ; ce service
 * couvre exactement ce que ce blocage n'attrape pas — deux numéros différents
 * pour la même cible réelle.
 *
 * LES FICHES SANS ZONE SONT ÉCARTÉES, délibérément. Deux fiches sans zone n'ont
 * pas « la même zone » : elles n'en ont aucune. Les apparier sur le nom seul
 * reviendrait à retomber sur la condition unique que le §2.6 refuse, et
 * signalerait deux officines homonymes de deux quartiers opposés.
 *
 * LE MOT DE LA CIBLE EST RETIRÉ AVANT COMPARAISON (Phase 11). Sans cela,
 * « Pharmacie Fann » et « Pharmacie Yoff » se ressemblent à 77 % — dix des
 * treize caractères sont le mot « pharmacie », qui ne distingue rien puisque
 * TOUTES les fiches le portent. Comparés sur « fann » et « yoff », ils ne se
 * ressemblent plus du tout, ce qui est la vérité.
 * =====================================================================
 */
class DetectionDoublons
{
    /**
     * Mots vides du français, retirés avant comparaison : ils gonflent la
     * ressemblance sans rien dire de l'identité de la cible.
     *
     * @var list<string>
     */
    private const MOTS_VIDES = ['de', 'du', 'des', 'la', 'le', 'les', 'l', 'd', 'a', 'au', 'aux', 'et'];

    /**
     * Les paires à examiner dans une entreprise, la plus ressemblante en tête.
     *
     * @return Collection<int, DoublonPossible>
     */
    public function paires(Entreprise $entreprise): Collection
    {
        $contacts = $this->contactsComparables();

        if ($contacts->count() < 2) {
            return collect();
        }

        $motsDeLaCible = [$entreprise->cible(), $entreprise->cible(pluriel: true)];

        // Empreintes calculées UNE fois par contact, pas à chaque comparaison :
        // la boucle ci-dessous est quadratique, y normaliser les chaînes les
        // recalculerait des milliers de fois.
        $empreintes = $contacts->mapWithKeys(fn (Contact $contact): array => [
            $contact->id => [
                'nom' => $this->normaliserLeNom($contact->nom, $motsDeLaCible),
                'zone' => $this->normaliser($contact->zone),
            ],
        ]);

        $seuilNom = (float) config('piste.doublons.seuil_nom', 0.74);
        $seuilZone = (float) config('piste.doublons.seuil_zone', 0.82);

        $paires = collect();

        // Comparaison deux à deux à l'intérieur des grappes de zones voisines.
        // Le groupement est ce qui rend l'ensemble tenable : sans lui, mille
        // fiches feraient un demi-million de comparaisons de chaînes.
        foreach ($this->grappesDeZones($contacts, $empreintes, $seuilZone) as $grappe) {
            $liste = $grappe->values();

            for ($i = 0; $i < $liste->count(); $i++) {
                for ($j = $i + 1; $j < $liste->count(); $j++) {
                    $a = $liste[$i];
                    $b = $liste[$j];

                    $proximite = $this->ressemblance(
                        $empreintes[$a->id]['nom'],
                        $empreintes[$b->id]['nom'],
                    );

                    if ($proximite >= $seuilNom) {
                        $paires->push(new DoublonPossible($a, $b, $proximite));
                    }
                }
            }
        }

        return $paires
            ->unique(fn (DoublonPossible $paire): string => $paire->cle())
            ->sortByDesc(fn (DoublonPossible $paire): float => $paire->proximite)
            ->values();
    }

    /**
     * Les fiches vivantes et situées d'une entreprise, plafonnées.
     *
     * Le global scope suffit à l'isolation multi-tenant. Aucun `visiblePar` :
     * l'écran est réservé au responsable, qui voit toute son entreprise — c'est
     * même la raison d'être de l'écran, un doublon naît le plus souvent entre
     * DEUX agents qui ne voient pas les fiches l'un de l'autre.
     *
     * @return Collection<int, Contact>
     */
    private function contactsComparables(): Collection
    {
        return Contact::query()
            ->whereNotNull('zone')
            ->where('zone', '!=', '')
            ->with('utilisateur:id,name')
            ->withCount('interactions')
            ->orderBy('id')
            ->limit((int) config('piste.doublons.plafond_contacts', 2000))
            ->get();
    }

    /**
     * Regroupe les contacts par zones voisines.
     *
     * Les zones sont d'abord groupées à l'identique (le cas courant : la saisie
     * est suggérée à partir des zones existantes depuis la Phase 3, donc elles se
     * répètent), puis les groupes dont les LIBELLÉS se ressemblent sont réunis —
     * « Mermoz » et « Mermoz Sacré-Cœur » désignent le même bout de ville.
     *
     * Le rapprochement se fait sur les zones DISTINCTES, dont il y a quelques
     * dizaines, jamais sur les contacts, dont il y a des milliers.
     *
     * @param  Collection<int, Contact>  $contacts
     * @param  Collection<int, array{nom: string, zone: string}>  $empreintes
     * @return Collection<int, Collection<int, Contact>>
     */
    private function grappesDeZones(Collection $contacts, Collection $empreintes, float $seuilZone): Collection
    {
        $parZone = $contacts->groupBy(fn (Contact $contact): string => $empreintes[$contact->id]['zone']);
        $libelles = $parZone->keys()->values();

        // Union-find sur les libellés de zone : « a proche de b » et « b proche
        // de c » placent a, b et c dans la même grappe, ce qu'une simple boucle
        // de paires ne ferait pas.
        $racine = $libelles->mapWithKeys(fn (string $zone): array => [$zone => $zone])->all();

        $chercher = function (string $zone) use (&$racine, &$chercher): string {
            return $racine[$zone] === $zone ? $zone : $racine[$zone] = $chercher($racine[$zone]);
        };

        for ($i = 0; $i < $libelles->count(); $i++) {
            for ($j = $i + 1; $j < $libelles->count(); $j++) {
                if ($this->ressemblance($libelles[$i], $libelles[$j]) >= $seuilZone) {
                    $racine[$chercher($libelles[$j])] = $chercher($libelles[$i]);
                }
            }
        }

        return $parZone
            ->groupBy(fn (Collection $groupe, string $zone): string => $chercher($zone))
            ->map(fn (Collection $grappe): Collection => $grappe->flatten(1))
            ->values();
    }

    /**
     * Ressemblance entre deux chaînes normalisées, de 0 à 1.
     *
     * Trois mesures, dont on garde la plus favorable — chacune rattrape ce que
     * les autres manquent :
     *   - l'INCLUSION de mots : « sahel » dans « sahel mermoz ». Une fiche
     *     enrichie du quartier reste la même officine, et aucune mesure de
     *     distance ne le voit (les longueurs sont trop différentes).
     *   - similar_text : les réécritures et les mots dans le désordre.
     *   - Levenshtein : les fautes de frappe, où similar_text est trop indulgent.
     */
    private function ressemblance(string $a, string $b): float
    {
        if ($a === '' || $b === '') {
            return 0.0;
        }

        if ($a === $b) {
            return 1.0;
        }

        if ($this->motsInclus($a, $b)) {
            return 1.0;
        }

        similar_text($a, $b, $pourcentage);
        $parRessemblance = $pourcentage / 100;

        // levenshtein() plafonne à 255 octets par argument : au-delà, on s'en
        // remet à similar_text seul plutôt que de laisser passer un avertissement.
        $longueur = max(strlen($a), strlen($b));

        if ($longueur > 255) {
            return $parRessemblance;
        }

        return max($parRessemblance, 1 - (levenshtein($a, $b) / $longueur));
    }

    /**
     * Tous les mots de l'un se retrouvent-ils dans l'autre ?
     *
     * Sur les MOTS et non sur la sous-chaîne : « ouakam » est bien inclus dans
     * « ouakam centre », mais « an » l'est aussi dans « fann » sans que cela
     * veuille dire quoi que ce soit.
     */
    private function motsInclus(string $a, string $b): bool
    {
        $motsA = array_filter(explode(' ', $a));
        $motsB = array_filter(explode(' ', $b));

        if ($motsA === [] || $motsB === []) {
            return false;
        }

        return array_diff($motsA, $motsB) === [] || array_diff($motsB, $motsA) === [];
    }

    /**
     * Le nom d'une fiche, débarrassé de ce qui ne la distingue pas : le mot de
     * la cible (« pharmacie ») et les mots vides.
     *
     * Si le nettoyage ne laisse RIEN — une fiche nommée « Pharmacie » tout court
     * — on retombe sur le nom normalisé entier. Comparer deux chaînes vides les
     * déclarerait identiques, et signalerait comme doublons toutes les fiches
     * sans nom propre de la zone.
     *
     * @param  list<string>  $motsDeLaCible
     */
    private function normaliserLeNom(string $nom, array $motsDeLaCible): string
    {
        $normalise = $this->normaliser($nom);

        $aRetirer = array_merge(
            self::MOTS_VIDES,
            array_map(fn (string $mot): string => $this->normaliser($mot), $motsDeLaCible),
        );

        $mots = array_values(array_filter(
            explode(' ', $normalise),
            fn (string $mot): bool => $mot !== '' && ! in_array($mot, $aRetirer, true),
        ));

        return $mots === [] ? $normalise : implode(' ', $mots);
    }

    /**
     * Minuscules, sans accents, sans ponctuation, espaces réduits.
     *
     * « Pharmacie Sacré-Cœur » et « pharmacie sacre coeur » sont la même saisie
     * faite par deux personnes différentes ; c'est le cas le plus fréquent de
     * doublon, et il ne doit pas dépendre d'un tiret ou d'un accent.
     */
    private function normaliser(?string $valeur): string
    {
        $texte = mb_strtolower(trim((string) $valeur));

        // Translittération avant nettoyage : « œ » devient « oe », « é » « e ».
        $translittere = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texte);
        $texte = $translittere === false ? $texte : $translittere;

        $texte = preg_replace('/[^a-z0-9]+/', ' ', mb_strtolower($texte)) ?? '';

        return trim(preg_replace('/\s+/', ' ', $texte) ?? '');
    }
}
