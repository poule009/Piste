@extends('layouts.invite')

@section('title', 'Réglages')

@section('content')
{{--
    LE VOCABULAIRE DE L'ENTREPRISE (Phase 11 §2.3).

    Un seul réglage, et il est structurant : ce mot s'affiche sur les écrans de
    tous les commerciaux de l'entreprise. D'où l'accès réservé au responsable, et
    l'aperçu ci-dessous — voir le mot en situation avant d'enregistrer évite la
    faute de frappe qu'on ne remarquerait qu'une semaine plus tard, en carte.

    Rien d'autre ici : ni logo, ni couleur, ni statut de vente. Le pipeline et
    l'identité visuelle sont les mêmes pour tout le monde (§2.6).
--}}
<x-entete titre="Réglages" :retour="route('profil')" petit />

<div class="flex-1 px-6 py-6">

    @if (session('status') === 'vocabulaire-mis-a-jour')
        <div class="mb-5">
            <x-alerte variante="succes">Vocabulaire enregistré. Il s'applique dès maintenant, pour toute l'équipe.</x-alerte>
        </div>
    @endif

    <div class="mb-6 rounded-lg border border-bord bg-white p-5">
        <p class="font-title text-xl font-bold leading-tight">{{ $entreprise->nom }}</p>
        <p class="mt-1.5 text-sm leading-relaxed text-taupe">
            Le mot qui désigne vos clients. Piste l'emploie dans les listes, la carte
            et les écrans vides, à la place d'un terme figé.
        </p>
    </div>

    <form method="POST" action="{{ route('entreprise.reglages.update') }}">
        @csrf
        @method('PATCH')

        {{-- Les deux formes sont saisies séparément (§2.1) : Piste ne décline ni
             le pluriel ni le genre. « Journal » → « journaux », « bijou » →
             « bijoux » : deviner produirait des textes faux un jour sur trois. --}}
        <x-champ name="nom_cible_singulier" label="Au singulier"
                 :value="$entreprise->nom_cible_singulier"
                 placeholder="Ex. pharmacie, agence, cabinet…" />

        <x-champ name="nom_cible_pluriel" label="Au pluriel"
                 :value="$entreprise->nom_cible_pluriel"
                 placeholder="Ex. pharmacies, agences, cabinets…"
                 hint="Écrivez-le en entier : Piste ne le devine pas." />

        <x-bouton type="submit">Enregistrer</x-bouton>
    </form>

    {{-- Aperçu : le mot ACTUELLEMENT enregistré, tel qu'il apparaît. Il ne bouge
         qu'après enregistrement — un aperçu qui suivrait la frappe laisserait
         croire que le changement est déjà pris. --}}
    <div class="mt-8">
        <p class="mb-2.5 text-[13px] font-semibold uppercase tracking-wide text-taupe">Aperçu</p>
        <div class="overflow-hidden rounded-lg border border-bord bg-white">
            <p class="border-b border-sep px-4 py-3 text-[15px]">Ajouter : {{ $entreprise->cible() }}</p>
            <p class="border-b border-sep px-4 py-3 text-[15px]">Carte de vos {{ $entreprise->cible(pluriel: true) }}</p>
            <p class="px-4 py-3 text-[15px]">3 {{ $entreprise->cible(pluriel: true) }} sans position</p>
        </div>
    </div>
</div>
@endsection
