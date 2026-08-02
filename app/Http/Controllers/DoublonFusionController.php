<?php

namespace App\Http\Controllers;

use App\Http\Requests\FusionDoublonRequest;
use App\Models\Contact;
use App\Models\Interaction;
use App\Models\Interlocuteur;
use App\Models\User;
use App\Services\DetectionDoublons;
use App\Services\DoublonPossible;
use App\Services\FusionDeContacts;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Doublons possibles et fusion (Phase 8 §2.6).
 *
 * Deux gestes bien séparés, et la séparation est le sujet :
 *   - `index()` SUGGÈRE. Il calcule, n'écrit rien, ne décide rien.
 *   - `fusionner()` EXÉCUTE, et seulement sur confirmation explicite du
 *     responsable, fiche principale désignée par lui.
 *
 * Rien ne relie automatiquement l'un à l'autre : aucune fusion ne part d'une
 * suggestion sans qu'un humain l'ait validée (§8).
 *
 * L'écran « Examiner » du §6 vit DANS `index()`, ouvert par `?examiner=12-34`,
 * plutôt que sur une route à lui. La raison est de coût : comparer deux fiches
 * demande leurs historiques et leurs interlocuteurs complets, qu'on ne veut
 * charger que pour la paire réellement ouverte — jamais pour les vingt paires de
 * la liste.
 */
class DoublonFusionController extends Controller
{
    public function index(Request $request, DetectionDoublons $detection): View
    {
        $this->authorize('viewAny', User::class);

        $paires = $detection->paires($request->user()->entreprise);
        $examinee = $this->paireExaminee($paires, (string) $request->query('examiner', ''));

        return view('responsable.doublons', [
            'paires' => $paires,
            'examinee' => $examinee,
            'apercus' => $examinee === null ? null : [
                $examinee->premier->id => $this->apercu($examinee->premier),
                $examinee->second->id => $this->apercu($examinee->second),
            ],
        ]);
    }

    /**
     * Fusionne deux fiches, la principale désignée par le responsable.
     *
     * Les deux fiches sont résolues par une requête scopée : une fiche d'un autre
     * client donne un 404. La policy est vérifiée sur LES DEUX — c'est l'absorbée
     * qui disparaît, et elle peut appartenir à un autre agent, ce que le §6
     * autorise expressément (« Autorisée : la fusion n'est pas limitée à un même
     * propriétaire »).
     */
    public function fusionner(FusionDoublonRequest $request, FusionDeContacts $service): RedirectResponse
    {
        $principale = Contact::query()->findOrFail($request->validated('principale_id'));
        $absorbee = Contact::query()->findOrFail($request->validated('absorbee_id'));

        $this->authorize('fusionner', $principale);
        $this->authorize('fusionner', $absorbee);

        $repris = $service->fusionner($principale, $absorbee);

        return redirect()
            ->route('responsable.doublons')
            ->with('status', 'fusion-faite')
            ->with('fusion_principale', $principale->nom)
            ->with('fusion_absorbee', $absorbee->nom)
            ->with('fusion_repris', $repris);
    }

    /**
     * La paire ouverte à l'examen, ou null. La clé attendue est celle que
     * [[DoublonPossible]] produit — deux identifiants triés, séparés d'un tiret.
     *
     * On la cherche PARMI les paires calculées, on ne la reconstruit pas depuis
     * l'URL : deux identifiants quelconques ouvriraient sinon un écran de fusion
     * pour deux fiches qui n'ont rien à voir.
     *
     * @param  Collection<int, DoublonPossible>  $paires
     */
    private function paireExaminee($paires, string $cle): ?DoublonPossible
    {
        if ($cle === '') {
            return null;
        }

        return $paires->first(fn (DoublonPossible $paire): bool => $paire->cle() === $cle);
    }

    /**
     * Ce qu'il faut voir avant de trancher (§6) : les deux historiques et les
     * deux listes d'interlocuteurs, en entier.
     *
     * @return array{interactions: Collection<int, Interaction>, interlocuteurs: Collection<int, Interlocuteur>, taches: int}
     */
    private function apercu(Contact $contact): array
    {
        return [
            'interactions' => $contact->interactions()
                ->with('utilisateur:id,name')
                ->orderByDesc('date_evenement')
                ->get(),
            'interlocuteurs' => $contact->interlocuteurs()->orderBy('nom')->get(),
            'taches' => $contact->taches()->ouvertes()->count(),
        ];
    }
}
