@props([
    // Entrée active : 'journee' | 'contacts' | 'carte' | 'profil'
    'active' => 'journee',
])

@php
    // 4 entrées maximum. `route` reste null tant que les écrans métier
    // n'existent pas (Phase 1+) : on rend alors un simple <button>.
    $items = [
        ['key' => 'journee',  'label' => 'Ma journée', 'route' => null],
        ['key' => 'contacts', 'label' => 'Contacts',   'route' => null],
        ['key' => 'carte',    'label' => 'Carte',       'route' => null],
        ['key' => 'profil',   'label' => 'Profil',      'route' => null],
    ];
@endphp

{{--
    Barre de navigation basse, fixe.
    - Fond blanc, bordure supérieure grise.
    - Chaque entrée fait au moins 60px de haut (cible tactile confortable).
    - Entrée active : texte navy + icône amber. Autres : gris 400.
    - Respecte la zone sûre iOS (barre d'accueil) via env(safe-area-inset-bottom).
--}}
<nav
    class="fixed inset-x-0 bottom-0 z-20 mx-auto w-full max-w-md border-t border-gray-200 bg-white"
    style="padding-bottom: env(safe-area-inset-bottom);"
    aria-label="Navigation principale"
>
    <ul class="grid grid-cols-4">
        @foreach ($items as $item)
            @php $isActive = $active === $item['key']; @endphp
            <li>
                <button
                    type="button"
                    @if ($isActive) aria-current="page" @endif
                    class="flex min-h-[60px] w-full flex-col items-center justify-center gap-1 px-1 py-2
                        {{ $isActive ? 'text-navy' : 'text-gray-400' }}"
                >
                    <span class="{{ $isActive ? 'text-amber' : 'text-gray-400' }}">
                        <x-nav-icon :name="$item['key']" />
                    </span>
                    <span class="text-[11px] font-medium leading-none">{{ $item['label'] }}</span>
                </button>
            </li>
        @endforeach
    </ul>
</nav>
