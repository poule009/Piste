@extends('layouts.invite')

@section('title', 'Sans position')

@section('content')
{{--
    LES CONTACTS QUE LA CARTE NE PEUT PAS PORTER (§4.7).

    Sans coordonnées, pas de marqueur : c'est une limite de la carte, pas une
    faute de l'utilisateur, et sûrement pas une raison de les faire disparaître.
    Elles sont donc comptées sur la carte et listées ici, avec la même carte de
    contact que la Phase 3 — c'est la même fiche, elle se lit pareil.

    Le rattrapage se fait fiche par fiche, quand le commercial y sera : la reprise
    de position de la Phase 3 capte le GPS sur place. Aucun bouton « corriger
    toutes les positions » — on ne peut pas enregistrer une position depuis son
    bureau, et prétendre le contraire remplirait la base de points faux.

    On arrive ici depuis la carte : d'où la flèche de retour, et l'onglet Carte
    qui reste actif en bas.
--}}
<div class="flex min-h-screen flex-col">
    <x-entete titre="Sans position" :retour="route('carte')" />

    <div class="flex-1 p-4">
        @if ($contacts->isEmpty())
            {{-- « Toutes » s'accorderait au mot configurable : le titre porte
                 donc sur la FICHE, mot fixe (Phase 11 §2.4). --}}
            <x-etat-vide titre="Aucune fiche sans position">
                Chacune porte des coordonnées : elles apparaissent toutes sur la carte.
                <x-slot:action>
                    <x-bouton variante="secondaire" :href="route('carte')">Revenir à la carte</x-bouton>
                </x-slot:action>
            </x-etat-vide>
        @else
            {{-- Le nombre en tête, puis le mot : rien ne s'accorde dessus. La
                 suite de la phrase repart sur « ces fiches », dont le genre est
                 connu — sans quoi « elles » et « situées » seraient des paris
                 (Phase 11 §2.4). --}}
            <p class="mb-3.5 text-[15px] leading-relaxed text-taupe">
                {{ $contacts->count() }} {{ $contacts->count() > 1 ? $motCibles : $motCible }} sans coordonnées :
                ces fiches n'apparaissent pas sur la carte.
                Ouvrez-en une quand vous y serez, la position s'enregistrera sur place.
            </p>

            @foreach ($contacts as $contact)
                <x-carte-contact :contact="$contact" />
            @endforeach
        @endif
    </div>

    <x-bottom-nav active="carte" />
</div>
@endsection
