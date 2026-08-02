<?php

namespace App\Providers;

use App\Models\Entreprise;
use App\Models\User;
use App\Policies\AgentPolicy;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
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

        // AgentPolicy porte les droits sur le COMPTE d'un membre (Phase 8 §2.2,
        // §2.3). Elle doit être déclarée à la main : la découverte automatique
        // chercherait une classe nommée UserPolicy, et le nom AgentPolicy dit
        // mieux ce qu'elle garde — la gestion d'un agent par son responsable, pas
        // les droits d'un utilisateur sur lui-même.
        Gate::policy(User::class, AgentPolicy::class);

        $this->partagerLeVocabulaire();
    }

    /**
     * Met le mot de la cible à la disposition de TOUTES les vues (Phase 11 §3).
     *
     * `$motCible` / `$motCibles` plutôt que `$cible` / `$cibles` : un composant
     * de la Phase 6 (`x-rappel-variables`) porte déjà une prop nommée `cible`,
     * et un composer qui écrase la donnée d'un composant casserait l'insertion
     * des variables sans rien dire.
     *
     * Résolu à CHAQUE rendu, jamais mis en cache : le responsable peut changer
     * le mot depuis les réglages, et l'écran suivant doit le montrer. Les écrans
     * visiteur (connexion, inscription) n'ont pas d'entreprise : ils reçoivent
     * le repli, qu'ils n'affichent de toute façon nulle part.
     */
    private function partagerLeVocabulaire(): void
    {
        View::composer('*', function ($vue): void {
            $entreprise = Auth::user()?->entreprise;

            $vue->with([
                'motCible' => $entreprise?->cible() ?? Entreprise::CIBLE_DE_REPLI,
                'motCibles' => $entreprise?->cible(pluriel: true) ?? Entreprise::CIBLE_DE_REPLI_PLURIEL,
            ]);
        });
    }
}
