<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ReinitialisationRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Réinitialisation du mot de passe via le token reçu par email.
 *
 * Logique de vérification du token conservée depuis Breeze.
 */
class NewPasswordController extends Controller
{
    /**
     * Affiche l'écran « Nouveau mot de passe ».
     */
    public function create(Request $request): View
    {
        return view('auth.mot-de-passe-reinitialiser', [
            'request' => $request,
            'token' => $request->route('token'),
            'email' => $request->email,
        ]);
    }

    /**
     * Enregistre le nouveau mot de passe si le token est valide.
     */
    public function store(ReinitialisationRequest $request): RedirectResponse
    {
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user) use ($request) {
                $user->forceFill([
                    'password' => Hash::make($request->password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        // Token invalide/expiré : message clair, retour à l'écran avec l'email
        // conservé (voir brief §8).
        return $status === Password::PASSWORD_RESET
            ? redirect()->route('connexion')->with('status', __('passwords.reset'))
            : back()->withInput($request->only('email'))->withErrors(['email' => __($status)]);
    }
}
