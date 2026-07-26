<?php

namespace App\Http\Controllers;

use App\Http\Requests\CompteRenduStoreRequest;
use App\Models\Contact;
use App\Models\Tache;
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
 *
 * Phase 5 — c'est aussi la destination de « Fait, avec un mot » : Ma journée
 * renvoie ici avec la relance en paramètre (`?relance=`), que le formulaire
 * reconduit en champ caché. La relance n'est close qu'à l'ENREGISTREMENT, dans
 * la transaction du compte-rendu ; un compte-rendu abandonné la laisse ouverte.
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
            'relance' => $this->relanceAClore($request, $contact),
        ]);
    }

    public function store(CompteRenduStoreRequest $request, string $contact, EnregistrementCompteRendu $service): RedirectResponse
    {
        $contact = $this->contactVisible($request, $contact);

        $service->enregistrer(
            $contact,
            $request->user(),
            $request->validated(),
            $this->relanceAClore($request, $contact),
        );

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

    /**
     * La relance que ce compte-rendu clôt, quand il a été ouvert depuis « Fait,
     * avec un mot » (Phase 5 §3.4). Absente le reste du temps.
     *
     * La recherche est DOUBLEMENT scopée — aux relances que l'utilisateur peut
     * atteindre ET à ce contact — donc un identifiant trafiqué ne peut pas clore
     * la relance d'un collègue ni celle d'une autre pharmacie. Un identifiant qui
     * ne correspond à rien est ignoré en silence plutôt que de lever un 404 : le
     * compte-rendu, lui, est valide, et perdre la note saisie sur le terrain
     * serait un plus grand mal que de laisser une relance ouverte un jour de plus.
     */
    private function relanceAClore(Request $request, Contact $contact): ?Tache
    {
        $identifiant = $request->input('relance');

        // Le champ caché est trivial à trafiquer : on n'accepte qu'un entier
        // positif. Sans ce filtre, `relance[]=1` fait renvoyer une COLLECTION par
        // find() — incompatible avec le type de retour — et le compte-rendu, lui
        // parfaitement valide, part en erreur 500.
        if (! is_scalar($identifiant) || ! ctype_digit((string) $identifiant)) {
            return null;
        }

        return Tache::query()
            ->visiblePar($request->user())
            ->whereBelongsTo($contact)
            ->find((int) $identifiant);
    }
}
