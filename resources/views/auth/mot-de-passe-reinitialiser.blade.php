@extends('layouts.invite')

@section('title', 'Nouveau mot de passe')

@section('content')
    <div class="flex-1 px-6 py-8">
        <h1 class="mb-2.5 font-title text-[34px] font-bold leading-[1.1] tracking-[-.01em]">Nouveau mot de passe</h1>
        <p class="mb-8 text-base text-taupe">Choisissez-en un dont vous vous souviendrez.</p>

        @if ($errors->has('email'))
            {{-- Token invalide/expiré : message clair + retour vers une nouvelle demande. --}}
            <x-alerte variante="erreur" titre="Lien invalide ou expiré" class="mb-6">
                {{ $errors->first('email') }}
            </x-alerte>
            <x-bouton :href="route('mot-de-passe.oubli')" variante="secondaire">Demander un nouveau lien</x-bouton>
        @else
            <form method="POST" action="{{ route('mot-de-passe.update') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <input type="hidden" name="email" value="{{ old('email', $email) }}">

                <label class="mb-2 block text-sm font-semibold">Compte concerné</label>
                <div class="mb-5 flex h-14 w-full items-center rounded-md border border-bord bg-creme-fonce px-4 font-mono text-base text-taupe">
                    {{ old('email', $email) }}
                </div>

                <x-champ name="password" label="Nouveau mot de passe" type="password" autofocus
                         autocomplete="new-password" placeholder="8 caractères minimum" />

                <x-champ name="password_confirmation" label="Confirmer" type="password"
                         autocomplete="new-password" class="mb-8" />

                <x-bouton type="submit">Enregistrer et me connecter</x-bouton>
            </form>
        @endif
    </div>
@endsection
