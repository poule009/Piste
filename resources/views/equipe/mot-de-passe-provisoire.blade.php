@extends('layouts.invite')

@section('title', 'Compte créé')

@php $site = parse_url(config('app.url'), PHP_URL_HOST) ?: request()->getHost(); @endphp

@section('content')
    <x-entete titre="Compte créé" />

    <div class="flex-1 px-6 py-6"
         x-data="{
            copie: false,
            copier() {
                const texte = 'Site : {{ $site }}\nIdentifiant : {{ $email }}\nMot de passe : {{ $motDePasse }}';
                navigator.clipboard?.writeText(texte).then(() => {
                    this.copie = true;
                    setTimeout(() => this.copie = false, 2000);
                });
            }
         }">

        <p class="mb-6 text-base leading-relaxed text-taupe">
            Le compte d'<strong class="text-navy">{{ $nom }}</strong> est actif.
            Transmettez-lui ces trois informations.
        </p>

        {{-- Bloc d'identifiants : site, identifiant, mot de passe (mis en avant). --}}
        <div class="overflow-hidden rounded-lg border border-bord bg-white">
            <div class="border-b border-sep px-5 py-4">
                <p class="mb-1 text-[13px] text-taupe-clair">Adresse du site</p>
                <p class="font-mono text-[15px]">{{ $site }}</p>
            </div>
            <div class="border-b border-sep px-5 py-4">
                <p class="mb-1 text-[13px] text-taupe-clair">Identifiant</p>
                <p class="font-mono text-[15px]">{{ $email }}</p>
            </div>
            <div class="bg-amber-doux px-5 py-5">
                <p class="mb-1 text-[13px] text-taupe-clair">Mot de passe provisoire</p>
                <p class="select-all font-mono text-[28px] font-medium leading-none tracking-[.03em]">{{ $motDePasse }}</p>
            </div>
        </div>

        <div class="h-5"></div>

        <x-bouton type="button" x-on:click="copier()">
            <span x-show="!copie">Copier les informations</span>
            <span x-show="copie" x-cloak>Copié ✓</span>
        </x-bouton>

        <div class="h-5"></div>

        <x-alerte variante="erreur" titre="Ce mot de passe ne sera plus affiché">
            Si vous le perdez, vous devrez le réinitialiser depuis la liste d'équipe.
        </x-alerte>

        <div class="h-8"></div>

        {{-- Retour à l'écran d'où venait la demande : « Mon équipe » côté
             terrain, la liste des agents côté pilotage (Phase 8 §0.1). --}}
        <x-bouton :href="$retour ?? route('equipe.index')" variante="secondaire">Retour</x-bouton>
    </div>
@endsection
