<?php

namespace App\Http\Controllers;

use App\Enums\StatutContact;
use App\Http\Requests\ContactStoreRequest;
use App\Http\Requests\ContactUpdateRequest;
use App\Models\Contact;
use App\Models\Interaction;
use App\Models\User;
use App\Services\NormalisationTelephone;
use App\Services\RechercheDoublon;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Les contacts (pharmacies) — cœur de la Phase 3.
 *
 * Point de vigilance central (brief §3.1) : le filtre par agent n'est PAS
 * automatique. CHAQUE lecture passe par Contact::visiblePar($user), qui limite un
 * agent à ses propres contacts et laisse un responsable voir toute l'entreprise.
 * Un identifiant hors de ce périmètre produit un 404 (findOrFail sur une requête
 * déjà scopée), jamais un 403 qui confirmerait l'existence (§5, §7).
 *
 * La seule requête qui interroge au-delà du périmètre de l'agent est la détection
 * de doublon — isolée dans [[App\Services\RechercheDoublon]].
 */
class ContactController extends Controller
{
    private const TRIS = ['recents', 'anciens', 'nom'];

    private const PAR_PAGE = 20;

    /**
     * Liste des contacts visibles, filtrée, triée, paginée par blocs de vingt.
     *
     * Aucune requête N+1 : la relance urgente et la dernière interaction (pour le
     * badge et l'aperçu) sont chargées en eager loading.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        // Filtre & tri tolérants : toute valeur inattendue retombe silencieusement
        // sur le défaut, sans erreur affichée (§6).
        $statut = StatutContact::tryFrom((string) $request->query('statut'));
        $tri = in_array($request->query('tri'), self::TRIS, true) ? $request->query('tri') : 'recents';
        $terme = mb_substr(trim((string) $request->query('q', '')), 0, 100);

        $requete = Contact::query()
            ->visiblePar($user)
            ->with(['tacheOuverteUrgente', 'derniereInteraction'])
            ->when($statut !== null, fn (Builder $q) => $q->where('statut', $statut->value))
            ->when($terme !== '', fn (Builder $q) => $this->appliquerRecherche($q, $terme));

        $this->appliquerTri($requete, $tri);

        $contacts = $requete->paginate(self::PAR_PAGE)->withQueryString();

        // Défilement infini : les pages suivantes ne renvoient que les lignes,
        // que le JS ajoute à la suite. La 1re page rend l'écran complet.
        if ($request->query('fragment') === 'liste') {
            return view('contacts._rows', ['contacts' => $contacts]);
        }

        // État vide : trois causes distinctes, trois messages (§8). Le total
        // n'est calculé que pour le cas « filtre sans résultat », le seul qui
        // l'affiche (« vous avez N contacts, mais aucun … »).
        $vide = $contacts->total() === 0;
        $totalVisible = ($vide && $statut !== null && $terme === '')
            ? Contact::query()->visiblePar($user)->count()
            : null;

        return view('contacts.index', [
            'contacts' => $contacts,
            'statut' => $statut,
            'tri' => $tri,
            'terme' => $terme,
            'totalVisible' => $totalVisible,
        ]);
    }

    /**
     * Formulaire de création. Les suggestions de zone proviennent des valeurs
     * déjà saisies dans l'ENTREPRISE (au-delà du périmètre de l'agent, pour que
     * le filtre reste cohérent d'un commercial à l'autre), d'où l'absence de
     * visiblePar ici — c'est une donnée d'entreprise, pas un contact exposé.
     */
    public function create(): View
    {
        return view('contacts.create', [
            'zones' => $this->zonesConnues(),
        ]);
    }

    /**
     * Enregistre un contact.
     *
     * Le propriétaire est l'utilisateur connecté (jamais la requête) ; le statut
     * reste à son défaut `nouveau` ; l'entreprise est reprise du propriétaire par
     * le modèle. Une re-vérification serveur du doublon téléphone double le
     * contrôle JS (contournable, ou silencieusement échoué) : c'est la barrière
     * qui fait foi.
     */
    public function store(ContactStoreRequest $request): RedirectResponse
    {
        $user = $request->user();
        $donnees = $request->validated();

        if ($redirection = $this->bloquerSiDoublonTelephone($donnees['telephone'] ?? null, $user)) {
            return $redirection;
        }

        $contact = new Contact($donnees);
        $contact->utilisateur_id = $user->id;
        $contact->save();

        return redirect()
            ->route('contacts.show', $contact)
            ->with('status', 'contact-cree');
    }

    /**
     * Fiche d'un contact : moyens de contact, interlocuteurs, et les cinq
     * dernières lignes d'historique avec un lien vers le reste.
     */
    public function show(Request $request, string $contact): View
    {
        $user = $request->user();

        $contact = Contact::query()
            ->visiblePar($user)
            ->with(['interlocuteurs', 'tacheOuverteUrgente'])
            ->withCount('taches')
            ->findOrFail($contact);

        $this->authorize('view', $contact);

        $interactions = $contact->interactions()
            ->orderByDesc('date_evenement')
            ->limit(5)
            ->get();

        return view('contacts.show', [
            'contact' => $contact,
            'interactions' => $interactions,
            'totalInteractions' => $contact->interactions()->count(),
        ]);
    }

    /**
     * Formulaire de modification. On charge les compteurs d'enfants pour que la
     * confirmation de suppression puisse annoncer ce qui disparaîtra (§3.7).
     */
    public function edit(Request $request, string $contact): View
    {
        $user = $request->user();

        $contact = Contact::query()
            ->visiblePar($user)
            ->withCount(['interactions', 'interlocuteurs', 'taches'])
            ->findOrFail($contact);

        $this->authorize('update', $contact);

        return view('contacts.edit', ['contact' => $contact]);
    }

    public function update(ContactUpdateRequest $request, string $contact): RedirectResponse
    {
        $user = $request->user();

        $contact = Contact::query()->visiblePar($user)->findOrFail($contact);
        $this->authorize('update', $contact);

        $donnees = $request->validated();

        // En modification, tout doublon bloque avec une erreur sur le champ (on
        // n'ouvre pas une autre fiche comme à la création) : collision avec un
        // autre de MES contacts, ou avec celui d'un collègue.
        if (filled($donnees['telephone'] ?? null)) {
            $doublon = app(RechercheDoublon::class)
                ->telephoneOfficine($donnees['telephone'], $user, $contact->id);

            if ($doublon->existe()) {
                return back()->withInput()->withErrors([
                    'telephone' => $doublon->estCollegue()
                        ? 'Ce contact est déjà suivi par quelqu\'un de votre entreprise. Rapprochez-vous de votre responsable.'
                        : 'Ce numéro est déjà enregistré sur un autre de vos contacts.',
                ]);
            }
        }

        // Le statut n'est jamais dans $donnees : il reste inchangé (§3.4).
        $contact->update($donnees);

        return redirect()
            ->route('contacts.show', $contact)
            ->with('status', 'contact-modifie');
    }

    /**
     * Suppression réversible (le masquage en cascade est câblé dans le modèle).
     * On flashe le nom et l'identifiant pour le bandeau d'annulation de la liste.
     */
    public function destroy(Request $request, string $contact): RedirectResponse
    {
        $user = $request->user();

        $contact = Contact::query()->visiblePar($user)->findOrFail($contact);
        $this->authorize('delete', $contact);

        $nom = $contact->nom;
        $id = $contact->id;
        $contact->delete();

        return redirect()
            ->route('contacts.index')
            ->with('contact_supprime_id', $id)
            ->with('contact_supprime_nom', $nom);
    }

    /**
     * Annule une suppression depuis le bandeau. Le contact restauré ramène ses
     * enfants (cascade de restauration, câblée dans le modèle) puis on retourne
     * sur sa fiche.
     */
    public function restore(Request $request, string $contact): RedirectResponse
    {
        $user = $request->user();

        $contact = Contact::query()
            ->visiblePar($user)
            ->onlyTrashed()
            ->findOrFail($contact);

        $this->authorize('restore', $contact);

        $contact->restore();

        return redirect()
            ->route('contacts.show', $contact)
            ->with('status', 'contact-restaure');
    }

    /**
     * Applique la recherche : nom et zone en correspondance partielle, téléphone
     * après normalisation — pour retrouver un numéro saisi sous une forme
     * différente de celle enregistrée (§6).
     */
    private function appliquerRecherche(Builder $query, string $terme): Builder
    {
        $like = '%'.addcslashes($terme, '%_\\').'%';
        $normalise = app(NormalisationTelephone::class)->normaliser($terme);

        return $query->where(function (Builder $sous) use ($like, $normalise): void {
            $sous->where('nom', 'like', $like)
                ->orWhere('zone', 'like', $like);

            if ($normalise !== null) {
                $sous->orWhere('telephone_normalise', 'like', '%'.$normalise.'%');
            }
        });
    }

    /**
     * Tri : « récents d'abord » (activité la plus récente) par défaut, « anciens
     * d'abord », ou « nom A → Z ». L'activité est la date d'événement de la
     * dernière interaction, via une sous-requête corrélée (pas de N+1, pas de
     * jointure qui dédoublerait les lignes).
     */
    private function appliquerTri(Builder $query, string $tri): void
    {
        $derniereActivite = Interaction::query()
            ->select('date_evenement')
            ->whereColumn('interactions.contact_id', 'contacts.id')
            ->orderByDesc('date_evenement')
            ->limit(1);

        match ($tri) {
            'nom' => $query->orderBy('nom'),
            'anciens' => $query->orderBy($derniereActivite)->orderBy('contacts.created_at'),
            default => $query->orderByDesc($derniereActivite)->orderByDesc('contacts.created_at'),
        };
    }

    /**
     * Renvoie une redirection à opposer si le téléphone est un doublon, ou null
     * s'il n'y a rien à bloquer. Deux cas (§7) :
     *   - c'est un de MES contacts → on ouvre sa fiche existante ;
     *   - c'est celui d'un collègue → blocage, message renvoyant au responsable,
     *     AUCUN détail sur le contact existant.
     */
    private function bloquerSiDoublonTelephone(?string $telephone, User $user, ?int $ignorerId = null): ?RedirectResponse
    {
        if (blank($telephone)) {
            return null;
        }

        $doublon = app(RechercheDoublon::class)->telephoneOfficine($telephone, $user, $ignorerId);

        if ($doublon->estMien()) {
            return redirect()
                ->route('contacts.show', $doublon->contact)
                ->with('status', 'doublon-mien');
        }

        if ($doublon->estCollegue()) {
            return back()->withInput()->withErrors([
                'telephone' => 'Ce contact est déjà suivi par quelqu\'un de votre entreprise. Rapprochez-vous de votre responsable.',
            ]);
        }

        return null;
    }

    /**
     * Zones déjà utilisées dans l'entreprise, pour les suggestions de saisie.
     *
     * @return Collection<int, string>
     */
    private function zonesConnues(): Collection
    {
        return Contact::query()
            ->whereNotNull('zone')
            ->where('zone', '!=', '')
            ->distinct()
            ->orderBy('zone')
            ->pluck('zone');
    }
}
