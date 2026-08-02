@props([
    'valeur',
    'libelle',
    'ton' => 'neutre',   // neutre | vert | amber | rouge
])

{{--
    Un chiffre et ce qu'il compte (Phase 8 §2.1). Le chiffre en mono, comme
    partout dans Piste — dates, téléphones, coordonnées : ce qui se lit se lit
    dans la même police.

    Le TON est une lecture, pas une décoration : rouge = quelque chose est en
    retard, vert = quelque chose est acquis. Un chiffre neutre reste navy. Ne pas
    colorer par variété.
--}}
@php
    $couleur = match ($ton) {
        'vert' => 'text-vert',
        'amber' => 'text-amber',
        'rouge' => 'text-rouge',
        default => 'text-navy',
    };
@endphp

<div {{ $attributes->merge(['class' => 'rounded-md border border-bord bg-white p-4 lg:p-[18px]']) }}>
    <p class="font-mono text-[26px] font-medium leading-none lg:text-[30px] {{ $couleur }}">{{ $valeur }}</p>
    <p class="mt-2 text-[12.5px] text-taupe">{{ $libelle }}</p>
</div>
