<?php

namespace App\Http\Controllers;

use App\Enums\RoleUtilisateur;
use App\Http\Requests\AgentStoreRequest;
use App\Models\User;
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
        ]);
    }

    /**
     * Redirige vers l'écran provisoire en flashant les données (une seule fois).
     */
    private function redirigerAvecMotDePasse(User $membre, string $motDePasse): RedirectResponse
    {
        return redirect()
            ->route('equipe.mot-de-passe-provisoire')
            ->with('mot_de_passe_provisoire', $motDePasse)
            ->with('provisoire_nom', $membre->name)
            ->with('provisoire_email', $membre->email);
    }

    /**
     * Génère un mot de passe provisoire cryptographiquement sûr et lisible
     * (format XXX-XXXX, sans caractères ambigus : 0/O, 1/l/I).
     */
    private function genererMotDePasseProvisoire(): string
    {
        $alphabet = 'abcdefghijkmnpqrstuvwxyz23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
        $taille = strlen($alphabet);

        $tirer = fn (int $n): string => implode('', array_map(
            fn () => $alphabet[random_int(0, $taille - 1)],
            range(1, $n),
        ));

        return $tirer(3).'-'.$tirer(4);
    }
}
