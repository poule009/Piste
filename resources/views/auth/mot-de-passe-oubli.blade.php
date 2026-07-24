@extends('layouts.invite')

@section('title', 'Accès perdu')

@section('content')
    <div class="px-3 pt-4">
        <a href="{{ route('connexion') }}"
           class="flex min-h-tactile w-12 items-center justify-center text-[26px] leading-none text-navy"
           aria-label="Retour">&#8249;</a>
    </div>

    <div class="flex-1 px-6 pt-2">
        <h1 class="mb-2.5 font-title text-[34px] font-bold leading-[1.1] tracking-[-.01em]">Retrouvez votre accès</h1>
        <p class="mb-8 text-base text-taupe">Saisissez votre email. Vous recevrez un lien pour choisir un nouveau mot de passe.</p>

        @if (session('status'))
            {{-- Confirmation identique que le compte existe ou non (anti-énumération). --}}
            <x-alerte variante="succes" titre="Lien envoyé" class="mb-6">
                {{ session('status') }} Le lien expire dans 60 minutes.
            </x-alerte>
        @else
            <form method="POST" action="{{ route('mot-de-passe.lien') }}">
                @csrf

                <x-champ name="email" label="Adresse email" type="email" mono autofocus
                         inputmode="email" autocomplete="email" placeholder="vous@entreprise.sn"
                         class="mb-8" />

                <x-bouton type="submit">Envoyer le lien</x-bouton>
            </form>
        @endif

        <x-alerte variante="neutre" class="mt-6">
            Vous n'avez pas accès à cette boîte mail ? Demandez à votre responsable de réinitialiser votre mot de passe.
        </x-alerte>
    </div>
@endsection
