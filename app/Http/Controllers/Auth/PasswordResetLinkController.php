<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\DemandeLienRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

/**
 * Demande d'un lien de réinitialisation de mot de passe.
 *
 * ANTI-ÉNUMÉRATION (brief §8) : la réponse est identique que l'email existe
 * ou non — même écran de confirmation, même message, même redirection. On ne
 * révèle jamais qu'un compte existe. L'envoi réel n'est fonctionnel qu'en
 * Phase 6 (Resend) ; en local il passe par MAIL_MAILER=log.
 */
class PasswordResetLinkController extends Controller
{
    /**
     * Affiche l'écran « Mot de passe oublié ».
     */
    public function create(): View
    {
        return view('auth.mot-de-passe-oubli');
    }

    /**
     * Envoie (si le compte existe) le lien, et affiche toujours la même
     * confirmation.
     */
    public function store(DemandeLienRequest $request): RedirectResponse
    {
        // Le statut réel (compte trouvé ou non) n'est PAS exposé : on renvoie
        // systématiquement la même confirmation.
        Password::sendResetLink($request->only('email'));

        return back()->with('status', __('passwords.sent'));
    }
}
