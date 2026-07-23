<?php

use Illuminate\Support\Facades\Route;

// Accueil : redirige vers /test tant qu'aucun écran métier n'existe (Phase 0).
Route::get('/', fn () => redirect()->route('test.layout'))->name('accueil');

// Page de démonstration du layout mobile.
Route::view('/test', 'test')->name('test.layout');
