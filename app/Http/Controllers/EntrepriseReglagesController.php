<?php

namespace App\Http\Controllers;

use App\Http\Requests\EntrepriseReglagesRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Les réglages d'entreprise — réservé au responsable (middleware `responsable`).
 *
 * Un seul réglage pour l'instant : le mot qui désigne la cible commerciale
 * (Phase 11 §2.3). Il est saisi à la création de l'entreprise ; cet écran sert à
 * le corriger — une faute de frappe sur un mot affiché sur TOUS les écrans doit
 * pouvoir se réparer sans passer par la base.
 *
 * Aucune résolution d'identifiant : l'entreprise modifiée est TOUJOURS celle de
 * l'utilisateur connecté, jamais une entreprise lue depuis la requête. C'est ce
 * qui rend l'écriture inoffensive même si le middleware venait à sauter : il n'y
 * a pas d'autre entreprise à atteindre depuis ici.
 */
class EntrepriseReglagesController extends Controller
{
    public function index(Request $request): View
    {
        return view('entreprise.reglages', [
            'entreprise' => $request->user()->entreprise,
        ]);
    }

    public function update(EntrepriseReglagesRequest $request): RedirectResponse
    {
        $request->user()->entreprise->update($request->validated());

        return redirect()
            ->route('entreprise.reglages')
            ->with('status', 'vocabulaire-mis-a-jour');
    }
}
