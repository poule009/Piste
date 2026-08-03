@props([
    'title' => null,
    'sous' => null,     // seconde ligne, en mono (la date du jour sur Ma journée)
    'action' => null,
])

{{-- En-tête navy des écrans principaux (Profil, Ma journée).

     Le layout le masque au-dessus du seuil desktop (Phase 12) : le titre y est
     repris par la tête d'écran du contenu, en Fraunces sur fond crème, et une
     barre navy pleine largeur au-dessus d'une nav navy ferait doublon. --}}
<header {{ $attributes->merge(['class' => 'shrink-0 bg-navy px-5 py-4 text-white']) }}
        style="padding-top: calc(1rem + env(safe-area-inset-top));">
    <div class="flex items-center justify-between gap-3">
        <div class="min-w-0">
            <h2 class="truncate font-title text-[26px] font-bold leading-none">{{ $title }}</h2>

            @if ($sous)
                <p class="mt-[3px] truncate font-mono text-[13px] text-white/60">{{ $sous }}</p>
            @endif
        </div>

        @if ($action)
            <div class="flex shrink-0 items-center">{{ $action }}</div>
        @endif
    </div>
</header>
