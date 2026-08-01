@extends('layouts.invite')

@section('title', 'Carte')

@push('assets')
    {{-- Entrée Vite dédiée : Leaflet et son plugin de regroupement ne sont
         chargés que par cet écran (voir resources/js/carte.js). --}}
    @vite('resources/js/carte.js')
@endpush

@section('content')
{{--
    LA CARTE (maquettes 1, 2, 3, 5, 6).

    Écran de suivi : il montre les pharmacies DÉJÀ enregistrées qui portent une
    position, et elles seules (§2). Ni découverte d'officines, ni création en
    tapant un point vide — une pharmacie se crée devant sa porte, avec le GPS
    capté sur place (Phase 3).

    layouts.invite et non layouts.app : la carte occupe l'écran jusqu'au bord
    haut, sans en-tête navy. Elle porte donc elle-même sa barre du bas. L'en-tête
    ne réapparaît que dans l'état « fond de carte indisponible » (maquette 6), où
    il n'y a plus de carte à laisser respirer.

    Les panneaux sont pilotés par Alpine, à partir des évènements qu'émet le JS de
    la carte. Rien de ce qui suit ne dépend de Leaflet pour s'afficher : sans JS,
    l'utilisateur garde la ligne de contrôle, le compte des pharmacies sans
    position et sa barre de navigation.
--}}
@php
    // Les filtres actifs voyagent avec toutes les URL de l'écran, pour qu'aucun
    // aller-retour ne les perde en route.
    $filtres = array_filter(['zone' => $zone, 'statut' => $statut?->value]);

    $libelleZone = $zone ?? 'Toutes les zones';
    $libelleStatut = $statut?->libelle() ?? 'Tous les statuts';
@endphp

<div class="flex min-h-screen flex-col"
     x-data="{
         panneau: false,
         choix: null,          // le contact de la carte-info, null = fermée
         positionActive: null, // null tant que le téléphone n'a pas répondu
         marqueurs: null,      // nombre de contacts placés, null tant qu'inconnu
         tuilesHs: false,
     }"
     x-on:carte-info.window="choix = $event.detail"
     x-on:carte-fermer.window="choix = null"
     x-on:carte-total.window="marqueurs = $event.detail.total"
     x-on:carte-tuiles-hs.window="tuilesHs = true"
     x-on:carte-position.window="positionActive = $event.detail.active">

    @if ($nbSitueesEnTout === 0)
        {{-- Rien à placer sur la carte, jamais (§7). On ne rend pas une carte
             vide sur laquelle il n'y aurait rien à taper : on dit ce qui manque
             et on renvoie là où ça se répare — le terrain. --}}
        <x-entete titre="Carte" />

        <div class="flex-1 p-4">
            {{-- « Aucune position enregistrée » : le titre parle de la position,
                 mot fixe, et non du mot configurable qu'il faudrait accorder
                 (Phase 11 §2.4). Le mot lui-même suit, précédé d'un nombre —
                 un chiffre ne s'accorde pas. --}}
            <x-etat-vide titre="Aucune position enregistrée">
                @if ($nbSansPosition > 0)
                    {{ $nbSansPosition }} {{ $nbSansPosition > 1 ? $motCibles : $motCible }} sans position
                    pour l'instant. Ouvrez une fiche depuis le terrain pour l'enregistrer.
                @else
                    Ajoutez votre première fiche depuis le terrain, quand vous y êtes.
                    Sa position sera enregistrée en même temps.
                @endif

                <x-slot:action>
                    @if ($nbSansPosition > 0)
                        <x-bouton variante="secondaire" :href="route('carte.sans-position')">Voir la liste</x-bouton>
                    @else
                        <x-bouton variante="secondaire" :href="route('contacts.create')">Ajouter : {{ $motCible }}</x-bouton>
                    @endif
                </x-slot:action>
            </x-etat-vide>
        </div>
    @else
        <div class="relative flex-1" x-show="! tuilesHs">
            {{-- Le fond de carte. z-0 en fait un contexte d'empilement, sans quoi
                 les contrôles internes de Leaflet (z-index 1000) passeraient
                 par-dessus les panneaux qui suivent. --}}
            <div data-carte class="absolute inset-0 z-0 bg-creme-fonce"
                 data-donnees="{{ route('carte.donnees', $filtres) }}"
                 data-filtre="{{ $filtres ? '1' : '0' }}"
                 role="application" aria-label="Carte de vos {{ $motCibles }}"></div>

            <x-controle-carte :zone="$libelleZone" :statut="$libelleStatut"
                              :proximite="route('carte.proximite', $filtres)"
                              x-on:click="panneau = true" />

            {{-- Recentrer sur ma position. Sert aussi de seconde chance quand la
                 localisation a été refusée puis autorisée : il la redemande. --}}
            <button type="button" x-on:click="$dispatch('carte-localiser')"
                    class="absolute right-3.5 bottom-[100px] z-10 flex h-tactile w-tactile items-center justify-center rounded-full border border-bord bg-white text-navy shadow-[0_3px_10px_rgba(28,43,58,.18)]"
                    aria-label="Recentrer sur ma position">
                <x-icone-carte name="recentrer" class="h-[22px] w-[22px]" />
            </button>

            <x-carte-info />

            {{-- Les bandeaux du bas occupent tous LE MÊME emplacement : ils
                 s'excluent l'un l'autre, et tous cèdent la place à la carte-info.
                 Trois panneaux empilés là, ce serait la carte entièrement
                 recouverte. L'ordre des conditions dit la priorité : ce qui vient
                 d'être touché d'abord, puis ce qui empêche de trier, puis ce qui
                 manque. --}}
            <x-bandeau-carte x-show="! choix && positionActive === false" x-cloak>
                Position désactivée — pas de tri par distance
                <x-slot:action>
                    <button type="button" x-on:click="$dispatch('carte-localiser')"
                            class="flex min-h-tactile shrink-0 items-center whitespace-nowrap px-1 text-sm font-semibold text-navy">
                        Activer
                    </button>
                </x-slot:action>
            </x-bandeau-carte>

            <x-bandeau-carte x-show="! choix && positionActive !== false && marqueurs === 0" x-cloak
                             :lien="route('carte')" libelle="Tout afficher">
                Aucun résultat pour ce filtre
            </x-bandeau-carte>

            @if ($nbSansPosition > 0)
                {{-- Sans x-cloak, volontairement : ce bandeau est un fait connu du
                     serveur, il doit rester lisible même si Alpine ne démarre
                     jamais. Les deux précédents dépendent du JS pour exister. --}}
                <x-bandeau-carte x-show="! choix && positionActive !== false && marqueurs !== 0"
                                 :lien="route('carte.sans-position')" libelle="Voir la liste">
                    {{-- Le nombre porte l'accord, pas un déterminant : « 3 hôpitaux »
                         comme « 3 pharmacies » (Phase 11 §2.4). --}}
                    <b class="font-semibold">{{ $nbSansPosition }} {{ $nbSansPosition > 1 ? $motCibles : $motCible }}</b> sans position
                </x-bandeau-carte>
            @endif
        </div>

        {{-- Fond de carte indisponible (maquette 6, §3). Les tuiles sont la seule
             ressource externe de l'application : quand elles ne viennent pas, on
             le dit, et on rappelle que les pharmacies restent consultables en
             liste. Jamais un écran gris muet. --}}
        <div x-show="tuilesHs" x-cloak class="flex flex-1 flex-col">
            <x-entete titre="Carte" />

            <div class="flex flex-1 flex-col items-center justify-center gap-2 px-7 py-10 text-center">
                <span class="mb-1 text-taupe-clair"><x-icone-carte name="carte-pliee" class="h-10 w-10" /></span>
                <h4 class="font-title text-[22px] font-bold">Carte indisponible</h4>
                <p class="max-w-[280px] text-[15px] leading-relaxed text-taupe">
                    Le fond de carte n'a pas pu se charger. Vérifiez votre connexion et réessayez.
                </p>

                <div class="mt-3.5 w-full max-w-[280px]">
                    <x-bouton type="button" x-on:click="window.location.reload()">Réessayer</x-bouton>
                </div>

                <p class="mt-3.5 text-sm text-taupe">
                    Vous pouvez aussi consulter vos {{ $motCibles }} dans
                    <a href="{{ route('contacts.index') }}" class="font-semibold text-navy underline">la liste</a>.
                </p>
            </div>
        </div>

        {{-- Panneau filtre — zone & statut (maquette 3, §4.8). Même mécanique
             qu'en Phase 3 : un formulaire GET, aucune sauvegarde du filtre d'une
             visite à l'autre. La carte se recadre sur ce qui reste affiché, au
             chargement des marqueurs. --}}
        <x-panneau titre="Afficher" x-show="panneau" x-transition.opacity
                   x-on:click.self="panneau = false" style="display:none">
                <form method="GET" action="{{ route('carte') }}">
                    <div class="mb-5">
                        <p class="mb-2.5 text-[13px] font-semibold uppercase tracking-wide text-taupe">Zone</p>
                        <div class="flex flex-wrap gap-2">
                            <label class="inline-flex min-h-tactile cursor-pointer items-center rounded-full border border-bord bg-white px-4 text-[15px] has-[:checked]:border-navy has-[:checked]:bg-navy has-[:checked]:font-semibold has-[:checked]:text-white">
                                <input type="radio" name="zone" value="" class="sr-only" @checked($zone === null)>
                                Toutes
                            </label>
                            @foreach ($zones as $valeur)
                                <label class="inline-flex min-h-tactile cursor-pointer items-center rounded-full border border-bord bg-white px-4 text-[15px] has-[:checked]:border-navy has-[:checked]:bg-navy has-[:checked]:font-semibold has-[:checked]:text-white">
                                    <input type="radio" name="zone" value="{{ $valeur }}" class="sr-only" @checked($zone === $valeur)>
                                    {{ $valeur }}
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="mb-6">
                        <p class="mb-2.5 text-[13px] font-semibold uppercase tracking-wide text-taupe">Statut</p>
                        <div class="flex flex-wrap gap-2">
                            <label class="inline-flex min-h-tactile cursor-pointer items-center rounded-full border border-bord bg-white px-4 text-[15px] has-[:checked]:border-navy has-[:checked]:bg-navy has-[:checked]:font-semibold has-[:checked]:text-white">
                                <input type="radio" name="statut" value="" class="sr-only" @checked($statut === null)>
                                Tous
                            </label>
                            @foreach (\App\Enums\StatutContact::cases() as $cas)
                                <label class="inline-flex min-h-tactile cursor-pointer items-center rounded-full border border-bord bg-white px-4 text-[15px] has-[:checked]:border-navy has-[:checked]:bg-navy has-[:checked]:font-semibold has-[:checked]:text-white">
                                    <input type="radio" name="statut" value="{{ $cas->value }}" class="sr-only"
                                           @checked($statut === $cas)>
                                    {{ $cas->libelle() }}
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <x-bouton type="submit">Appliquer</x-bouton>
                </form>
        </x-panneau>
    @endif

    <x-bottom-nav active="carte" />
</div>
@endsection
