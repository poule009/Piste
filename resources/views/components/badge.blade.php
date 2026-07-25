@props([
    'ton' => 'neutre',    // rouge | amber | vert | neutre | mort
    'style' => 'contour', // plein | contour
])

{{--
    Le badge d'un contact (§9). Deux familles :
      - plein : fond coloré, texte blanc — réservé aux relances (retard / du jour) ;
      - contour : fond blanc, bord et texte colorés — le statut.
    Un seul amber PLEIN existe dans toute la phase (le FAB « + ») : ici l'amber
    plein sert la relance du jour, cohérent avec la maquette.
--}}
@php
    $classes = $style === 'plein'
        ? match ($ton) {
            'rouge' => 'bg-rouge text-white',
            'amber' => 'bg-amber text-white',
            default => 'bg-navy text-white',
        }
        : 'bg-white border '.match ($ton) {
            'vert' => 'border-vert text-vert',
            'amber' => 'border-amber text-amber',
            'mort' => 'border-sep text-taupe-clair',
            default => 'border-bord text-taupe',
        };
@endphp

<span {{ $attributes->merge(['class' => "inline-block shrink-0 whitespace-nowrap rounded-full px-3 py-1.5 text-[13px] font-semibold $classes"]) }}>
    {{ $slot }}
</span>
