<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfilMotDePasseRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ProfilMotDePasseController extends Controller
{
    /**
     * Affiche le formulaire de changement de mot de passe.
     */
    public function edit(): View
    {
        return view('profil.mot-de-passe');
    }

    /**
     * Change le mot de passe après vérification du mot de passe actuel.
     */
    public function update(ProfilMotDePasseRequest $request): RedirectResponse
    {
        $request->user()->update([
            'password' => Hash::make($request->validated('password')),
        ]);

        return redirect()->route('profil')->with('status', 'mot-de-passe-mis-a-jour');
    }
}
