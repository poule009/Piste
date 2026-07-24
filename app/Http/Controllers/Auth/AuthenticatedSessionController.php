<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Connexion et déconnexion.
 *
 * La logique sensible vient de Breeze et est conservée telle quelle :
 *  - throttle 5 tentatives/min keyé email+IP (voir LoginRequest) ;
 *  - régénération de l'identifiant de session après connexion réussie ;
 *  - invalidation de session + régénération du token CSRF à la déconnexion.
 */
class AuthenticatedSessionController extends Controller
{
    /**
     * Affiche l'écran de connexion.
     */
    public function create(): View
    {
        return view('auth.connexion');
    }

    /**
     * Traite une tentative de connexion.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        // Empêche la fixation de session : nouvel identifiant après connexion.
        $request->session()->regenerate();

        return redirect()->intended(route('ma-journee', absolute: false));
    }

    /**
     * Déconnexion (toujours en POST, jamais en GET).
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('connexion');
    }
}
