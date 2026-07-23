@extends('layouts.app')

@section('title', 'Ma journée')
@section('nav-active', 'journee')

@section('content')
    {{-- Démonstration des trois polices (chacune doit être visuellement distincte) --}}
    <section class="mb-4 rounded-lg border border-gray-200 bg-white p-4">
        <h2 class="mb-3 font-title text-base font-extrabold text-navy">Polices</h2>
        <p class="font-title text-xl font-extrabold text-navy">Overpass 800 — Titres</p>
        <p class="font-sans text-base text-gray-700">IBM Plex Sans — texte courant de l'interface.</p>
        <p class="font-mono text-sm text-navy-500">IBM Plex Mono — +221 77 123 45 67 · 12 500 F</p>
    </section>

    {{-- Démonstration des quatre couleurs du design system --}}
    <section class="mb-4 rounded-lg border border-gray-200 bg-white p-4">
        <h2 class="mb-3 font-title text-base font-extrabold text-navy">Couleurs</h2>
        <div class="grid grid-cols-2 gap-2">
            <div class="rounded-md bg-navy px-3 py-3 text-sm font-semibold text-white">Navy</div>
            <div class="rounded-md bg-amber px-3 py-3 text-sm font-semibold text-white">Amber</div>
            <div class="rounded-md bg-vert px-3 py-3 text-sm font-semibold text-white">Vert</div>
            <div class="rounded-md bg-rouge px-3 py-3 text-sm font-semibold text-white">Rouge</div>
        </div>
        <div class="mt-2 grid grid-cols-3 gap-2">
            <span class="rounded-md border border-amber-border bg-amber-soft px-2 py-1 text-center text-xs text-amber-dark">soft</span>
            <span class="rounded-md border border-vert-border bg-vert-soft px-2 py-1 text-center text-xs text-vert-dark">soft</span>
            <span class="rounded-md border border-rouge-border bg-rouge-soft px-2 py-1 text-center text-xs text-rouge-dark">soft</span>
        </div>
    </section>

    {{-- Démonstration Alpine.js : compteur interactif --}}
    <section class="mb-4 rounded-lg border border-gray-200 bg-white p-4" x-data="{ count: 0 }">
        <h2 class="mb-3 font-title text-base font-extrabold text-navy">Alpine.js</h2>
        <div class="flex items-center gap-3">
            <button type="button" x-on:click="count--"
                    class="flex h-tactile w-tactile items-center justify-center rounded-md bg-navy text-xl font-bold text-white">−</button>
            <span class="font-mono text-2xl text-navy" x-text="count">0</span>
            <button type="button" x-on:click="count++"
                    class="flex h-tactile w-tactile items-center justify-center rounded-md bg-navy text-xl font-bold text-white">+</button>
        </div>
        <p class="mt-2 text-xs text-gray-500">Si les boutons modifient le nombre, Alpine est chargé.</p>
    </section>

    {{-- Blocs de remplissage pour provoquer le défilement vertical --}}
    @foreach (['Prospect à rappeler', 'Visite prévue', 'Devis à envoyer', 'Relance client'] as $i => $titre)
        <article class="mb-4 rounded-md border border-gray-200 bg-white p-4">
            <h3 class="font-title text-base font-bold text-navy">{{ $titre }}</h3>
            <p class="mt-1 font-mono text-xs text-gray-500">Aujourd'hui · 1{{ $i }}:30</p>
            <p class="mt-2 text-sm text-gray-600">
                Bloc de contenu de démonstration, assez haut pour que la zone
                centrale défile sous le header et au-dessus de la barre de navigation.
            </p>
        </article>
    @endforeach

    {{-- Bouton principal amber pleine largeur --}}
    <button type="button"
            class="mt-2 flex min-h-tactile w-full items-center justify-center rounded-md bg-amber px-4 text-base font-semibold text-white active:bg-amber-dark">
        Nouvelle prospection
    </button>
@endsection
