@props(['name'])

{{--
    Icônes du flux email (SVG inline, style « line », 24x24), dans la même veine
    que celles de la bottom nav et des gestes de relance. Les symboles de la
    maquette (✉, ✎, ✓) ne marquaient que leur emplacement : ce sont ces tracés-là
    qui sont rendus.
--}}
@php
    $classes = $attributes->get('class', 'h-[18px] w-[18px]');
@endphp

@switch($name)
    @case('enveloppe')
        {{-- Enveloppe : écrire un email --}}
        <svg xmlns="http://www.w3.org/2000/svg" class="{{ $classes }}" fill="none"
             viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <rect x="3" y="5" width="18" height="14" rx="2.5" />
            <path stroke-linecap="round" stroke-linejoin="round" d="m3.8 7 7.1 5.3a2 2 0 0 0 2.2 0L20.2 7" />
        </svg>
        @break

    @case('feuille')
        {{-- Feuille écrite : partir d'un modèle --}}
        <svg xmlns="http://www.w3.org/2000/svg" class="{{ $classes }}" fill="none"
             viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round"
                  d="M6 3h8l4 4v14a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1Z" />
            <path stroke-linecap="round" d="M13.5 3v4.5H18M8.5 12.5h7M8.5 16h4.5" />
        </svg>
        @break

    @case('coche')
        {{-- Coche : l'envoi est consigné --}}
        <svg xmlns="http://www.w3.org/2000/svg" class="{{ $classes }}" fill="none"
             viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="m5 12.5 4.5 4.5L19 7" />
        </svg>
        @break
@endswitch
