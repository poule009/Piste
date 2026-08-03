@props([
    // Entrée active : 'journee' | 'contacts' | 'carte' | 'profil'
    'active' => 'journee',
])

@php
    // L'onglet Carte est masqué pour les commerciaux exclusivement téléphone.
    $carteVisible = auth()->user()?->mode_travail?->carteVisible() ?? true;

    // 4 entrées maximum, jamais 5. `route` reste null pour les écrans métier
    // pas encore livrés (Phase 1+) : on rend alors un simple <button>.
    $items = array_values(array_filter([
        ['key' => 'journee',  'label' => 'Ma journée', 'route' => 'ma-journee',    'icone' => 'journee'],
        ['key' => 'contacts', 'label' => 'Contacts',   'route' => 'contacts.index', 'icone' => 'contacts'],
        ['key' => 'carte',    'label' => 'Carte',       'route' => 'carte',      'icone' => 'carte', 'visible' => $carteVisible],
        ['key' => 'profil',   'label' => 'Profil',      'route' => 'profil',     'icone' => 'profil'],
    ], fn ($item) => $item['visible'] ?? true));
@endphp

{{-- Barre de navigation basse, collée en bas de l'écran. Fond blanc, bord crème.

     Masquée par l'appelant au-dessus du seuil desktop (Phase 12 §2.2), où les
     mêmes entrées passent dans la colonne verticale de [[nav-agent]]. Jamais
     les deux à la fois. --}}
<nav {{ $attributes->merge(['class' => 'sticky bottom-0 z-20 shrink-0 border-t border-bord bg-white']) }}
     style="padding-bottom: env(safe-area-inset-bottom);"
     aria-label="Navigation principale">
    <ul class="grid" style="grid-template-columns: repeat({{ count($items) }}, minmax(0, 1fr));">
        @foreach ($items as $item)
            @php
                $isActive = $active === $item['key'];
                $classes = 'flex min-h-tactile w-full flex-col items-center justify-center gap-[3px] px-1 pt-1.5 pb-1 '
                    .($isActive ? 'text-navy font-semibold' : 'text-taupe-clair');
            @endphp
            <li>
                @if ($item['route'])
                    <a href="{{ route($item['route']) }}" @if ($isActive) aria-current="page" @endif class="{{ $classes }}">
                        <x-nav-icon :name="$item['icone']" />
                        <span class="text-xs leading-none">{{ $item['label'] }}</span>
                    </a>
                @else
                    <button type="button" @if ($isActive) aria-current="page" @endif class="{{ $classes }}">
                        <x-nav-icon :name="$item['icone']" />
                        <span class="text-xs leading-none">{{ $item['label'] }}</span>
                    </button>
                @endif
            </li>
        @endforeach
    </ul>
</nav>
