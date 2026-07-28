@extends('layouts.app')

@section('title', 'Autour de moi')
@section('nav-active', 'carte')
@section('corps-pad', '')

@section('content')
{{--
    « AUTOUR DE MOI » (maquette 4) — la vue liste de la carte.

    Les mêmes pharmacies que la carte, de la plus proche à la plus lointaine. On
    TRIE, on ne calcule aucun itinéraire (§4.4, §9) : le commercial décide de son
    ordre de passage, l'application lui épargne seulement de classer trente
    officines de tête.

    L'onglet Carte reste actif en bas : c'est le même écran sous une autre forme,
    et le taper ramène à la carte. Il n'y a donc pas de flèche de retour — la
    barre du bas en fait office.

    Ce tri n'existe QUE sur cet écran et sur la carte. La liste de contacts de la
    Phase 3 garde ses trois tris et n'en gagne pas un quatrième (§4.4, §9) : deux
    listes de pharmacies aux tris différents seraient déjà de trop.
--}}
<div class="px-4 pb-6 pt-4">
    @if (! $position)
        {{-- Sans position : la liste reste rendue, en ordre alphabétique, avec de
             quoi activer la localisation (§4.4). Une liste ordonnée autrement
             vaut mieux qu'un écran vide, et rien n'est bloqué. --}}
        <div class="mb-4" x-data="{ demande: false }"
             x-on:carte-position.window="demande = $event.detail.active">
            <x-alerte variante="neutre" titre="Pas de tri par distance">
                Sans votre position, les pharmacies sont classées par nom.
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
        <x-etat-vide titre="Aucune pharmacie située">
            La liste par proximité ne peut montrer que les pharmacies dont la position est
            enregistrée. Ajoutez-en une depuis le terrain, sa position suivra.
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
