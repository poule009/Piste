@props([
    'actif' => 'connexion',   // 'connexion' | 'inscription'
])

{{-- Bascule Connexion / Créer un compte, en tête des écrans publics. C'est le
     SEUL chemin entre les deux écrans : ne jamais la retirer. --}}
@php
    $entrees = [
        'connexion' => ['libelle' => 'Connexion', 'route' => 'connexion'],
        'inscription' => ['libelle' => 'Créer un compte', 'route' => 'inscription'],
    ];
@endphp

<div {{ $attributes->merge(['class' => 'mb-9 flex rounded-full bg-creme-fonce p-1']) }}>
    @foreach ($entrees as $cle => $entree)
        @php $estActif = $actif === $cle; @endphp
        <a href="{{ route($entree['route']) }}"
           @if ($estActif) aria-current="page" @endif
           @class([
               'flex min-h-tactile flex-1 items-center justify-center rounded-full text-[15px]',
               'bg-navy font-semibold text-white' => $estActif,
               'font-medium text-taupe' => ! $estActif,
           ])>
            {{ $entree['libelle'] }}
        </a>
    @endforeach
</div>
