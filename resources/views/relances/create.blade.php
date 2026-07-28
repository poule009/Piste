@extends('layouts.invite')

@section('title', 'Programmer une relance')

@php
    // Reprise après erreur : la date saisie, sinon le premier raccourci.
    $defaut = collect($raccourcis)->first()->toDateString();
    $echeance = old('echeance', $defaut);

    // L'heure ne se rouvre que si elle avait été renseignée : sans elle, le cas
    // normal est un rappel dans la journée (§3.2).
    $avecHeure = filled(old('heure'));
@endphp

@section('content')
{{--
    Relance directe depuis la fiche (§3.6) — pour un simple rappel, sans échange
    à noter. Trois champs seulement : quand, éventuellement à quelle heure, et
    pourquoi.
--}}
<div class="flex shrink-0 items-center gap-1 bg-navy py-3.5 pl-2 pr-4 text-white">
    <a href="{{ route('contacts.show', $contact) }}"
       class="flex min-h-tactile w-12 shrink-0 items-center justify-center text-[26px] leading-none"
       aria-label="Retour">&#8249;</a>
    <div class="min-w-0">
        <h2 class="truncate font-title text-[21px] font-bold leading-none">Programmer une relance</h2>
        <p class="mt-[3px] truncate font-mono text-[13px] text-white/60">{{ $contact->nom }}</p>
    </div>
</div>

<div class="flex-1 px-[18px] py-6">
    {{-- Arrivée depuis « Oui, consigner l'envoi » (Phase 6 §3.2) : la ligne est
         déjà dans l'historique, on enchaîne sur la suite naturelle du geste —
         « je repasse quand ? ». Rien n'oblige à programmer : quitter cet écran
         laisse la consignation en place. --}}
    @if (session('status') === 'email-consigne')
        <div class="mb-5">
            <x-alerte variante="succes" titre="Envoi consigné">
                Programmez une relance de suivi, ou revenez à la fiche.
            </x-alerte>
        </div>
    @endif

    <form method="POST" action="{{ route('relances.store', $contact) }}"
          x-data="{ echeance: '{{ $echeance }}', avecHeure: {{ $avecHeure ? 'true' : 'false' }} }">
        @csrf

        <label for="relance-echeance" class="mb-2 block text-sm font-semibold">Quand ?</label>

        <div class="mb-4 flex flex-wrap gap-2">
            {{-- La classe statique double le x-bind : le raccourci retenu est déjà
                 marqué dans le HTML servi, sans attendre qu'Alpine démarre. --}}
            @foreach ($raccourcis as $libelle => $date)
                @php $actif = $echeance === $date->toDateString(); @endphp
                <button type="button" x-on:click="echeance = '{{ $date->toDateString() }}'"
                        x-bind:class="echeance === '{{ $date->toDateString() }}'
                            ? 'border-navy bg-navy font-semibold text-white'
                            : 'border-bord bg-white'"
                        @class([
                            'inline-flex min-h-tactile items-center rounded-full border px-4 text-[15px]',
                            'border-navy bg-navy font-semibold text-white' => $actif,
                            'border-bord bg-white' => ! $actif,
                        ])>
                    {{ $libelle }}
                </button>
            @endforeach
        </div>

        {{-- `value` en plus de x-model : la date saisie (ou le raccourci par
             défaut) est déjà dans le HTML rendu, avant qu'Alpine ne démarre. --}}
        <input id="relance-echeance" type="date" name="echeance" x-model="echeance"
               value="{{ $echeance }}" min="{{ today()->toDateString() }}"
               @if ($errors->has('echeance')) aria-invalid="true" aria-describedby="relance-echeance-aide" @endif
               class="h-14 w-full rounded-md bg-white px-4 font-mono text-base text-navy outline-none focus:outline-2 focus:-outline-offset-2 focus:outline-navy {{ $errors->has('echeance') ? 'border-2 border-rouge' : 'border border-bord' }}">

        @error('echeance')
            <p id="relance-echeance-aide" class="mt-2 text-sm font-medium text-rouge" role="alert">{{ $message }}</p>
        @else
            <p class="mt-2 mb-4 text-sm text-taupe">Date précise si besoin.</p>
        @enderror

        {{-- Bascule d'heure. La ligne entière est la cible tactile : 48 px de
             haut, et non le seul interrupteur de 28 px. --}}
        <button type="button" x-on:click="avecHeure = ! avecHeure"
                role="switch" aria-checked="{{ $avecHeure ? 'true' : 'false' }}"
                x-bind:aria-checked="avecHeure ? 'true' : 'false'"
                class="mt-4 flex min-h-tactile w-full items-center justify-between gap-3 rounded-md border border-bord bg-white px-4 py-3 text-left">
            <span class="text-[15px] font-medium">Ajouter une heure</span>
            <span class="relative h-7 w-12 shrink-0 rounded-full transition-colors"
                  x-bind:class="avecHeure ? 'bg-navy' : 'bg-creme-fonce'" aria-hidden="true">
                <span class="absolute top-[3px] h-[22px] w-[22px] rounded-full bg-white transition-all"
                      x-bind:class="avecHeure ? 'left-[23px]' : 'left-[3px]'"></span>
            </span>
        </button>

        <p class="mt-2 text-sm text-taupe">
            Sans heure, c'est un rappel dans la journée. Avec, c'est un rendez-vous.
        </p>

        {{-- Désactivé quand la bascule est fermée : une heure saisie puis
             abandonnée ne doit pas transformer le rappel en rendez-vous. --}}
        <div x-show="avecHeure" x-cloak class="mt-4">
            <label for="relance-heure" class="mb-2 block text-sm font-semibold">Heure</label>
            <input id="relance-heure" type="time" name="heure" value="{{ old('heure') }}"
                   x-bind:disabled="! avecHeure"
                   class="h-14 w-full rounded-md bg-white px-4 font-mono text-base text-navy outline-none focus:outline-2 focus:-outline-offset-2 focus:outline-navy {{ $errors->has('heure') ? 'border-2 border-rouge' : 'border border-bord' }}">
            @error('heure')
                <p class="mt-2 text-sm font-medium text-rouge" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="mt-5">
            <x-champ name="motif" label="Motif" maxlength="120"
                     placeholder="Ex. Rappeler pour le devis" />
        </div>

        <x-bouton type="submit">Programmer</x-bouton>
    </form>
</div>
@endsection
