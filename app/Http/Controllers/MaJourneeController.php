<?php

namespace App\Http\Controllers;

use App\Models\Tache;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * « Ma journée » — l'écran d'accueil, la première chose que le commercial voit
 * en ouvrant l'application (brief Phase 5 §3.1).
 *
 * Il n'affiche QUE des relances : celles de l'utilisateur connecté, ouvertes, et
 * dont l'échéance est aujourd'hui ou dans le passé. Ni les jours à venir, ni les
 * pharmacies à visiter (ce sera la carte, Phase 7), ni les contacts « nouveau »
 * (déjà couverts par le filtre de la liste, Phase 3).
 *
 * C'est aussi le seul mécanisme de rappel du MVP : PAS de notification push. Le
 * rappel tient au fait que cet écran est l'accueil et qu'il est ouvert chaque
 * jour.
 */
class MaJourneeController extends Controller
{
    public function index(Request $request): View
    {
        $utilisateur = $request->user();
        $aujourdhui = Carbon::today();

        // UNE seule requête pour les trois groupes, contact chargé en eager
        // loading (nom et zone sont affichés sur chaque carte) : aucun N+1.
        // Le tri est fait en SQL, le découpage en groupes en mémoire — la liste
        // est courte par nature (ce qu'un commercial peut traiter dans sa
        // journée), et un tri unique évite trois allers-retours en base.
        $relances = Tache::query()
            ->ouvertes()
            ->dues()
            ->assigneesA($utilisateur)
            ->with('contact')
            ->orderBy('echeance')
            // Les rendez-vous d'abord, du plus tôt au plus tard ; les rappels
            // sans heure ferment la marche.
            ->orderByRaw('heure is null, heure')
            ->orderBy('id')
            ->get();

        return view('ma-journee.index', [
            'aujourdhui' => $aujourdhui,

            // 1. En retard — échéance passée. Le retard se calcule sur la DATE
            //    seule : une relance d'aujourd'hui dont l'heure est déjà passée
            //    reste un rendez-vous du jour (§3.2).
            'retards' => $this->grouper($relances, fn (Tache $t) => $t->echeance->lessThan($aujourdhui)),

            // 2. Rendez-vous du jour — avec une heure, classés par heure.
            'rendezVous' => $this->grouper(
                $relances,
                fn (Tache $t) => $t->echeance->isSameDay($aujourdhui) && $t->estRendezVous(),
            ),

            // 3. À faire aujourd'hui — sans heure.
            'rappels' => $this->grouper(
                $relances,
                fn (Tache $t) => $t->echeance->isSameDay($aujourdhui) && ! $t->estRendezVous(),
            ),

            // Raccourcis du panneau de report, calculés une fois pour tout
            // l'écran (le panneau est unique et se remplit à l'ouverture).
            'raccourcis' => self::raccourcisDeReport($aujourdhui),
        ]);
    }

    /**
     * Les trois raccourcis de report (§3.5). « Lundi prochain » est le lundi qui
     * vient : un lundi, il désigne le lundi suivant, jamais aujourd'hui — un
     * raccourci qui ne déplace rien ne rendrait service à personne.
     *
     * @return array<string, Carbon>
     */
    public static function raccourcisDeReport(Carbon $depuis): array
    {
        return [
            'Demain' => $depuis->copy()->addDay(),
            'Dans 3 jours' => $depuis->copy()->addDays(3),
            'Lundi prochain' => $depuis->copy()->next(Carbon::MONDAY),
        ];
    }

    /**
     * @param  Collection<int, Tache>  $relances
     * @param  callable(Tache): bool  $filtre
     * @return Collection<int, Tache>
     */
    private function grouper(Collection $relances, callable $filtre): Collection
    {
        return $relances->filter($filtre)->values();
    }
}
