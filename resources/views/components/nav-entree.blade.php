@props([
    'href',
    'actif' => false,
])

{{--
    UNE entrée de nav verticale — l'habillage seul, aucune connaissance de ce
    qu'elle désigne.

    Extrait de [[nav-pilotage]] en Phase 12 (§3) : la nav verticale sert
    désormais deux contextes — le pilotage (Phase 8) et les écrans de l'agent sur
    grand écran — et le filet amber de l'entrée active ne doit pas exister en
    deux exemplaires qui divergeront. Les classes sont celles de la Phase 8,
    reprises à l'identique.
--}}
<a href="{{ $href }}"
   @if ($actif) aria-current="page" @endif
   {{ $attributes->merge(['class' => 'flex min-h-tactile items-center gap-3 py-2.5 text-[15px] font-medium '
       .($actif
           ? 'border-l-[3px] border-amber bg-white/8 pl-[17px] pr-5 text-white'
           : 'pl-5 pr-5 text-white/70 hover:text-white')]) }}>
    {{ $slot }}
</a>
