@extends('layouts.invite')

@section('title', 'Bienvenue')

{{--
    La présentation — cinq écrans, moins d'une minute (Phase 10 §2.1).

    UNE SEULE PAGE, cinq panneaux qu'Alpine montre tour à tour : pas de
    navigation serveur entre les écrans. Le parcours est court et sans état à
    retenir ; cinq allers-retours réseau sur une connexion de terrain, pour
    afficher trois lignes de texte, seraient cinq occasions d'attendre.

    Layout `invite` : pas de barre du bas. La présentation n'est pas un onglet,
    on en sort par « Passer » ou par « Commencer », jamais en dérivant ailleurs.

    Le contenu de chaque panneau vit dans son propre fichier `_*.blade.php`, et
    c'est là que le `mode_travail` module les phrases (§2.2).
--}}

@section('content')
    <div x-data="{ ecran: 1, total: 5 }" class="flex min-h-screen flex-col px-6 pt-6 pb-8">

        {{-- Progression : cinq points, plus lisibles qu'un « 2 / 5 » qu'il faut
             lire. Le bouton de sortie reste accessible à chaque écran (§2.3). --}}
        <div class="flex shrink-0 items-center justify-between">
            <div class="flex items-center gap-2" role="presentation">
                @for ($i = 1; $i <= 5; $i++)
                    <span class="h-2 rounded-full transition-all"
                          :class="ecran === {{ $i }} ? 'w-6 bg-navy' : 'w-2 bg-bord'"></span>
                @endfor
            </div>

            @if ($reconsultation)
                <a href="{{ route('profil') }}"
                   class="-mr-3 flex min-h-tactile items-center px-3 text-[15px] text-taupe">Fermer</a>
            @else
                {{-- « Passer » marque quand même la présentation comme vue : la
                     réafficher à la prochaine connexion serait l'imposer (§2.3). --}}
                <form method="POST" action="{{ route('onboarding.termine') }}">
                    @csrf
                    <button type="submit"
                            class="-mr-3 flex min-h-tactile items-center px-3 text-[15px] text-taupe">Passer</button>
                </form>
            @endif
        </div>

        {{-- Les panneaux. x-cloak : sans lui, les cinq s'afficheraient empilés le
             temps qu'Alpine démarre. --}}
        <div class="flex flex-1 flex-col justify-center py-6">
            @foreach (['bienvenue', 'ma-journee', 'ajouter', 'compte-rendu', 'installer'] as $rang => $panneau)
                <div x-show="ecran === {{ $rang + 1 }}" x-cloak>
                    @include('onboarding._'.$panneau)
                </div>
            @endforeach
        </div>

        {{-- Avancer, puis sortir. Un seul bouton à l'écran à la fois : il n'y a
             qu'une chose à faire. --}}
        <div class="shrink-0">
            <div x-show="ecran < total">
                <x-bouton type="button" x-on:click="ecran++">Suivant</x-bouton>
            </div>

            <div x-show="ecran === total" x-cloak>
                @if ($reconsultation)
                    <x-bouton :href="route('profil')">Terminer</x-bouton>
                @else
                    <form method="POST" action="{{ route('onboarding.termine') }}">
                        @csrf
                        <x-bouton type="submit">Commencer</x-bouton>
                    </form>
                @endif
            </div>

            <button type="button" x-show="ecran > 1" x-cloak x-on:click="ecran--"
                    class="mt-2 flex h-11 w-full items-center justify-center text-[15px] text-taupe">
                Revenir en arrière
            </button>
        </div>
    </div>
@endsection
