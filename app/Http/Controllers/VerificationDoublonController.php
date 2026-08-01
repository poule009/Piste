<?php

namespace App\Http\Controllers;

use App\Enums\EtatDoublonTelephone;
use App\Services\RechercheDoublon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Vérification de doublon appelée à la SORTIE d'un champ (brief §3.2), pas à
 * chaque frappe. Limitée en fréquence sur la route (30/min/utilisateur).
 *
 * Ne renvoie QUE le strict nécessaire à l'affichage du message (§5). En
 * particulier, quand le téléphone correspond au contact d'un collègue, la réponse
 * ne contient rien d'autre que l'état « collegue » : ni nom, ni zone, ni
 * propriétaire (§7). Cette garantie tient au type ResultatDoublonTelephone, qui
 * ne porte le contact que dans le cas « mien ».
 *
 * Côté client, un échec réseau est silencieux : la vérification ne bloque jamais
 * l'enregistrement si elle ne peut pas aboutir (§7).
 */
class VerificationDoublonController extends Controller
{
    public function __invoke(Request $request, RechercheDoublon $recherche): JsonResponse
    {
        $donnees = $request->validate([
            'champ' => ['required', 'in:telephone,email'],
            'valeur' => ['nullable', 'string', 'max:190'],
            // Facultatif, pour l'édition : ne pas se signaler comme son propre doublon.
            'contact_id' => ['nullable', 'integer'],
            'interlocuteur_id' => ['nullable', 'integer'],
        ]);

        if ($donnees['champ'] === 'telephone') {
            $resultat = $recherche->telephoneOfficine(
                $donnees['valeur'] ?? null,
                $request->user(),
                $donnees['contact_id'] ?? null,
            );

            $reponse = ['etat' => $resultat->etat->value];

            // Détails UNIQUEMENT pour mon propre contact.
            if ($resultat->etat === EtatDoublonTelephone::Mien) {
                // Clé « nom » et non « pharmacie » : la réponse ne parle plus le
                // vocabulaire d'un secteur (Phase 11 §2.4).
                $reponse['nom'] = $resultat->contact->nom;
                $reponse['zone'] = $resultat->contact->zone;
                $reponse['url'] = route('contacts.show', $resultat->contact);
            }

            return response()->json($reponse);
        }

        return response()->json([
            'existe' => $recherche->emailInterlocuteurExiste(
                $donnees['valeur'] ?? null,
                $donnees['interlocuteur_id'] ?? null,
            ),
        ]);
    }
}
