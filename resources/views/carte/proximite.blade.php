@extends('layouts.app')

@section('title', 'Autour de moi')
@section('nav-active', 'carte')
@section('corps-pad', '')

@section('content')
{{--
    « AUTOUR DE MOI » (maquette 4) — la vue liste de la carte.

    Les mêmes contacts que la carte, du plus proche au plus lointain. On TRIE, on
    ne calcule aucun itinéraire (§4.4, §9) : le commercial décide de son ordre de
    passage, l'application lui épargne seulement de classer trente adresses de
    tête.

    L'onglet Carte reste actif en bas : c'est le même écran sous une autre forme,
    et le taper ramène à la carte. Il n'y a donc pas de flèche de retour — la
    barre du bas en fait office.

    Ce tri n'existe QUE sur cet écran et sur la carte. La liste de contacts de la
    Phase 3 garde ses trois tris et n'en gagne pas un quatrième (§4.4, §9) : deux
    listes de contacts aux tris différents seraient déjà de trop.
--}}
<div class="px-4 pb-6 pt-4">
    @if (! $position)
        {{-- Sans position : la liste reste rendue, en ordre alphabétique, avec de
             quoi activer la localisation (§4.4). Une liste ordonnée autrement
             vaut mieux qu'un écran vide, et rien n'est bloqué. --}}
        <div class="mb-4" x-data="{ demande: false }"
             x-on:carte-position.window="demande = $event.detail.active">
            <x-alerte variante="neutre" titre="Pas de tri par distance">
                {{-- « apparaissent » et non « sont classées » : le participe
                     s'accorderait au mot configurable (Phase 11 §2.4). --}}
                Sans votre position, vos {{ $motCibles }} apparaissent par ordre alphabétique.
            </x-alerte>

            <div class="mt-2.5">
                <x-bouton type="button" variante="secondaire"
                          x-on:click="demande = true; window.pisteLocaliser()"
                          x-bind:disabled="demande">
                    <span x-show="! demande">Activer ma position</span>
                    <span x-show="demande" x-cloak>Recherche de votre position…</span>
                </x-bouton>
            </div>
        </div>
    @endif

    @if ($contacts->isEmpty())
        {{-- Même titre que la carte, pour la même raison : il porte sur la
             position, mot fixe (Phase 11 §2.4). Et « Ajoutez-en » sans « une »,
             qui reprendrait le genre du mot configurable. --}}
        <x-etat-vide titre="Aucune position enregistrée">
            La liste par proximité ne peut montrer que les {{ $motCibles }} dont la position est
            enregistrée. Ajoutez-en depuis le terrain, la position suivra.
            <x-slot:action>
                <x-bouton variante="secondaire" :href="route('carte.sans-position')">Voir celles sans position</x-bouton>
            </x-slot:action>
        </x-etat-vide>
    @else
        @foreach ($contacts as $index => $contact)
            <x-ligne-proximite :contact="$contact"
                               :rang="$position ? $index + 1 : null"
                               :metres="$distances[$contact->id] ?? null" />
        @endforeach
    @endif
</div>

@include('carte._localiser')
@endsection
