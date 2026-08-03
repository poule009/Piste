@extends('layouts.invite')

@section('title', $contact->nom)

@section('content')
{{--
    La fiche PLEINE PAGE : le gabarit d'écran seul — barre navy avec retour et
    menu d'actions, puis le corps, puis la confirmation de suppression.

    Le corps lui-même vit dans [[contacts._fiche]] depuis la Phase 12 (§3) :
    c'est le même contenu que sert le panneau de droite du maître-détail, sur
    grand écran. Une seule fiche, deux cadres.

    Cet écran-ci n'est pas redisposé au-dessus du seuil : il reste la fiche en
    profondeur — celle qu'on atteint depuis Ma journée, depuis la carte ou par
    un lien direct — et il garde donc son gabarit téléphone, centré. Le
    maître-détail, lui, est la disposition de l'ÉCRAN DE LISTE.
--}}
@php
    // Décompte annoncé par la confirmation de suppression (§3.7).
    $nbHistorique = $totalInteractions;
    $nbInterlocuteurs = $contact->interlocuteurs->count();
    $nbRelances = $contact->taches_count;
@endphp

<div x-data="{ menu: false, confirmer: false }" class="flex min-h-screen flex-col">
    {{-- En-tête : retour, titre, menu d'actions ⋯ --}}
    <div class="flex shrink-0 items-center gap-1 bg-navy py-4 pl-2 pr-2 text-white">
        <a href="{{ route('contacts.index') }}"
           class="flex min-h-tactile w-12 shrink-0 items-center justify-center text-[26px] leading-none"
           aria-label="Retour">&#8249;</a>
        <h2 class="flex-1 truncate font-title text-[22px] font-bold leading-none">Contact</h2>

        <div class="relative shrink-0">
            <button type="button" x-on:click="menu = !menu"
                    class="flex min-h-tactile w-11 items-center justify-center text-2xl leading-none"
                    aria-label="Actions">&#8943;</button>
            <div x-show="menu" x-cloak x-on:click.outside="menu = false"
                 class="absolute right-0 top-12 z-20 w-60 overflow-hidden rounded-lg border border-bord bg-white text-navy shadow-[0_12px_32px_rgba(28,43,58,.16)]">
                <a href="{{ route('contacts.edit', $contact) }}"
                   class="flex min-h-tactile items-center px-5 py-3 text-base">Modifier la fiche</a>
                <button type="button" x-on:click="menu = false; confirmer = true"
                        class="flex min-h-tactile w-full items-center border-t border-sep px-5 py-3 text-left text-base font-medium text-rouge">
                    Supprimer la fiche
                </button>
            </div>
        </div>
    </div>

    <div class="flex-1 overflow-y-auto">
        @include('contacts._fiche')
    </div>

    {{-- Confirmation de suppression : nomme le contact et ce qui disparaît (§3.7). --}}
    <div x-show="confirmer" x-cloak x-on:click.self="confirmer = false"
         class="fixed inset-0 z-40 flex items-center bg-navy/45 p-6">
        <div class="w-full rounded-lg bg-creme p-6">
            <h3 class="mb-2.5 font-title text-[22px] font-bold">Supprimer {{ $contact->nom }} ?</h3>
            <p class="mb-5 text-[15px] leading-relaxed text-taupe">
                {{ $nbHistorique }} {{ \Illuminate\Support\Str::plural('ligne', $nbHistorique) }} d'historique,
                {{ $nbInterlocuteurs }} {{ \Illuminate\Support\Str::plural('interlocuteur', $nbInterlocuteurs) }}
                et {{ $nbRelances }} {{ \Illuminate\Support\Str::plural('relance', $nbRelances) }}
                seront masqués en même temps.
            </p>
            <form method="POST" action="{{ route('contacts.destroy', $contact) }}" class="mb-2.5">
                @csrf
                @method('DELETE')
                <button type="submit"
                        class="flex h-14 w-full items-center justify-center rounded-md border border-rouge bg-white px-4 text-base font-semibold text-rouge">
                    Supprimer
                </button>
            </form>
            <x-bouton variante="secondaire" type="button" x-on:click="confirmer = false">Annuler</x-bouton>
        </div>
    </div>
</div>
@endsection
