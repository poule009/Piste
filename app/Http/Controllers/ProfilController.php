<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfilUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfilController extends Controller
{
    /**
     * Affiche le profil de l'utilisateur connecté.
     */
    public function index(Request $request): View
    {
        return view('profil.index', [
            'utilisateur' => $request->user(),
        ]);
    }

    /**
     * Met à jour le nom et le mode de travail. L'email n'est pas modifiable
     * en Phase 1 (voir ProfilUpdateRequest).
     */
    public function update(ProfilUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated())->save();

        return redirect()->route('profil')->with('status', 'profil-mis-a-jour');
    }
}
