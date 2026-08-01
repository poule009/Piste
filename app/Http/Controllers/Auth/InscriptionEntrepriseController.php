<?php

namespace App\Http\Controllers\Auth;

use App\Enums\RoleUtilisateur;
use App\Http\Controllers\Controller;
use App\Http\Requests\InscriptionEntrepriseRequest;
use App\Models\Entreprise;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/**
 * Inscription d'une entreprise et de son premier utilisateur (le responsable).
 */
class InscriptionEntrepriseController extends Controller
{
    /**
     * Affiche l'écran de création d'entreprise.
     */
    public function create(): View
    {
        return view('auth.inscription');
    }

    /**
     * Crée l'entreprise ET son responsable dans une transaction unique :
     * si l'une échoue, l'autre est annulée (une entreprise sans utilisateur
     * serait un orphelin inaccessible — voir brief §5).
     */
    public function store(InscriptionEntrepriseRequest $request): RedirectResponse
    {
        $utilisateur = DB::transaction(function () use ($request): User {
            $entreprise = Entreprise::create([
                'nom' => $request->validated('entreprise'),
                // email de contact de l'entreprise = email du responsable au départ
                'email' => $request->validated('email'),
                // Le vocabulaire de la cible, saisi ici une fois pour toutes et
                // modifiable ensuite depuis les réglages (Phase 11 §2.3).
                'nom_cible_singulier' => $request->validated('nom_cible_singulier'),
                'nom_cible_pluriel' => $request->validated('nom_cible_pluriel'),
            ]);

            // role et entreprise_id sont affectés EXPLICITEMENT, hors mass
            // assignment (ils ne sont pas dans $fillable de User).
            $user = new User([
                'name' => $request->validated('name'),
                'email' => $request->validated('email'),
                'password' => Hash::make($request->validated('password')),
            ]);
            $user->entreprise_id = $entreprise->id;
            $user->role = RoleUtilisateur::Responsable;
            $user->save();

            return $user;
        });

        Auth::login($utilisateur);
        $request->session()->regenerate();

        return redirect()->route('ma-journee');
    }
}
