<?php

namespace App\Http\Controllers;

use App\Http\Requests\InterlocuteurStoreRequest;
use App\Http\Requests\InterlocuteurUpdateRequest;
use App\Models\Contact;
use App\Models\Interlocuteur;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Les interlocuteurs d'un contact (brief §9).
 *
 * Isolation dérivée du contact parent : l'ajout se fait sur un contact résolu par
 * visiblePar (l'agent doit posséder la pharmacie) ; la modification et la
 * suppression résolvent l'interlocuteur en exigeant que SON contact soit visible
 * (whereHas + visiblePar). Un identifiant hors périmètre donne un 404.
 *
 * La suppression individuelle est DÉFINITIVE (forceDelete, §3.9) : les lignes
 * d'historique qui mentionnaient l'interlocuteur survivent, elles perdent
 * seulement leur référence.
 */
class InterlocuteurController extends Controller
{
    public function create(Request $request, string $contact): View
    {
        $contact = $this->contactVisible($request, $contact);

        return view('interlocuteurs.create', ['contact' => $contact]);
    }

    public function store(InterlocuteurStoreRequest $request, string $contact): RedirectResponse
    {
        $contact = $this->contactVisible($request, $contact);

        // create() sur la relation fixe contact_id (jamais lu depuis la requête)
        // et entreprise_id (repris du contact par le trait).
        $contact->interlocuteurs()->create($request->validated());

        return redirect()
            ->route('contacts.show', $contact)
            ->with('status', 'interlocuteur-ajoute');
    }

    public function edit(Request $request, string $interlocuteur): View
    {
        $interlocuteur = $this->interlocuteurVisible($request, $interlocuteur);

        return view('interlocuteurs.edit', [
            'interlocuteur' => $interlocuteur,
            'contact' => $interlocuteur->contact,
        ]);
    }

    public function update(InterlocuteurUpdateRequest $request, string $interlocuteur): RedirectResponse
    {
        $interlocuteur = $this->interlocuteurVisible($request, $interlocuteur);

        $interlocuteur->update($request->validated());

        return redirect()
            ->route('contacts.show', $interlocuteur->contact)
            ->with('status', 'interlocuteur-modifie');
    }

    public function destroy(Request $request, string $interlocuteur): RedirectResponse
    {
        $interlocuteur = $this->interlocuteurVisible($request, $interlocuteur);
        $contact = $interlocuteur->contact;

        // Définitif : forceDelete, pas de suppression réversible individuelle.
        $interlocuteur->forceDelete();

        return redirect()
            ->route('contacts.show', $contact)
            ->with('status', 'interlocuteur-supprime');
    }

    /**
     * Résout un contact parent visible par l'utilisateur, ou 404, puis vérifie
     * la policy (ajouter/gérer un interlocuteur = modifier son contact).
     */
    private function contactVisible(Request $request, string $contact): Contact
    {
        $contact = Contact::query()->visiblePar($request->user())->findOrFail($contact);
        $this->authorize('update', $contact);

        return $contact;
    }

    /**
     * Résout un interlocuteur dont le contact parent est visible, ou 404, puis
     * vérifie la policy dérivée.
     */
    private function interlocuteurVisible(Request $request, string $interlocuteur): Interlocuteur
    {
        $user = $request->user();

        $interlocuteur = Interlocuteur::query()
            ->whereHas('contact', fn (Builder $q) => $q->visiblePar($user))
            ->with('contact')
            ->findOrFail($interlocuteur);

        $this->authorize('update', $interlocuteur);

        return $interlocuteur;
    }
}
