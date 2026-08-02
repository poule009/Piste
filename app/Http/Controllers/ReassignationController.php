<?php

namespace App\Http\Controllers;

use App\Enums\StatutContact;
use App\Http\Requests\ReassignationRequest;
use App\Models\Contact;
use App\Models\User;
use App\Services\Reassignation;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * La réassignation, ses deux points d'entrée et son écran (Phase 8 §2.4).
 *
 *   - `unContact` : le champ propriétaire d'une fiche, réservé au responsable.
 *   - `lot`       : la sélection multiple de la vue d'équipe.
 * Le troisième chemin — la désactivation groupée (§2.3) — passe par
 * [[AgentController]], mais aboutit au MÊME service.
 *
 * =====================================================================
 *  POURQUOI UN ÉCRAN DE CONTACTS À PART (§0.1)
 * =====================================================================
 *
 * `index()` sert « Tous les contacts » du mode pilotage : la vue globale de
 * l'équipe, avec ses cases à cocher et son filtre par agent. Elle est DISTINCTE
 * de /contacts, la liste de prospection du responsable, et ce n'est pas une
 * duplication.
 *
 * Le §0.1 est explicite : on ne mélange jamais les deux navigations. /contacts
 * est un écran du mode terrain — bottom nav, mobile, la liste avec laquelle le
 * responsable prospecte lui-même. Y brancher l'entrée « Tous les contacts » de la
 * nav verticale ferait sortir du mode pilotage à chaque clic, sans retour
 * visible. Les données affichées se recoupent (un responsable voit déjà toute
 * son entreprise depuis la Phase 3) ; les gestes proposés, non.
 */
class ReassignationController extends Controller
{
    private const PAR_PAGE = 30;

    /**
     * La vue d'équipe : toutes les fiches de l'entreprise, filtrables par agent
     * et par statut, cochables pour une réassignation par lot.
     *
     * Aucun `visiblePar` : l'écran est derrière le middleware `responsable`, et
     * un responsable voit toute son entreprise. Le global scope reste la seule
     * barrière nécessaire, mais elle est indispensable — c'est elle qui empêche
     * de lister les fiches d'un autre client.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $agentId = $request->integer('agent') ?: null;
        $statut = StatutContact::tryFrom((string) $request->query('statut'));

        $contacts = Contact::query()
            ->with('utilisateur:id,name')
            ->when($agentId !== null, fn (Builder $q) => $q->where('utilisateur_id', $agentId))
            ->when($statut !== null, fn (Builder $q) => $q->where('statut', $statut->value))
            ->orderBy('nom')
            ->paginate(self::PAR_PAGE)
            ->withQueryString();

        return view('responsable.contacts', [
            'contacts' => $contacts,
            'agents' => $this->agentsActifs($request),
            'agentId' => $agentId,
            'statut' => $statut,
        ]);
    }

    /**
     * Change le propriétaire d'UNE fiche, depuis sa fiche (§2.4).
     *
     * Le contact est résolu par une requête scopée à l'entreprise (global scope)
     * : une fiche d'un autre client donne un 404, conformément au §6.
     */
    public function unContact(ReassignationRequest $request, string $contact, Reassignation $service): RedirectResponse
    {
        $fiche = Contact::query()->findOrFail($contact);
        $this->authorize('reassigner', $fiche);

        $destinataire = $this->destinataire($request);
        $service->unContact($fiche, $destinataire);

        return redirect()
            ->route('contacts.show', $fiche)
            ->with('status', 'contact-reassigne')
            ->with('reassigne_vers', $destinataire->name);
    }

    /**
     * Réassigne une sélection de fiches à un même agent (§2.4).
     *
     * Les identifiants soumis sont RÉSOLUS avant d'être utilisés, jamais passés
     * tels quels à une mise à jour de masse : le global scope écarte ceux d'une
     * autre entreprise. Un identifiant hors périmètre n'échoue pas bruyamment —
     * il n'entre simplement jamais dans le lot, et le décompte affiché porte sur
     * ce qui a réellement bougé.
     */
    public function lot(ReassignationRequest $request, Reassignation $service): RedirectResponse
    {
        $identifiants = $request->identifiantsDeFiches();

        if ($identifiants === []) {
            return back()->withErrors(['contacts' => 'Sélectionnez au moins une fiche à réassigner.']);
        }

        $fiches = Contact::query()->whereKey($identifiants)->get();

        $fiches->each(fn (Contact $fiche) => $this->authorize('reassigner', $fiche));

        $destinataire = $this->destinataire($request);
        $deplacees = $service->unLot($fiches, $destinataire);

        return redirect()
            ->route('responsable.contacts')
            ->with('status', 'lot-reassigne')
            ->with('lot_nombre', $deplacees)
            ->with('reassigne_vers', $destinataire->name);
    }

    /**
     * Le destinataire validé, résolu DANS l'entreprise du responsable.
     *
     * La validation ([[App\Rules\AgentActifDeLEntreprise]]) a déjà garanti qu'il
     * est actif et de la bonne entreprise ; on le résout avec les mêmes filtres
     * plutôt qu'avec un `User::find()` nu, pour que le jour où la validation
     * changerait, la résolution ne devienne pas silencieusement permissive.
     */
    private function destinataire(ReassignationRequest $request): User
    {
        return User::query()
            ->deLEntreprise($request->user()->entreprise_id)
            ->actifs()
            ->findOrFail($request->validated('proprietaire_id'));
    }

    /**
     * @return Collection<int, User>
     */
    private function agentsActifs(Request $request): Collection
    {
        return User::query()
            ->deLEntreprise($request->user()->entreprise_id)
            ->actifs()
            ->orderBy('name')
            ->get(['id', 'name']);
    }
}
