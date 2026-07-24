<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // HTTPS forcé en production : toutes les URL générées (liens, formulaires,
        // assets) passent en https, ce qui rend aussi le cookie de session secure.
        if ($this->app->environment('production')) {
            URL::forceHttps();
        }

        // Le lien de réinitialisation pointe vers notre route francisée (le
        // défaut de Laravel viserait la route 'password.reset', supprimée).
        ResetPassword::createUrlUsing(function (object $notifiable, string $token): string {
            return route('mot-de-passe.reinitialiser', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ]);
        });
    }
}
