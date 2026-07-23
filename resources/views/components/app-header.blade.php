@props([
    'title' => null,
    'action' => null,
])

{{--
    Header navy fixe en haut de l'écran.
    - Occupe toute la largeur du conteneur mobile (max-w-md centré).
    - Respecte la zone sûre iOS (encoche) via env(safe-area-inset-top).
    - Titre en Overpass 800 blanc, action optionnelle à droite.
--}}
<header
    class="fixed inset-x-0 top-0 z-20 mx-auto w-full max-w-md bg-navy"
    style="padding-top: env(safe-area-inset-top);"
>
    <div class="flex h-14 items-center justify-between gap-3 px-4">
        <h1 class="truncate font-title text-lg font-extrabold text-white">
            {{ $title }}
        </h1>

        @if ($action)
            <div class="flex shrink-0 items-center">
                {{ $action }}
            </div>
        @endif
    </div>
</header>
