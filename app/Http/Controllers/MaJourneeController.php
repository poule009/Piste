<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Écran d'accueil « Ma journée ». État vide provisoire en Phase 1 : il n'y a
 * pas encore de tableau de bord. Responsable et agent y atterrissent tous deux
 * après connexion.
 */
class MaJourneeController extends Controller
{
    public function index(Request $request): View
    {
        return view('ma-journee.index', [
            'utilisateur' => $request->user(),
        ]);
    }
}
