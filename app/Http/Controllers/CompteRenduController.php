<?php

namespace App\Http\Controllers;

use App\Http\Requests\CompteRenduStoreRequest;
use App\Models\Contact;
use App\Services\EnregistrementCompteRendu;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Le compte-rendu depuis une fiche existante — le geste le plus fréquent du
 * produit (brief §3.1, second point d'entrée).
 *
 * Même corps de formulaire que la création enchaînée d'une pharmacie, même
 * service d'écriture : ici on ajoute seulement une interaction à un contact qui
 * existe déjà. Le contact est résolu par Contact::visiblePar (isolation par
 * agent, §3.1) ; un identifiant hors périmètre donne un 404.
 */
class CompteRenduController extends Controller
{
    /**
     * Ouvre le formulaire seul. Les interlocuteurs connus sont proposés en choix,
     * triés « vu le plus récemment » pour présélectionner la personne rencontrée
     * la dernière fois (§3.7).
     */
    public function create(Request $request, string $contact): View
    {
        $contact = $this->contactVisible($request, $contact);

        $interlocuteurs = $contact->interlocuteurs()->parVueRecente()->get();

        return view('comptes-rendus.create', [
            'contact' => $contact,
            'interlocuteurs' => $interlocuteurs,
            'interlocuteurDefautId' => $interlocuteurs->first()?->id,
            'correctionDe' => null,
        ]);
    }

    public function store(CompteRenduStoreRequest $request, string $contact, EnregistrementCompteRendu $service): RedirectResponse
    {
        $contact = $this->contactVisible($request, $contact);

        $service->enregistrer($contact, $request->user(), $request->validated());

        return redirect()
            ->route('contacts.show', $contact)
            ->with('status', 'compte-rendu-enregistre');
    }

    /**
     * Résout un contact visible par l'utilisateur (ou 404), puis vérifie la
     * policy : ajouter un compte-rendu, c'est agir sur le contact (update).
     */
    private function contactVisible(Request $request, string $contact): Contact
    {
        $contact = Contact::query()->visiblePar($request->user())->findOrFail($contact);
        $this->authorize('update', $contact);

        return $contact;
    }
}
