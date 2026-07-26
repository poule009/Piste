<?php

namespace App\Http\Controllers;

use App\Enums\StatutContact;
use App\Http\Requests\CompteRenduStoreRequest;
use App\Http\Requests\InteractionUpdateRequest;
use App\Models\Interaction;
use App\Services\EnregistrementCompteRendu;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Correction d'une ligne d'historique (brief §3.10).
 *
 * Deux régimes selon le délai de 48 h :
 *   - DANS le délai : édition en place (edit/update), bornée à l'auteur ou au
 *     responsable ;
 *   - AU-DELÀ : la ligne est figée. On ne réécrit pas le passé — on ouvre un
 *     nouveau compte-rendu daté d'aujourd'hui (correction), l'originale intacte.
 *
 * Aucune suppression n'existe (§3.10). L'isolation est dérivée du contact parent :
 * une interaction hors du périmètre de l'agent donne un 404 (§5).
 *
 * ─ Sur le statut après édition (§3.10) ─────────────────────────────────────────
 * Éditer une ligne NE recalcule pas aveuglément le statut courant du contact : on
 * le recalcule depuis l'historique (Contact::recalculerStatutDepuisHistorique),
 * si bien que le statut courant reste celui de l'interaction la PLUS RÉCENTE qui
 * l'a modifié. Corriger une visite ancienne n'écrase donc pas un statut fixé
 * depuis par une visite plus récente.
 */
class InteractionController extends Controller
{
    public function edit(Request $request, string $interaction): View|RedirectResponse
    {
        $interaction = $this->interactionVisible($request, $interaction);

        // Figée (au-delà de 48 h) : l'édition est refusée, on redirige vers la
        // correction par ajout (§3.10, §7).
        if (! $interaction->estModifiable()) {
            return redirect()->route('interactions.correction', $interaction);
        }

        $this->authorize('update', $interaction);

        $contact = $interaction->contact;

        return view('interactions.edit', [
            'interaction' => $interaction,
            'contact' => $contact,
            'interlocuteurs' => $contact->interlocuteurs()->parVueRecente()->get(),
        ]);
    }

    public function update(InteractionUpdateRequest $request, string $interaction): RedirectResponse
    {
        $interaction = $this->interactionVisible($request, $interaction);

        if (! $interaction->estModifiable()) {
            return redirect()->route('interactions.correction', $interaction);
        }

        $this->authorize('update', $interaction);

        $donnees = $request->validated();
        $contact = $interaction->contact;

        $interaction->type = $donnees['type'];
        $interaction->note = $donnees['note'];
        $interaction->date_evenement = $this->dateEvenement($donnees['date_evenement']);
        $interaction->interlocuteur_id = $this->interlocuteurDuContact($contact, $donnees['interlocuteur_id'] ?? null);
        // La ligne éditée porte le statut résultant choisi ; le statut COURANT du
        // contact est ensuite recalculé depuis l'historique (voir en-tête).
        $interaction->statut_resultant = StatutContact::from($donnees['statut']);
        $interaction->save();

        $contact->recalculerStatutDepuisHistorique();

        return redirect()
            ->route('contacts.show', $contact)
            ->with('status', 'interaction-modifiee');
    }

    /**
     * Point d'entrée « Ajouter une correction » sur une ligne figée : ouvre un
     * compte-rendu neuf sur le même contact, daté d'aujourd'hui. La vue est celle
     * du compte-rendu, avec un bandeau rappelant la ligne corrigée.
     */
    public function correction(Request $request, string $interaction): View
    {
        $interaction = $this->interactionVisible($request, $interaction);
        $contact = $interaction->contact;
        $this->authorize('update', $contact);

        $interlocuteurs = $contact->interlocuteurs()->parVueRecente()->get();

        return view('comptes-rendus.create', [
            'contact' => $contact,
            'interlocuteurs' => $interlocuteurs,
            'interlocuteurDefautId' => $interlocuteurs->first()?->id,
            'correctionDe' => $interaction,
            // Une correction ne clôt jamais de relance : ce chemin ne vient pas
            // de « Fait, avec un mot » (Phase 5 §3.4).
            'relance' => null,
        ]);
    }

    public function correctionStore(CompteRenduStoreRequest $request, string $interaction, EnregistrementCompteRendu $service): RedirectResponse
    {
        $interaction = $this->interactionVisible($request, $interaction);
        $contact = $interaction->contact;
        $this->authorize('update', $contact);

        // Une correction est un compte-rendu ordinaire, daté d'aujourd'hui : elle
        // n'altère jamais la ligne d'origine (§3.10).
        $service->enregistrer($contact, $request->user(), $request->validated());

        return redirect()
            ->route('contacts.show', $contact)
            ->with('status', 'correction-ajoutee');
    }

    /**
     * Résout une interaction dont le contact parent est visible, ou 404. Le
     * contact et ses interlocuteurs sont chargés pour la vue et la policy.
     */
    private function interactionVisible(Request $request, string $interaction): Interaction
    {
        $user = $request->user();

        return Interaction::query()
            ->whereHas('contact', fn (Builder $q) => $q->visiblePar($user))
            ->with('contact')
            ->findOrFail($interaction);
    }

    /**
     * Un interlocuteur choisi DOIT appartenir au contact (§6) ; un identifiant
     * étranger (formulaire trafiqué) est ignoré plutôt que rattaché à tort.
     */
    private function interlocuteurDuContact($contact, ?int $interlocuteurId): ?int
    {
        if (blank($interlocuteurId)) {
            return null;
        }

        return $contact->interlocuteurs()->whereKey($interlocuteurId)->value('id');
    }

    /**
     * Même règle de date d'événement que le service (§3.9) : aujourd'hui → l'instant
     * présent ; un jour passé → ce jour-là à l'heure courante. Jamais dans le futur
     * (garanti par la validation).
     */
    private function dateEvenement(string $date): Carbon
    {
        $jour = Carbon::parse($date);

        return $jour->isToday() ? Carbon::now() : $jour->setTimeFrom(Carbon::now());
    }
}
