@extends('layouts.app')

@section('title', 'Contacts')
@section('nav-active', 'contacts')
@section('corps-pad', '')

@section('content')
{{--
    LA LISTE DE CONTACTS.

    TÉLÉPHONE (Phase 3, inchangé) — recherche, ligne de contrôle qui ouvre le
    tiroir filtre & tri, puis les cartes en pile, et le « + » flottant.

    GRAND ÉCRAN (Phase 12 §2.4) — MAÎTRE-DÉTAIL : la liste tient dans une
    colonne de 340px à gauche, la fiche du contact choisi occupe le reste à
    droite. Sur un écran large, la liste seule laisserait les deux tiers de la
    page vides, et lire une fiche coûterait un aller-retour complet.

    Le filtre passe du tiroir montant au menu déroulant ancré sous son bouton ;
    les mêmes options, dans [[contacts._filtres]], servent les deux.

    Rien de tout cela n'est décidé côté serveur : ce sont les mêmes éléments,
    redisposés par des classes `bureau:`. Le redimensionnement en direct suit
    donc sans recharger la page.
--}}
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
    {{-- Ligne de contrôle DESKTOP : menu ancré sous son bouton (§2.4). Absente
         sous le seuil, où c'est la ligne de contrôle pleine largeur, plus bas,
         qui sert — avec son tiroir. --}}
    <x-menu-ancre class="bureau:mb-4" :libelle="$filtreLibelle" :complement="$triLibelle"
                  titre="Filtrer et trier">
        @include('contacts._filtres', ['dense' => true])
    </x-menu-ancre>

    <div class="bureau:flex bureau:h-[calc(100vh-190px)] bureau:overflow-hidden bureau:rounded-lg bureau:border bureau:border-bord bureau:bg-white">

        {{-- ===================== La liste (le « maître ») ===================== --}}
        <div class="bureau:w-[340px] bureau:shrink-0 bureau:overflow-y-auto bureau:border-r bureau:border-sep">
            {{-- Recherche. Conserve le filtre et le tri courants pour ne pas les perdre. --}}
            <form method="GET" action="{{ route('contacts.index') }}"
                  class="px-4 pt-3 bureau:border-b bureau:border-sep bureau:p-3.5" role="search">
                <input type="hidden" name="statut" value="{{ $statut?->value }}">
                <input type="hidden" name="tri" value="{{ $tri }}">
                <input type="search" name="q" value="{{ $terme }}" enterkeyhint="search"
                       autocapitalize="none" autocorrect="off" spellcheck="false"
                       placeholder="Rechercher un nom, une zone, un numéro"
                       class="h-14 w-full rounded-md border border-bord bg-white px-4 text-base text-navy outline-none placeholder:text-taupe-clair focus:outline-2 focus:-outline-offset-2 focus:outline-navy bureau:h-10 bureau:px-3 bureau:text-sm">
            </form>

            {{-- Ligne de contrôle unique + panneau filtre & tri (téléphone). --}}
            <div x-data="{ panneau: false }" class="mt-3 bureau:hidden">
                <x-ligne-controle :filtre="$filtreLibelle" :tri="$triLibelle" x-on:click="panneau = true" />

                <x-panneau titre="Afficher" x-show="panneau" x-transition.opacity
                           x-on:click.self="panneau = false" style="display:none">
                    @include('contacts._filtres')
                </x-panneau>
            </div>

            {{-- Liste, ou l'un des trois états vides distincts (§8). --}}
            <div class="px-4 pb-28 pt-4 bureau:px-3 bureau:pb-4 bureau:pt-3">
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
        </div>

        {{-- ===================== La fiche (le « détail ») =====================

             Conteneur STABLE : c'est son contenu que le JS remplace au
             changement de sélection, jamais lui-même. `contents` le rend
             transparent à la mise en page — voir [[contacts._detail]]. --}}
        <div data-detail-contact class="contents">
            @include('contacts._detail', $detail ?? ['contact' => null])
        </div>
    </div>

    {{-- FAB : seul élément amber plein de la phase (§9). Il reste flottant sur
         grand écran, au coin bas-droit du contenu — la barre du bas ayant
         disparu au-dessus du seuil, il n'a plus à s'en écarter. --}}
    <a href="{{ route('contacts.create') }}"
       class="fixed bottom-20 right-5 z-30 flex h-16 w-16 items-center justify-center rounded-full bg-amber text-4xl leading-none text-white shadow-[0_8px_24px_rgba(28,43,58,.28)] bureau:bottom-8 bureau:right-8"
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

{{-- L'état Alpine partagé du compte-rendu, dont a besoin la modale du panneau
     de détail : un <script> injecté par innerHTML ne s'exécuterait pas, il doit
     donc être posé une fois par l'écran hôte et non par le fragment. --}}
@include('comptes-rendus._script')

@include('contacts._defilement')
@include('contacts._maitre-detail')
@endsection
