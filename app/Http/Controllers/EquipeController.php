<?php

namespace App\Http\Controllers;

use App\Enums\RoleUtilisateur;
use App\Http\Requests\AgentStoreRequest;
use App\Models\User;
use App\Services\MotDePasseProvisoire;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/**
 * Gestion de l'équipe — réservé au responsable (middleware `responsable`).
 *
 * ⚠ Le middleware vérifie le RÔLE ; il ne filtre pas l'entreprise. Chaque
 * requête sur User filtre donc EXPLICITEMENT sur l'entreprise du responsable
 * connecté (scopeDeLEntreprise), puisque User n'a pas le global scope.
 */
class EquipeController extends Controller
{
    /**
     * Liste des membres de l'entreprise (responsable + agents).
     * Aucune requête N+1 : une seule requête, aucune relation chargée par ligne.
     */
    public function index(Request $request): View
    {
        $entrepriseId = $request->user()->entreprise_id;

        $membres = User::deLEntreprise($entrepriseId)
            // Responsable(s) d'abord, puis ordre alphabétique.
            ->orderByRaw('CASE WHEN role = ? THEN 0 ELSE 1 END', [RoleUtilisateur::Responsable->value])
            ->orderBy('name')
            ->get();

        return view('equipe.index', [
            'membres' => $membres,
            'moiId' => $request->user()->id,
        ]);
    }

    /**
     * Formulaire d'ajout d'un commercial.
     */
    public function create(): View
    {
        return view('equipe.create');
    }

    /**
     * Crée un commercial avec un mot de passe provisoire.
     *
     * Le rôle est forcé à `agent` et l'entreprise à celle du responsable :
     * ni l'un ni l'autre n'est lu depuis la requête (aucun champ caché ne peut
     * les modifier). Le mot de passe provisoire ne transite que par un message
     * flash, lisible une seule fois — jamais stocké en clair ni journalisé.
     */
    public function store(AgentStoreRequest $request): RedirectResponse
    {
        $motDePasseProvisoire = $this->genererMotDePasseProvisoire();

        $agent = new User([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'password' => Hash::make($motDePasseProvisoire),
            'mode_travail' => $request->validated('mode_travail'),
        ]);
        $agent->entreprise_id = $request->user()->entreprise_id;
        $agent->role = RoleUtilisateur::Agent;
        $agent->save();

        return $this->redirigerAvecMotDePasse($agent, $motDePasseProvisoire);
    }

    /**
     * Réinitialise le mot de passe d'un membre depuis la liste d'équipe.
     *
     * L'utilisateur est résolu SCOPÉ à l'entreprise courante : un identifiant
     * d'une autre entreprise donne un 404 (jamais un 403, qui confirmerait
     * l'existence — voir brief §8).
     */
    public function reinitialiser(Request $request, string $utilisateur): RedirectResponse
    {
        $membre = User::deLEntreprise($request->user()->entreprise_id)
            ->findOrFail($utilisateur);

        $motDePasseProvisoire = $this->genererMotDePasseProvisoire();

        $membre->update([
            'password' => Hash::make($motDePasseProvisoire),
        ]);

        return $this->redirigerAvecMotDePasse($membre, $motDePasseProvisoire);
    }

    /**
     * Affiche l'écran « mot de passe provisoire » (screen 8), alimenté par le
     * flash de session. Accès direct ou rafraîchissement → retour à la liste
     * (le flash a été consommé : le mot de passe n'est plus consultable).
     */
    public function motDePasseProvisoire(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('mot_de_passe_provisoire')) {
            return redirect()->route('equipe.index');
        }

        return view('equipe.mot-de-passe-provisoire', [
            'nom' => $request->session()->get('provisoire_nom'),
            'email' => $request->session()->get('provisoire_email'),
            'motDePasse' => $request->session()->get('mot_de_passe_provisoire'),
            'retour' => $request->session()->get('provisoire_retour', route('equipe.index')),
        ]);
    }

    /**
     * Redirige vers l'écran provisoire en flashant les données (une seule fois).
     *
     * `provisoire_retour` porte l'écran d'où l'on vient : le même écran de mot de
     * passe sert au mode terrain (« Mon équipe ») et au mode pilotage (liste des
     * agents, Phase 8), et il doit rendre l'utilisateur là où il était. Sans
     * cela, un responsable parti de l'espace responsable se retrouverait éjecté
     * dans la vue mobile — les deux navigations ne se mélangent jamais (§0.1).
     */
    private function redirigerAvecMotDePasse(User $membre, string $motDePasse, ?string $retour = null): RedirectResponse
    {
        return redirect()
            ->route('equipe.mot-de-passe-provisoire')
            ->with('mot_de_passe_provisoire', $motDePasse)
            ->with('provisoire_nom', $membre->name)
            ->with('provisoire_email', $membre->email)
            ->with('provisoire_retour', $retour ?? route('equipe.index'));
    }

    /**
     * Le générateur vit dans [[App\Services\MotDePasseProvisoire]] depuis la
     * Phase 8 : la liste des agents de l'espace responsable propose la même
     * réinitialisation, et les deux écrans doivent produire le même objet.
     */
    private function genererMotDePasseProvisoire(): string
    {
        return app(MotDePasseProvisoire::class)->generer();
    }
}
