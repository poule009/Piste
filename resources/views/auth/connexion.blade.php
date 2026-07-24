@extends('layouts.invite')

@section('title', 'Connexion')

@section('content')
    <div class="flex-1 px-6 py-8">
        <x-marque />

        <x-bascule actif="connexion" />

        <h1 class="mb-2.5 font-title text-[34px] font-bold leading-[1.1] tracking-[-.01em]">Reprenez la piste</h1>
        <p class="mb-8 text-base text-taupe">Vos contacts et vos relances vous attendent.</p>

        {{-- Erreur d'authentification : message réel (générique OU délai d'attente). --}}
        @if ($errors->any())
            <x-alerte variante="erreur" :titre="$errors->first()" class="mb-5">
                Vérifiez votre saisie et réessayez.
            </x-alerte>
        @endif

        @if (session('status'))
            <x-alerte variante="succes" class="mb-5">{{ session('status') }}</x-alerte>
        @endif

        <form method="POST" action="{{ route('connexion.store') }}">
            @csrf

            <x-champ name="email" label="Adresse email" type="email" mono autofocus
                     inputmode="email" autocomplete="email" placeholder="vous@entreprise.sn" />

            <x-champ name="password" label="Mot de passe" type="password"
                     autocomplete="current-password" class="mb-5" />

            <div class="mb-8 flex items-center justify-between gap-3">
                <label class="flex min-h-tactile cursor-pointer items-center gap-2.5">
                    <input type="checkbox" name="remember" @checked(old('remember', true))
                           class="h-[22px] w-[22px] accent-navy">
                    <span class="text-[15px] text-taupe">Rester connecté</span>
                </label>
                <a href="{{ route('mot-de-passe.oubli') }}"
                   class="flex min-h-tactile items-center text-[15px] font-semibold text-navy">Mot de passe oublié&nbsp;?</a>
            </div>

            <x-bouton type="submit">Se connecter</x-bouton>
        </form>

        <p class="mt-5 text-center text-sm leading-relaxed text-taupe-clair">
            Rester connecté évite de retaper votre mot de passe chaque matin.
        </p>
    </div>
@endsection
