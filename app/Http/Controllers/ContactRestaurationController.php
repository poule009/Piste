<?php

namespace App\Http\Controllers;

use App\Http\Requests\RestaurationContactRequest;
use App\Models\Contact;
use App\Models\User;
use App\Services\Reassignation;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Récupérer une fiche supprimée (Phase 8 §2.5).
 *
 * =====================================================================
 *  AUCUNE LIMITE DE TEMPS — ET IL NE FAUT PAS EN AJOUTER (§2.5, §8)
 * =====================================================================
 *
 * Une fiche reste récupérable indéfiniment. Pas de « corbeille vidée au bout de
 * trente jours », pas de purge : aucun mécanisme de suppression définitive
 * n'existe dans cette phase, délibérément. Une suppression est presque toujours
 * une erreur qu'on découvre tard — le mois suivant, quand le prospect rappelle.
 *
 * L'historique revient INTACT : la suppression douce ne l'a jamais altéré, elle
 * l'a masqué. La cascade de restauration est câblée dans le modèle Contact
 * depuis la Phase 3, rien à réécrire ici.
 */
class ContactRestaurationController extends Controller
{
    /**
     * Les fiches supprimées de l'entreprise, la plus récente en tête.
     *
     * `withTrashed()` sur la relation `utilisateur` n'est pas nécessaire — un
     * compte n'est jamais supprimé, seulement désactivé (§2.3) — mais l'ancien
     * propriétaire PEUT être désactivé, et la vue le signale : c'est ce cas-là
     * qui oblige à choisir quelqu'un d'autre.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        return view('responsable.contacts-supprimes', [
            'contacts' => Contact::query()
                ->supprimes()
                ->with('utilisateur:id,name,desactive_le')
                ->get(),
            'destinataires' => $this->destinatairesPossibles($request),
        ]);
    }

    /**
     * Remet la fiche en service, chez le destinataire choisi.
     *
     * Le formulaire pré-remplit l'ancien propriétaire, mais c'est bien la valeur
     * SOUMISE qui décide (§2.5) : le pré-remplissage est une commodité, pas une
     * règle, et il saute justement quand l'ancien propriétaire a quitté
     * l'entreprise.
     *
     * Restauration et réassignation dans le même geste : sans cela, une fiche
     * pourrait revenir chez un compte désactivé — le « contact sans propriétaire
     * actif » que le §2.3 interdit, réintroduit par la porte de derrière.
     *
     * ⚠ ORDRE : on restaure AVANT de réassigner. La restauration ramène les
     * relances masquées par la cascade (Phase 3) ; c'est seulement une fois
     * revenues qu'elles peuvent suivre le nouveau propriétaire. Réassigner
     * d'abord les laisserait derrière, ouvertes et chez quelqu'un qui n'a pas la
     * fiche — invisibles pour tout le monde.
     *
     * Et la réassignation passe par le SERVICE, jamais par `reassignerA` seul :
     * c'est exactement ce que ce point de vérité unique existe pour garantir
     * (§2.4).
     */
    public function restaurer(RestaurationContactRequest $request, string $contact, Reassignation $service): RedirectResponse
    {
        $fiche = Contact::query()->supprimes()->findOrFail($contact);
        $this->authorize('restore', $fiche);

        $destinataire = User::query()
            ->deLEntreprise($request->user()->entreprise_id)
            ->actifs()
            ->findOrFail($request->validated('proprietaire_id'));

        $fiche->restore();
        $service->unContact($fiche, $destinataire);

        return redirect()
            ->route('responsable.contacts-supprimes')
            ->with('status', 'contact-restaure')
            ->with('restaure_nom', $fiche->nom)
            ->with('restaure_vers', $destinataire->name);
    }

    /**
     * @return Collection<int, User>
     */
    private function destinatairesPossibles(Request $request): Collection
    {
        return User::query()
            ->deLEntreprise($request->user()->entreprise_id)
            ->actifs()
            ->orderBy('name')
            ->get(['id', 'name']);
    }
}
