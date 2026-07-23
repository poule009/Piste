@props(['name'])

{{-- Jeu d'icônes de la bottom nav (SVG inline, style « line », 24x24). --}}
@php
    $class = 'h-6 w-6';
@endphp

@switch($name)
    @case('journee')
        {{-- Soleil / journée --}}
        <svg xmlns="http://www.w3.org/2000/svg" class="{{ $class }}" fill="none"
             viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <circle cx="12" cy="12" r="4" />
            <path stroke-linecap="round"
                  d="M12 2v2m0 16v2M4.9 4.9l1.4 1.4m11.4 11.4 1.4 1.4M2 12h2m16 0h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4" />
        </svg>
        @break

    @case('contacts')
        {{-- Personnes --}}
        <svg xmlns="http://www.w3.org/2000/svg" class="{{ $class }}" fill="none"
             viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round"
                  d="M16 19v-1a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v1M9.5 10a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM21 19v-1a4 4 0 0 0-3-3.87M16 4.13A4 4 0 0 1 16 11.5" />
        </svg>
        @break

    @case('carte')
        {{-- Épingle carte --}}
        <svg xmlns="http://www.w3.org/2000/svg" class="{{ $class }}" fill="none"
             viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round"
                  d="M12 21s7-6.2 7-11a7 7 0 1 0-14 0c0 4.8 7 11 7 11Z" />
            <circle cx="12" cy="10" r="2.5" />
        </svg>
        @break

    @case('profil')
        {{-- Profil --}}
        <svg xmlns="http://www.w3.org/2000/svg" class="{{ $class }}" fill="none"
             viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <circle cx="12" cy="8" r="4" />
            <path stroke-linecap="round" stroke-linejoin="round"
                  d="M4 20a8 8 0 0 1 16 0" />
        </svg>
        @break
@endswitch
