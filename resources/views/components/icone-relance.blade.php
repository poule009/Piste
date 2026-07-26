@props(['name'])

{{--
    Icônes des gestes de relance (SVG inline, style « line », 24x24), dans la
    même veine que celles de la bottom nav. Les émojis de la maquette (✓, ✎, ↻,
    ☀️) ne marquaient que leur emplacement : ce sont ces tracés-là qui sont
    rendus.
--}}
@php
    $classes = $attributes->get('class', 'h-[18px] w-[18px]');
@endphp

@switch($name)
    @case('fait')
        {{-- Coche : la relance est traitée --}}
        <svg xmlns="http://www.w3.org/2000/svg" class="{{ $classes }}" fill="none"
             viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="m5 12.5 4.5 4.5L19 7" />
        </svg>
        @break

    @case('reporter')
        {{-- Flèche circulaire : la relance repart plus loin --}}
        <svg xmlns="http://www.w3.org/2000/svg" class="{{ $classes }}" fill="none"
             viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round"
                  d="M20 11.5a8 8 0 1 1-2.6-5.9M20 4v4.5h-4.5" />
        </svg>
        @break

    @case('mot')
        {{-- Crayon : noter ce qui s'est dit --}}
        <svg xmlns="http://www.w3.org/2000/svg" class="{{ $classes }}" fill="none"
             viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round"
                  d="M4 20h4l10-10a2.4 2.4 0 0 0-3.4-3.4L4.6 16.6 4 20Z" />
        </svg>
        @break

    @case('journee')
        {{-- Soleil : la journée, rien à rattraper --}}
        <svg xmlns="http://www.w3.org/2000/svg" class="{{ $classes }}" fill="none"
             viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
            <circle cx="12" cy="12" r="4" />
            <path stroke-linecap="round"
                  d="M12 2v2m0 16v2M4.9 4.9l1.4 1.4m11.4 11.4 1.4 1.4M2 12h2m16 0h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4" />
        </svg>
        @break
@endswitch
