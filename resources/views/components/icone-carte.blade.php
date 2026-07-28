@props(['name'])

{{--
    Icônes de la carte (SVG inline, style « line », 24x24), dans la même veine que
    celles de la bottom nav, des relances et du flux email. Les symboles de la
    maquette (➤, ⌖, 🗺️) ne marquaient que leur emplacement : ce sont ces tracés-là
    qui sont rendus.
--}}
@php
    $classes = $attributes->get('class', 'h-[18px] w-[18px]');
@endphp

@switch($name)
    @case('itineraire')
        {{-- Flèche de navigation : « Y aller » --}}
        <svg xmlns="http://www.w3.org/2000/svg" class="{{ $classes }}" fill="none"
             viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M20.5 3.5 3.8 10.2a.6.6 0 0 0 .05 1.13l7.05 2.27 2.27 7.05a.6.6 0 0 0 1.13.05L20.5 3.5Z" />
        </svg>
        @break

    @case('recentrer')
        {{-- Viseur : ramener la carte sur ma position --}}
        <svg xmlns="http://www.w3.org/2000/svg" class="{{ $classes }}" fill="none"
             viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <circle cx="12" cy="12" r="4" />
            <path stroke-linecap="round" d="M12 2.5v3.2m0 12.6v3.2M2.5 12h3.2m12.6 0h3.2" />
        </svg>
        @break

    @case('carte-pliee')
        {{-- Carte pliée : le fond de carte, quand il manque --}}
        <svg xmlns="http://www.w3.org/2000/svg" class="{{ $classes }}" fill="none"
             viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round"
                  d="m9 4-6 2.5v13.5L9 17.5m0-13.5 6 2.5m-6-2.5v13.5m6-11 6-2.5V16l-6 2.5m0-13.5v13.5m0 0-6-1" />
        </svg>
        @break
@endswitch
