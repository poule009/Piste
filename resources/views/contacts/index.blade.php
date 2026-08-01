@extends('layouts.app')

@section('title', 'Contacts')
@section('nav-active', 'contacts')
@section('corps-pad', '')

@section('content')
@php
    $triLibelles = [
        'recents' => "Récents d'abord",
        'anciens' => "Anciens d'abord",
        'nom' => 'Nom A → Z',
    ];
    $filtreLibelle = $statut?->libelle() ?? 'Tous les contacts';
    $triLibelle = $triLibelles[$tri];

    // Options du filtre statut : « Tous » (valeur vide) puis les cinq statuts.
    $optionsStatut = ['' => 'Tous'];
    foreach (\App\Enums\StatutContact::cases() as $cas) {
        $optionsStatut[$cas->value] = $cas->libelle();
    }
@endphp

<div class="relative flex-1">
    {{-- Recherche. Conserve le filtre et le tri courants pour ne pas les perdre. --}}
    <form method="GET" action="{{ route('contacts.index') }}" class="px-4 pt-3" role="search">
        <input type="hidden" name="statut" value="{{ $statut?->value }}">
        <input type="hidden" name="tri" value="{{ $tri }}">
        <input type="search" name="q" value="{{ $terme }}" enterkeyhint="search"
               autocapitalize="none" autocorrect="off" spellcheck="false"
               placeholder="Rechercher un nom, une zone, un numéro"
               class="h-14 w-full rounded-md border border-bord bg-white px-4 text-base text-navy outline-none placeholder:text-taupe-clair focus:outline-2 focus:-outline-offset-2 focus:outline-navy">
    </form>

    {{-- Ligne de contrôle unique + panneau filtre & tri. --}}
    <div x-data="{ panneau: false }" class="mt-3">
        <x-ligne-controle :filtre="$filtreLibelle" :tri="$triLibelle" x-on:click="panneau = true" />

        <x-panneau titre="Afficher" x-show="panneau" x-transition.opacity
                   x-on:click.self="panneau = false" style="display:none">
            <form method="GET" action="{{ route('contacts.index') }}">
                <input type="hidden" name="q" value="{{ $terme }}">

                <div class="mb-5">
                    <p class="mb-2.5 text-[13px] font-semibold uppercase tracking-wide text-taupe">Statut</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($optionsStatut as $valeur => $libelle)
                            <label class="inline-flex min-h-tactile cursor-pointer items-center rounded-full border border-bord bg-white px-4 text-[15px] has-[:checked]:border-navy has-[:checked]:bg-navy has-[:checked]:font-semibold has-[:checked]:text-white">
                                <input type="radio" name="statut" value="{{ $valeur }}" class="sr-only"
                                       @checked(($statut?->value ?? '') === $valeur)>
                                {{ $libelle }}
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="mb-6">
                    <p class="mb-2.5 text-[13px] font-semibold uppercase tracking-wide text-taupe">Trier par</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($triLibelles as $valeur => $libelle)
                            <label class="inline-flex min-h-tactile cursor-pointer items-center rounded-full border border-bord bg-white px-4 text-[15px] has-[:checked]:border-navy has-[:checked]:bg-navy has-[:checked]:font-semibold has-[:checked]:text-white">
                                <input type="radio" name="tri" value="{{ $valeur }}" class="sr-only" @checked($tri === $valeur)>
                                {{ $libelle }}
                            </label>
                        @endforeach
                    </div>
                </div>

                <x-bouton type="submit">Appliquer</x-bouton>
            </form>
        </x-panneau>
    </div>

    {{-- Liste, ou l'un des trois états vides distincts (§8). --}}
    <div class="px-4 pb-28 pt-4">
        @if ($contacts->total() === 0)
            @if ($terme !== '')
                <x-etat-vide titre="Aucun résultat">
                    Rien ne correspond à « {{ $terme }} » dans vos contacts.
                    <x-slot:action>
                        <x-bouton variante="secondaire"
                                  :href="route('contacts.index', array_filter(['statut' => $statut?->value, 'tri' => $tri]))">
                            Effacer la recherche
                        </x-bouton>
                    </x-slot:action>
                </x-etat-vide>
            @elseif ($statut !== null)
                <x-etat-vide :titre="'Aucun contact '.mb_strtolower($statut->libelle())">
                    Vous avez {{ $totalVisible }} {{ \Illuminate\Support\Str::plural('contact', $totalVisible) }},
                    mais aucun ne porte ce statut pour l'instant.
                    <x-slot:action>
                        <x-bouton variante="secondaire" :href="route('contacts.index', array_filter(['tri' => $tri]))">
                            Afficher tous les contacts
                        </x-bouton>
                    </x-slot:action>
                </x-etat-vide>
            @else
                {{-- « Aucun contact » et non « Aucune {mot} » : le déterminant
                     s'accorderait au mot configurable, dont Piste ignore le
                     genre (Phase 11 §2.4). Le mot reste visible juste après, au
                     pluriel — « vos » est invariable. --}}
                <x-etat-vide titre="Aucun contact">
                    Vos {{ $motCibles }} apparaîtront ici. Ajoutez la première fiche depuis le terrain,
                    quand vous y êtes : la position sera enregistrée automatiquement.
                    <x-slot:action>
                        <x-bouton variante="secondaire" :href="route('contacts.create')">Ajouter : {{ $motCible }}</x-bouton>
                    </x-slot:action>
                </x-etat-vide>
            @endif
        @else
            <div id="liste-contacts" data-liste-infinie>
                @include('contacts._rows')
            </div>
        @endif
    </div>

    {{-- FAB : seul élément amber plein de la phase (§9). --}}
    <a href="{{ route('contacts.create') }}"
       class="fixed bottom-20 right-5 z-30 flex h-16 w-16 items-center justify-center rounded-full bg-amber text-4xl leading-none text-white shadow-[0_8px_24px_rgba(28,43,58,.28)]"
       aria-label="Ajouter : {{ $motCible }}">+</a>

    {{-- Bandeau d'annulation après suppression (§3.7), auto-masqué. --}}
    @if (session('contact_supprime_id'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 6000)"
             x-transition class="fixed inset-x-4 bottom-20 z-40 mx-auto flex max-w-md items-center justify-between gap-3 rounded-md bg-navy px-4 py-3.5 text-white shadow-[0_8px_24px_rgba(0,0,0,.3)]">
            {{-- « Fiche supprimée — Nom » et non « Nom supprimée » : le participe
                 s'accordait au nom du contact, féminin par hasard tant qu'il
                 s'agissait de pharmacies (Phase 11 §2.4). --}}
            <span class="text-[15px]">Fiche supprimée — {{ session('contact_supprime_nom') }}</span>
            <form method="POST" action="{{ route('contacts.restore', session('contact_supprime_id')) }}">
                @csrf
                <button type="submit" class="flex min-h-tactile items-center px-1 text-[15px] font-semibold underline">Annuler</button>
            </form>
        </div>
    @endif
</div>

@include('contacts._defilement')
@endsection
