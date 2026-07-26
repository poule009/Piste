<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportRequest;
use App\Models\Tache;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Les deux gestes de Ma journée sur une relance (brief Phase 5 §3.4, §3.5) :
 * la clore, ou la reporter.
 *
 * Le troisième chemin — « Fait, avec un mot » — ne passe PAS par ici : c'est un
 * simple lien vers le compte-rendu de la Phase 4, avec la relance en paramètre,
 * et c'est l'enregistrement du compte-rendu qui la clôt, dans la même
 * transaction. Si le compte-rendu est abandonné, la relance reste ouverte et
 * réapparaît demain — voir [[App\Services\EnregistrementCompteRendu]].
 *
 * La relance est résolue par Tache::visiblePar (§3.8) : celle d'un collègue
 * atteinte par l'URL donne un 404, jamais un 403 qui confirmerait son existence.
 */
class TacheController extends Controller
{
    /**
     * « Fait, rien à noter » : la relance est close immédiatement, sans
     * compte-rendu.
     *
     * IDEMPOTENT (§7) : un double tap ou un retour arrière rejoue ce POST. Une
     * relance déjà close n'est pas re-close et ne provoque aucune erreur — le
     * modèle s'en charge, l'utilisateur revient sur une journée cohérente.
     */
    public function faite(Request $request, string $tache): RedirectResponse
    {
        $tache = $this->relanceVisible($request, $tache);

        $tache->marquerFaite();

        return redirect()
            ->route('ma-journee')
            ->with('status', 'relance-faite');
    }

    /**
     * Report : l'échéance est déplacée, le compteur de reports incrémenté.
     *
     * AUCUNE ligne d'historique n'est écrite : reporter est un réglage de date,
     * pas un événement de la relation avec la pharmacie (§3.5).
     */
    public function reporter(ReportRequest $request, string $tache): RedirectResponse
    {
        $tache = $this->relanceVisible($request, $tache);

        $donnees = $request->validated();

        $tache->reporter(Carbon::parse($donnees['echeance']), $donnees['heure'] ?? null);

        return redirect()
            ->route('ma-journee')
            ->with('status', 'relance-reportee');
    }

    /**
     * Résout une relance que l'utilisateur peut atteindre (ou 404), puis vérifie
     * la policy : agir sur une relance, c'est la mettre à jour.
     */
    private function relanceVisible(Request $request, string $tache): Tache
    {
        $tache = Tache::query()->visiblePar($request->user())->findOrFail($tache);
        $this->authorize('update', $tache);

        return $tache;
    }
}
