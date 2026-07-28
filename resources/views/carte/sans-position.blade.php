@extends('layouts.invite')

@section('title', 'Sans position')

@section('content')
{{--
    LES PHARMACIES QUE LA CARTE NE PEUT PAS PORTER (§4.7).

    Sans coordonnées, pas de marqueur : c'est une limite de la carte, pas une
    faute de l'utilisateur, et sûrement pas une raison de les faire disparaître.
    Elles sont donc comptées sur la carte et listées ici, avec la même carte de
    contact que la Phase 3 — c'est la même pharmacie, elle se lit pareil.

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
            <x-etat-vide titre="Toutes vos pharmacies sont situées">
                Chacune porte des coordonnées : elles apparaissent toutes sur la carte.
                <x-slot:action>
                    <x-bouton variante="secondaire" :href="route('carte')">Revenir à la carte</x-bouton>
                </x-slot:action>
            </x-etat-vide>
        @else
            <p class="mb-3.5 text-[15px] leading-relaxed text-taupe">
                Ces {{ $contacts->count() }} {{ \Illuminate\Support\Str::plural('pharmacie', $contacts->count()) }}
                n'ont pas de coordonnées et n'apparaissent donc pas sur la carte.
                Ouvrez la fiche de l'une d'elles quand vous y serez : sa position s'enregistrera sur place.
            </p>

            @foreach ($contacts as $contact)
                <x-carte-contact :contact="$contact" />
            @endforeach
        @endif
    </div>

    <x-bottom-nav active="carte" />
</div>
@endsection
