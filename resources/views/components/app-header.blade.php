@props([
    'title' => null,
    'action' => null,
])

{{-- En-tête navy des écrans principaux (Profil, Ma journée). --}}
<header class="shrink-0 bg-navy px-5 py-4 text-white" style="padding-top: calc(1rem + env(safe-area-inset-top));">
    <div class="flex items-center justify-between gap-3">
        <h2 class="truncate font-title text-[26px] font-bold leading-none">{{ $title }}</h2>

        @if ($action)
            <div class="flex shrink-0 items-center">{{ $action }}</div>
        @endif
    </div>
</header>
