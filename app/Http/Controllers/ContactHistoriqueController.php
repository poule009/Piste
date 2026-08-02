<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Historique complet d'un contact (brief §9) : la fiche n'en montre que les
 * cinq dernières lignes, cet écran les montre toutes, par blocs, au défilement.
 *
 * Même garde d'isolation que partout : le contact est résolu via une requête
 * scopée (Contact::visiblePar), un identifiant hors périmètre donne un 404.
 */
class ContactHistoriqueController extends Controller
{
    private const PAR_PAGE = 20;

    public function index(Request $request, string $contact): View
    {
        $user = $request->user();

        $contact = Contact::query()->visiblePar($user)->findOrFail($contact);
        $this->authorize('view', $contact);

        $interactions = $contact->interactions()
            // Origine des lignes reprises par une fusion (Phase 8 §2.6), chargée
            // en eager loading : sans elle, vingt lignes fusionnées feraient
            // vingt requêtes pour afficher vingt mentions.
            ->with('fusionneDepuis:id,nom')
            ->orderByDesc('date_evenement')
            ->paginate(self::PAR_PAGE)
            ->withQueryString();

        // Défilement infini : les pages suivantes ne renvoient que les lignes,
        // sentinelle comprise (d'où paginable).
        if ($request->query('fragment') === 'liste') {
            return view('contacts._timeline', ['interactions' => $interactions, 'paginable' => true, 'actions' => true]);
        }

        return view('contacts.historique', [
            'contact' => $contact,
            'interactions' => $interactions,
        ]);
    }
}
