<?php

namespace App\Http\Controllers;

use App\Enums\ModeTravail;
use App\Enums\Plateforme;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * La présentation — cinq écrans courts, montrés à la toute première connexion
 * puis consultables à volonté depuis le Profil (Phase 10 §2).
 *
 * Deux portes d'entrée pour la MÊME séquence :
 *  - `onboarding.index`  (/bienvenue)            — la première fois, ouverte
 *                                                  automatiquement par la
 *                                                  redirection de MaJournee ;
 *  - `onboarding.revoir` (/profil/presentation)  — à la demande, plus tard.
 *
 * La seule différence entre les deux tient au bouton de sortie : la première
 * fois, quitter ou terminer marque `onboarding_vu` ; en re-consultation, rien
 * n'est écrit (§2.3) — revoir la présentation n'est pas un événement, et il n'y
 * a rien à mémoriser.
 *
 * Le contenu suit le `mode_travail` (§2.2) : un commercial exclusivement au
 * téléphone ne lit ni « terrain », ni « carte », ni « GPS » — il ne verra jamais
 * ces écrans, les annoncer serait une promesse en l'air.
 */
class OnboardingController extends Controller
{
    /**
     * La séquence, à la première connexion.
     */
    public function index(Request $request): View
    {
        return $this->sequence($request, reconsultation: false);
    }

    /**
     * La même séquence, rouverte depuis le Profil.
     */
    public function revoir(Request $request): View
    {
        return $this->sequence($request, reconsultation: true);
    }

    /**
     * Fin de la séquence — atteinte du dernier écran ou sortie par « Passer ».
     *
     * Les DEUX marquent `onboarding_vu` (§2.3) : quelqu'un qui passe la
     * présentation a décidé de ne pas la lire ; la lui réafficher à chaque
     * connexion serait la lui imposer.
     */
    public function termine(Request $request): RedirectResponse
    {
        $utilisateur = $request->user();

        // forceFill : `onboarding_vu` n'est délibérément pas dans $fillable, au
        // même titre que le rôle et l'entreprise. Rien venant d'un formulaire ne
        // doit pouvoir écrire cette colonne.
        $utilisateur->forceFill(['onboarding_vu' => true])->save();

        return redirect()->route('ma-journee');
    }

    /**
     * Prépare la vue commune aux deux portes d'entrée.
     */
    private function sequence(Request $request, bool $reconsultation): View
    {
        return view('onboarding.index', [
            'mode' => $request->user()->mode_travail ?? ModeTravail::Mixte,
            'plateforme' => Plateforme::depuisAgentUtilisateur($request->userAgent()),
            'reconsultation' => $reconsultation,
        ]);
    }
}
