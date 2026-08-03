<?php

namespace App\Http\Controllers;

use App\Http\Requests\RelanceStoreRequest;
use App\Models\Contact;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Relance directe depuis la fiche d'une pharmacie, SANS compte-rendu
 * (brief Phase 5 §3.6) — « je veux juste un rappel ».
 *
 * C'est le complément de la relance créée par un compte-rendu : l'un pour « j'ai
 * échangé et je reprogramme », l'autre pour « je veux juste un rappel ». Comme
 * aucun échange n'est noté, la relance n'a PAS d'interaction déclencheuse :
 * `interaction_id` reste nul, ce que la Phase 2 autorise explicitement.
 *
 * Le contact est résolu par Contact::visiblePar (isolation par agent, Phase 3
 * §3.1) : un identifiant hors périmètre donne un 404.
 */
class RelanceDirecteController extends Controller
{
    public function create(Request $request, string $contact): View
    {
        $contact = $this->contactVisible($request, $contact);

        return view('relances.create', [
            'contact' => $contact,
            'raccourcis' => self::raccourcisDEcheance(),
        ]);
    }

    public function store(RelanceStoreRequest $request, string $contact): RedirectResponse
    {
        $contact = $this->contactVisible($request, $contact);

        $donnees = $request->validated();

        $relance = $contact->taches()->make([
            'libelle' => $donnees['motif'],
            'echeance' => Carbon::parse($donnees['echeance'])->startOfDay(),
            // Sans heure, c'est un rappel dans la journée ; avec, un rendez-vous.
            'heure' => $donnees['heure'] ?? null,
        ]);

        // La relance incombe à celui qui la programme — affecté en code, jamais
        // par assignation de masse.
        $relance->utilisateur_id = $request->user()->id;
        $relance->save();

        return redirect()
            ->route('contacts.show', $contact)
            ->with('status', 'relance-programmee');
    }

    /**
     * Les trois raccourcis d'échéance de cet écran (maquette 5). Ils diffèrent de
     * ceux du report : on programme plus loin qu'on ne repousse.
     *
     * Publique et statique depuis la Phase 12 : le panneau de détail du
     * maître-détail rend le MÊME formulaire en modale (§2.5) et doit donc lui
     * proposer les mêmes trois raccourcis, sans les recopier.
     *
     * @return array<string, Carbon>
     */
    public static function raccourcisDEcheance(): array
    {
        $aujourdhui = Carbon::today();

        return [
            'Demain' => $aujourdhui->copy()->addDay(),
            'Dans 1 semaine' => $aujourdhui->copy()->addWeek(),
            'Dans 2 semaines' => $aujourdhui->copy()->addWeeks(2),
        ];
    }

    /**
     * Résout un contact visible par l'utilisateur (ou 404), puis vérifie la
     * policy : programmer une relance, c'est agir sur le contact (update).
     */
    private function contactVisible(Request $request, string $contact): Contact
    {
        $contact = Contact::query()->visiblePar($request->user())->findOrFail($contact);
        $this->authorize('update', $contact);

        return $contact;
    }
}
