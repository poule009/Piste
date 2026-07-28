<?php

namespace App\Http\Controllers;

use App\Http\Requests\ModeleEmailStoreRequest;
use App\Http\Requests\ModeleEmailUpdateRequest;
use App\Models\ModeleEmail;
use App\Services\PreparationEmail;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Gestion « à froid » des modèles d'email personnels (brief Phase 6 §3.4).
 *
 * C'est la SECONDE porte de création. La principale est la case « Enregistrer ce
 * texte comme modèle » de l'écran d'écriture : un modèle naît de l'usage, pas
 * d'une envie d'aller remplir un formulaire vide. Cet écran-ci sert à relire,
 * ajuster les variables et faire le ménage, depuis le Profil — pas depuis la
 * barre du bas, qui garde ses quatre entrées.
 *
 * Isolation : les modèles sont PERSONNELS. Chaque requête passe par
 * ModeleEmail::appartenantA, y compris la résolution d'un identifiant d'URL, si
 * bien que le modèle d'un collègue donne un 404 (§7) et non un 403.
 */
class ModeleEmailController extends Controller
{
    public function index(Request $request): View
    {
        return view('modeles.index', [
            'modeles' => ModeleEmail::query()
                ->appartenantA($request->user())
                ->recentsDAbord()
                ->get(),
        ]);
    }

    public function create(): View
    {
        return view('modeles.create', ['variables' => PreparationEmail::VARIABLES]);
    }

    /**
     * Enregistre un modèle, depuis l'un ou l'autre point d'entrée.
     *
     * L'écran d'écriture appelle cette même route en arrière-plan quand la case
     * est cochée (§3.4) : il attend du JSON et reste sur place, l'utilisateur
     * n'ayant pas fini son mail. L'écran « Mes modèles », lui, redirige vers la
     * liste. Une seule route, un seul jeu de règles, deux façons de répondre.
     */
    public function store(ModeleEmailStoreRequest $request): RedirectResponse|JsonResponse
    {
        $modele = new ModeleEmail($request->validated());

        // Propriétaire affecté en CODE, jamais lu de la requête : le forcer à
        // null publierait le modèle à toute l'entreprise (cas réservé, §9).
        $modele->utilisateur_id = $request->user()->id;
        $modele->save();

        if ($request->wantsJson()) {
            return response()->json(['id' => $modele->id, 'nom' => $modele->nom], 201);
        }

        return redirect()->route('modeles.index')->with('status', 'modele-cree');
    }

    public function edit(Request $request, string $modele): View
    {
        return view('modeles.edit', [
            'modele' => $this->modeleAMoi($request, $modele),
            'variables' => PreparationEmail::VARIABLES,
        ]);
    }

    public function update(ModeleEmailUpdateRequest $request, string $modele): RedirectResponse
    {
        $this->modeleAMoi($request, $modele)->update($request->validated());

        return redirect()->route('modeles.index')->with('status', 'modele-modifie');
    }

    public function destroy(Request $request, string $modele): RedirectResponse
    {
        // Suppression DÉFINITIVE (pas de SoftDeletes sur cette table, Phase 2
        // §3.9) : un modèle est un brouillon réécrivable, pas une trace.
        $this->modeleAMoi($request, $modele, 'delete')->delete();

        return redirect()->route('modeles.index')->with('status', 'modele-supprime');
    }

    /**
     * Résout un modèle appartenant à l'utilisateur connecté (ou 404), puis
     * vérifie la policy. La requête est déjà scopée : le modèle d'un collègue
     * n'atteint jamais la policy, il n'existe simplement pas.
     */
    private function modeleAMoi(Request $request, string $modele, string $geste = 'update'): ModeleEmail
    {
        $modele = ModeleEmail::query()
            ->appartenantA($request->user())
            ->findOrFail($modele);

        $this->authorize($geste, $modele);

        return $modele;
    }
}
