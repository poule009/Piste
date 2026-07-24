@props([
    'type' => 'submit',
    'variante' => 'principal',   // principal (navy plein) | secondaire (contour)
    'href' => null,              // si présent, rendu comme lien
])

@php
    // Le bouton d'action principale est NAVY sur tous les écrans de formulaire.
    // L'amber ne sert qu'au bouton flottant « + » (composant fab).
    $base = 'h-14 w-full rounded-md flex items-center justify-center px-4 font-semibold '
        .'transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-navy/40';

    $styles = match ($variante) {
        'secondaire' => 'bg-white text-navy border border-bord text-base active:bg-creme-fonce',
        default => 'bg-navy text-white text-[17px] active:opacity-90',
    };
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => "$base $styles"]) }}>
        {{ $slot }}
    </a>
@else
    {{-- Garde anti-double-soumission : le 2ᵉ tap est ignoré. --}}
    <button type="{{ $type }}"
        @if ($type === 'submit')
            x-data="{ envoye: false }"
            x-on:click="envoye ? $event.preventDefault() : (envoye = true, setTimeout(() => { $el.disabled = true; $el.classList.add('opacity-70') }))"
        @endif
        {{ $attributes->merge(['class' => "$base $styles disabled:cursor-not-allowed"]) }}>
        {{ $slot }}
    </button>
@endif
