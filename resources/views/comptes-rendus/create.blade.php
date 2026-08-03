@extends('layouts.invite')

@section('title', $correctionDe ? 'Correction' : 'Compte-rendu')

@section('content')
    <x-entete titre="{{ $correctionDe ? 'Correction' : 'Compte-rendu' }}"
              :retour="route('contacts.show', $contact)" petit />

    {{-- Le formulaire lui-même vit dans [[comptes-rendus._formulaire]] depuis la
         Phase 12 (§3) : le même partiel remplit la modale ouverte depuis le
         panneau de détail sur grand écran. Un seul formulaire, deux contenants,
         les mêmes règles de saisie. --}}
    <div class="flex-1 px-6 py-6">
        <p class="mb-4 font-title text-[19px] font-bold">{{ $contact->nom }}</p>

        @include('comptes-rendus._formulaire')
    </div>

    @include('comptes-rendus._script')
@endsection
