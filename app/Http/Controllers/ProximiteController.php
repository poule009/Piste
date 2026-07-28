<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Services\DistanceVolDOiseau;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * =====================================================================
 *  « AUTOUR DE MOI » — LA VUE LISTE DE LA CARTE (brief Phase 7 §4.4)
 * =====================================================================
 *
 * Les mêmes pharmacies que la carte, de la plus proche à la plus lointaine. On
 * TRIE, on ne résout aucun trajet : ni itinéraire optimal, ni tournée calculée,
 * ni voyageur de commerce (§9). Le commercial décide de son ordre ; ce qu'il ne
 * peut pas faire de tête, c'est classer trente officines par éloignement.
 *
 * Ce tri vit ICI et sur la carte, JAMAIS dans la liste de contacts de la Phase 3
 * (§4.4) : deux listes de pharmacies avec des tris différents seraient déjà de
 * trop ; deux listes avec les mêmes tris seraient le même écran en double.
 *
 * ---------------------------------------------------------------------
 *  LA POSITION EST REÇUE, JAMAIS RETENUE (§4.6)
 * ---------------------------------------------------------------------
 *
 * Le tri a besoin d'un point de départ, et ce point n'est connu que du
 * navigateur. Il arrive donc en paramètres `lat` et `lon`, le temps d'UNE
 * requête. Ce qu'on en fait, exhaustivement : un calcul, un tri, une réponse.
 *
 * Ce qu'on n'en fait à AUCUN moment : l'écrire en base — aucune table n'a de
 * colonne pour ça et cette phase n'en ajoute pas —, la mettre en session, la
 * mémoriser en cache, en tirer un historique de déplacement. Le refus du traçage
 * est constant depuis la Phase 1 ; il tient parce que rien n'est écrit, pas
 * parce qu'on promet de ne pas regarder.
 *
 * Reste une trace hors de notre portée : les journaux d'accès du serveur, qui
 * consignent l'URL complète et donc ces deux nombres. C'est le prix d'un tri
 * calculé côté serveur — assumé plutôt que caché, en échange d'un écran qui
 * fonctionne sans JavaScript et d'un tri qu'on peut réellement tester.
 */
class ProximiteController extends Controller
{
    public function __invoke(Request $request, DistanceVolDOiseau $distances): View
    {
        $user = $request->user();

        $depuis = $this->positionDemandee($request);

        $contacts = Contact::query()
            ->visiblePar($user)
            ->avecPosition()
            ->with(['tacheOuverteUrgente', 'derniereInteraction'])
            ->orderBy('nom')
            ->get();

        // Sans position : pas de tri par distance, pas de distance affichée (§4.4).
        // La liste reste rendue — alphabétique, l'ordre qu'on peut tenir sans rien
        // savoir de l'utilisateur —, et l'écran propose d'activer la localisation.
        // Une liste ordonnée autrement vaut mieux qu'un écran vide.
        if ($depuis === null) {
            return view('carte.proximite', [
                'contacts' => $contacts,
                'distances' => collect(),
                'position' => false,
            ]);
        }

        [$latitude, $longitude] = $depuis;

        // Distances calculées en mémoire puis tri : voir [[DistanceVolDOiseau]]
        // pour la raison de ne pas descendre ce calcul en SQL.
        $mesures = $contacts->mapWithKeys(fn (Contact $contact): array => [
            $contact->id => $distances->entre(
                $latitude, $longitude,
                (float) $contact->latitude, (float) $contact->longitude,
            ),
        ]);

        return view('carte.proximite', [
            // `sortBy` conserve l'ordre d'entrée à valeur égale (tri stable) :
            // deux pharmacies à la même distance restent classées par nom.
            'contacts' => $contacts->sortBy(fn (Contact $c): float => $mesures[$c->id])->values(),
            'distances' => $mesures,
            'position' => true,
        ]);
    }

    /**
     * Le point de départ, ou null s'il n'est pas exploitable.
     *
     * Validation SILENCIEUSE, sans message ni redirection : des coordonnées
     * absentes ou aberrantes ne sont pas une faute de saisie de l'utilisateur —
     * il n'a rien tapé, c'est son téléphone qui a répondu ou non. L'écran retombe
     * alors sur le cas « sans position », qui est prévu et lisible.
     *
     * @return array{0: float, 1: float}|null
     */
    private function positionDemandee(Request $request): ?array
    {
        $latitude = $request->query('lat');
        $longitude = $request->query('lon');

        if (! is_numeric($latitude) || ! is_numeric($longitude)) {
            return null;
        }

        $latitude = (float) $latitude;
        $longitude = (float) $longitude;

        if (abs($latitude) > 90 || abs($longitude) > 180) {
            return null;
        }

        return [$latitude, $longitude];
    }
}
