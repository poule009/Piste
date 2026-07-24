@props([
    'variante' => 'neutre',  // erreur | succes | neutre
    'titre' => null,
])

@php
    // Trois variantes seulement (v3). Le neutre est un fond crème foncé.
    $styles = match ($variante) {
        'erreur' => ['boite' => 'bg-rouge-doux border border-rouge/35', 'texte' => 'text-rouge'],
        'succes' => ['boite' => 'bg-vert-doux border border-vert/35', 'texte' => 'text-vert'],
        default => ['boite' => 'bg-creme-fonce', 'texte' => 'text-taupe'],
    };
@endphp

<div {{ $attributes->merge(['class' => "rounded-md px-4 py-3.5 {$styles['boite']}"]) }} role="alert">
    @if ($titre)
        <b class="block text-[15px] font-semibold {{ $styles['texte'] }}">{{ $titre }}</b>
    @endif
    @if (trim($slot) !== '')
        <p class="text-sm {{ $styles['texte'] }} {{ $titre ? 'mt-0.5' : '' }}">{{ $slot }}</p>
    @endif
</div>
