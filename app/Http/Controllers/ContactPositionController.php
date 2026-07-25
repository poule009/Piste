<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Reprise de la position d'un contact depuis l'écran de modification (brief §9) :
 * « à utiliser si la position enregistrée est décalée ». On recapte sur place les
 * deux coordonnées, ensemble.
 */
class ContactPositionController extends Controller
{
    public function update(Request $request, string $contact): RedirectResponse
    {
        $user = $request->user();

        $contact = Contact::query()->visiblePar($user)->findOrFail($contact);
        $this->authorize('update', $contact);

        // Reprise = une capture fraîche : les deux coordonnées sont fournies
        // ensemble, bornées comme partout ailleurs (§6).
        $valide = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $contact->update($valide);

        return redirect()
            ->route('contacts.edit', $contact)
            ->with('status', 'position-reprise');
    }
}
