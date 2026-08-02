@props([
    'titre' => null,
    'note' => null,     // précision discrète à droite du titre
    'corps' => true,    // false pour un tableau qui doit toucher les bords
])

{{--
    Le bloc blanc encadré du mode pilotage : une tête, un corps.

    À ne pas confondre avec [[panneau]], qui est le panneau BAS du mode terrain
    (bottom sheet, monte du bas au tap). Deux objets différents pour deux modes
    différents — d'où deux noms.
--}}
<section {{ $attributes->merge(['class' => 'overflow-hidden rounded-lg border border-bord bg-white']) }}>
    @if ($titre)
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-sep px-5 py-4">
            <h2 class="font-title text-[17px] font-bold">{{ $titre }}</h2>
            @if ($note)
                <p class="text-xs text-taupe-clair">{{ $note }}</p>
            @endif
        </div>
    @endif

    @if ($corps)
        <div class="px-5 py-4">{{ $slot }}</div>
    @else
        {{ $slot }}
    @endif
</section>
