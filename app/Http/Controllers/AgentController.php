<?php

namespace App\Http\Controllers;

use App\Exceptions\DesactivationIncomplete;
use App\Http\Requests\AgentUpdateRequest;
use App\Http\Requests\DesactivationAgentRequest;
use App\Models\User;
use App\Services\DesactivationAgent;
use App\Services\MotDePasseProvisoire;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * Gestion des comptes de l'équipe depuis l'espace responsable (Phase 8 §2.2, §2.3).
 *
 * ⚠ RÉSOLUTION SCOPÉE, TOUJOURS. Le middleware `responsable` vérifie le rôle, pas
 * l'entreprise. User n'a pas le global scope multi-tenant (voir l'en-tête du
 * modèle) : chaque membre est donc cherché via `deLEntreprise()`, et un
 * identifiant d'un autre client donne un 404 — jamais un 403, qui confirmerait
 * son existence (§6, distinction posée depuis la Phase 1).
 *
 * La CRÉATION d'un agent n'est pas ici : elle reste dans
 * [[EquipeController]], où la Phase 1 l'a posée avec son écran de mot de passe
 * provisoire. Un second chemin de création, c'est un second endroit où oublier
 * de forcer le rôle.
 */
class AgentController extends Controller
{
    /**
     * Liste des membres : mode de travail, fiches actives, statut du compte.
     *
     * Les comptes désactivés restent LISTÉS, en bas et grisés. Les masquer
     * ferait croire qu'ils ont disparu alors qu'ils signent encore l'historique
     * de leurs interactions (§2.3) — et l'écran deviendrait le seul endroit d'où
     * l'on ne peut pas vérifier qu'une désactivation a bien eu lieu.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $membres = User::query()
            ->deLEntreprise($request->user()->entreprise_id)
            ->withCount('contactsPossedes as contacts_actifs_count')
            ->orderByRaw('case when desactive_le is null then 0 else 1 end')
            ->orderBy('name')
            ->get();

        return view('responsable.agents.index', [
            'membres' => $membres,
            'moiId' => $request->user()->id,
        ]);
    }

    /**
     * Formulaire de modification d'un membre.
     */
    public function edit(Request $request, string $utilisateur): View
    {
        $membre = $this->membreDeMonEquipe($request, $utilisateur);
        $this->authorize('update', $membre);

        return view('responsable.agents.edit', ['membre' => $membre]);
    }

    /**
     * Enregistre nom, email et mode de travail.
     *
     * `update()` avec les seules valeurs validées : rôle et entreprise ne sont
     * pas dans $fillable et ne peuvent donc pas être détournés par un champ
     * caché, quelle que soit la charge envoyée.
     */
    public function update(AgentUpdateRequest $request, string $utilisateur): RedirectResponse
    {
        $membre = $this->membreDeMonEquipe($request, $utilisateur);
        $this->authorize('update', $membre);

        $membre->update($request->validated());

        return redirect()
            ->route('responsable.agents.index')
            ->with('status', 'agent-modifie');
    }

    /**
     * Réinitialise le mot de passe — le mécanisme de la Phase 1, réutilisé tel
     * quel (§2.2) : un mot de passe provisoire affiché UNE fois, via un flash.
     *
     * Un compte désactivé n'est pas exclu : réinitialiser puis réactiver est un
     * chemin légitime, et le mot de passe seul ne rouvre rien tant que le compte
     * est fermé.
     */
    public function reinitialiser(Request $request, string $utilisateur, MotDePasseProvisoire $generateur): RedirectResponse
    {
        $membre = $this->membreDeMonEquipe($request, $utilisateur);
        $this->authorize('reinitialiserMotDePasse', $membre);

        $motDePasse = $generateur->generer();
        $membre->update(['password' => Hash::make($motDePasse)]);

        return redirect()
            ->route('equipe.mot-de-passe-provisoire')
            ->with('mot_de_passe_provisoire', $motDePasse)
            ->with('provisoire_nom', $membre->name)
            ->with('provisoire_email', $membre->email)
            // On revient dans le mode pilotage, d'où la demande est partie : les
            // deux navigations ne se mélangent jamais (§0.1).
            ->with('provisoire_retour', route('responsable.agents.index'));
    }

    /**
     * Écran de désactivation : la liste des fiches à replacer, et à qui.
     *
     * C'est l'étape que le §2.3 rend OBLIGATOIRE dès qu'il reste des fiches
     * actives. Quand il n'y en a aucune, l'écran le dit et la désactivation se
     * fait en un geste.
     */
    public function confirmerDesactivation(Request $request, string $utilisateur, DesactivationAgent $service): View
    {
        $membre = $this->membreDeMonEquipe($request, $utilisateur);
        $this->authorize('desactiver', $membre);

        return view('responsable.agents.desactiver', [
            'membre' => $membre,
            'contacts' => $service->contactsARepartir($membre),
            'destinataires' => $this->destinatairesPossibles($request, $membre),
        ]);
    }

    /**
     * Désactive le compte, après avoir replacé toutes ses fiches actives.
     *
     * Le refus vient du SERVICE, pas d'une règle de formulaire : la couverture se
     * vérifie contre l'état réel de la base — des fiches ont pu être créées
     * pendant que le responsable remplissait l'écran. Le message nomme alors les
     * fiches restées sans destinataire (§6), parce que « il en reste trois »
     * n'aide personne à finir.
     */
    public function desactiver(DesactivationAgentRequest $request, string $utilisateur, DesactivationAgent $service): RedirectResponse
    {
        $membre = $this->membreDeMonEquipe($request, $utilisateur);
        $this->authorize('desactiver', $membre);

        $contacts = $service->contactsARepartir($membre);
        $repartition = $request->repartitionPour($contacts->modelKeys());

        try {
            $service->desactiver($membre, $repartition);
        } catch (DesactivationIncomplete $echec) {
            return back()
                ->withInput()
                ->withErrors([
                    'repartition' => 'Ces fiches n\'ont pas de destinataire : '
                        .implode(', ', $echec->noms()).'.',
                ]);
        }

        return redirect()
            ->route('responsable.agents.index')
            ->with('status', 'agent-desactive')
            ->with('agent_desactive_nom', $membre->name);
    }

    /**
     * Les collègues à qui l'on peut confier les fiches : actifs, de la même
     * entreprise, et jamais l'agent que l'on ferme.
     *
     * Même définition que celle de [[App\Rules\AgentActifDeLEntreprise]], qui la
     * fait respecter à la validation. Ici, on la rend visible dans le menu
     * déroulant : proposer un choix qui sera refusé ensuite est une impasse.
     */
    private function destinatairesPossibles(Request $request, User $membre): Collection
    {
        return User::query()
            ->deLEntreprise($request->user()->entreprise_id)
            ->actifs()
            ->whereKeyNot($membre->id)
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * Résout un membre DANS l'entreprise du responsable connecté. 404 sinon.
     */
    private function membreDeMonEquipe(Request $request, string $utilisateur): User
    {
        return User::query()
            ->deLEntreprise($request->user()->entreprise_id)
            ->findOrFail($utilisateur);
    }
}
