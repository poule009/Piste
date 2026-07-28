<?php

namespace App\Http\Controllers;

use App\Enums\StatutContact;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * =====================================================================
 *  LA CARTE — UN OUTIL DE SUIVI, PAS UN ANNUAIRE DE LIEUX (brief §2)
 * =====================================================================
 *
 * La carte ne montre QUE les pharmacies déjà enregistrées par l'utilisateur et
 * qui portent une position. Piste n'a aucune base des officines réelles : il ne
 * connaît que ce qui a été saisi sur le terrain. Deux conséquences directes, qui
 * ne sont pas des manques :
 *
 *   - aucune pharmacie « non enregistrée » n'apparaît, parce qu'elle n'existe
 *     pas dans Piste ;
 *   - taper un endroit vide de la carte ne crée rien : une pharmacie se crée
 *     devant sa porte, avec le GPS capté sur place (Phase 3).
 *
 * Une pharmacie créée en tournée rejoint la carte au prochain affichage. Aucune
 * synchronisation temps réel à construire, aucune à maintenir.
 *
 * Isolation, comme partout ailleurs : Contact::visiblePar dans CHAQUE requête —
 * un agent ne voit que les siennes, un responsable celles de son entreprise. La
 * carte n'a aucune exception à cette règle, et [[CarteAccesTest]] échoue si le
 * filtre est retiré.
 */
class CarteController extends Controller
{
    /**
     * L'écran de carte : une coquille, que le JS remplit.
     *
     * Ce contrôleur ne rend AUCUN marqueur dans le HTML — ils viennent de
     * `carte.donnees`, en JSON. Motif : la position de l'utilisateur n'est connue
     * que du navigateur (§4.6), le cadrage initial se décide donc côté client, et
     * un HTML qui contiendrait déjà les marqueurs devrait être rejeté au premier
     * filtre. Une seule origine pour les points, une seule chose à tester.
     *
     * Ce que le serveur rend, en revanche : les filtres, les zones réellement
     * présentes, et le compte des pharmacies SANS position — qui doit être lisible
     * même si Leaflet ne démarre jamais.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $zone = $this->zoneDemandee($request, $user);
        $statut = StatutContact::tryFrom((string) $request->query('statut'));

        return view('carte.index', [
            'zone' => $zone,
            'statut' => $statut,
            'zones' => $this->zonesConnues($user),

            // Une pharmacie sans GPS n'est pas escamotée : elle est comptée, et
            // la mention mène à sa liste (§4.7). Ce compte ignore VOLONTAIREMENT
            // les filtres de zone et de statut — il dit « il vous manque des
            // positions », un fait qui ne dépend pas de ce qu'on regarde.
            'nbSansPosition' => Contact::query()->visiblePar($user)->sansPosition()->count(),

            // Distingue « rien à afficher, jamais » de « rien à afficher AVEC ce
            // filtre » : deux écrans vides très différents (§7).
            'nbSitueesEnTout' => Contact::query()->visiblePar($user)->avecPosition()->count(),
        ]);
    }

    /**
     * Les marqueurs, au format léger, pour alimenter Leaflet (§6).
     *
     * Filtré par rôle ET par les filtres actifs. Aucune coordonnée d'utilisateur
     * n'entre ici : le serveur ne sait pas où se trouve le commercial et n'a pas
     * à le savoir (§4.6). Les distances sont calculées sur l'appareil, à partir
     * de ces points.
     */
    public function donnees(Request $request): JsonResponse
    {
        $user = $request->user();

        $contacts = $this->requeteFiltree($request, $user)
            ->avecPosition()
            ->with(['tacheOuverteUrgente', 'derniereInteraction'])
            ->orderBy('nom')
            ->get();

        return response()->json([
            'marqueurs' => $contacts->map(fn (Contact $contact): array => [
                'id' => $contact->id,
                'nom' => $contact->nom,
                'zone' => $contact->zone,

                // Nombres, jamais chaînes : le cast `decimal:6` rend un texte,
                // que Leaflet accepterait au petit bonheur.
                'lat' => (float) $contact->latitude,
                'lon' => (float) $contact->longitude,

                // Couleur du marqueur (§4.2) — le retard y prime sur le statut.
                'ton' => $contact->tonCarte(),

                // Les DEUX badges de la carte-info, comme en tête de fiche : la
                // relance quand il y en a une, et le statut toujours. Des libellés
                // et des tons, jamais des classes CSS : le design system reste
                // dans les vues, ce JSON ne transporte que du sens.
                ...$this->badgeRelance($contact),
                'statut' => $contact->badgeStatut()['texte'],
                'statutTon' => $contact->badgeStatut()['ton'],

                'derniere' => $this->derniereLigne($contact),
                'fiche' => route('contacts.show', $contact),
                'itineraire' => $contact->lienItineraire(),
            ])->all(),
        ]);
    }

    /**
     * Les pharmacies que la carte ne peut pas porter (§4.7).
     *
     * Elles ne sont pas masquées en silence : de là, l'utilisateur ouvre chaque
     * fiche et ajoute la position quand il y sera, par la reprise de position de
     * la Phase 3. C'est un rattrapage, pas une corvée à solder d'un coup.
     */
    public function sansPosition(Request $request): View
    {
        $user = $request->user();

        return view('carte.sans-position', [
            'contacts' => Contact::query()
                ->visiblePar($user)
                ->sansPosition()
                ->with(['tacheOuverteUrgente', 'derniereInteraction'])
                ->orderBy('nom')
                ->get(),
        ]);
    }

    /**
     * La requête de base : visible par l'utilisateur, puis filtrée par zone et
     * par statut. Partagée par l'écran et les données, pour que les deux ne
     * puissent pas diverger.
     *
     * Filtres TOLÉRANTS, comme en Phase 3 : une valeur inattendue retombe sur le
     * défaut sans message d'erreur. Un filtre est un confort, pas un formulaire.
     */
    private function requeteFiltree(Request $request, User $user): Builder
    {
        $zone = $this->zoneDemandee($request, $user);
        $statut = StatutContact::tryFrom((string) $request->query('statut'));

        return Contact::query()
            ->visiblePar($user)
            ->when($zone !== null, fn (Builder $q) => $q->where('zone', $zone))
            ->when($statut !== null, fn (Builder $q) => $q->where('statut', $statut->value));
    }

    /**
     * La zone demandée, à condition qu'elle EXISTE chez cet utilisateur.
     *
     * La zone est un texte libre depuis la Phase 2 : on ne peut pas la valider
     * contre une énumération. On la valide donc contre la réalité — les valeurs
     * réellement saisies — ce qui écarte au passage toute zone tapée dans l'URL
     * pour sonder l'existence d'un quartier chez un collègue.
     */
    private function zoneDemandee(Request $request, User $user): ?string
    {
        $zone = trim((string) $request->query('zone'));

        return $this->zonesConnues($user)->contains($zone) ? $zone : null;
    }

    /**
     * Les zones réellement présentes chez CET utilisateur (§4.8).
     *
     * Scopé par visiblePar, contrairement aux suggestions de saisie de la Phase 3
     * qui balaient l'entreprise entière : là il s'agissait d'harmoniser
     * l'orthographe des quartiers entre collègues, ici de filtrer une carte qui
     * ne montre que ses propres pharmacies. Proposer « Ouakam » à qui n'y a
     * aucune officine ne donnerait qu'une carte vide.
     *
     * @return Collection<int, string>
     */
    private function zonesConnues(User $user): Collection
    {
        return Contact::query()
            ->visiblePar($user)
            ->whereNotNull('zone')
            ->where('zone', '!=', '')
            ->distinct()
            ->orderBy('zone')
            ->pluck('zone');
    }

    /**
     * Le badge de relance de la carte-info, ou deux nulls quand il n'y en a pas.
     *
     * Mêmes libellés qu'en tête de fiche (Phase 3 §9) — « En retard · 3j »,
     * « Aujourd'hui » — parce que c'est la MÊME information : la voir écrite
     * autrement d'un écran à l'autre ferait douter qu'il s'agisse de la même
     * relance.
     *
     * @return array{relance: string|null, relanceTon: string|null}
     */
    private function badgeRelance(Contact $contact): array
    {
        $relance = $contact->apercuRelance();

        if ($relance === null) {
            return ['relance' => null, 'relanceTon' => null];
        }

        return $relance['etat'] === 'retard'
            ? ['relance' => 'En retard · '.$relance['jours'].'j', 'relanceTon' => 'rouge']
            : ['relance' => "Aujourd'hui", 'relanceTon' => 'amber'];
    }

    /**
     * La ligne « dernière visite » de la carte-info — de quoi décider, pas de
     * quoi tout relire (§4.3). Null quand la pharmacie n'a aucun historique :
     * l'affichage le dira à sa façon plutôt que d'inventer une phrase.
     */
    private function derniereLigne(Contact $contact): ?string
    {
        $derniere = $contact->derniereInteraction;

        if ($derniere === null) {
            return null;
        }

        $ligne = $derniere->type->libelle().' le '.$derniere->date_evenement->format('d/m');

        return filled($derniere->note)
            ? $ligne.' — '.$derniere->note
            : $ligne.'.';
    }
}
