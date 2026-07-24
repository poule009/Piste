@extends('layouts.app')

@section('title', 'Mot de passe')
@section('nav-active', 'profil')
@section('corps-pad', 'px-6 py-8')

@section('content')
    <a href="{{ route('profil') }}"
       class="mb-2 inline-flex min-h-tactile items-center gap-1 text-[15px] font-semibold text-navy">
        <span class="text-xl leading-none">&lsaquo;</span> Retour au profil
    </a>

    <h1 class="mb-8 font-title text-[28px] font-bold leading-tight">Changer mon mot de passe</h1>

    <form method="POST" action="{{ route('profil.mot-de-passe.update') }}">
        @csrf
        @method('PUT')

        <x-champ name="current_password" label="Mot de passe actuel" type="password" autofocus
                 autocomplete="current-password" />

        <x-champ name="password" label="Nouveau mot de passe" type="password"
                 autocomplete="new-password" placeholder="8 caractères minimum" />

        <x-champ name="password_confirmation" label="Confirmer le nouveau mot de passe" type="password"
                 autocomplete="new-password" class="mb-8" />

        <x-bouton type="submit">Enregistrer</x-bouton>
    </form>
@endsection
