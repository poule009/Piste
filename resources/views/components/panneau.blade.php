@props(['titre' => null])

{{--
    Panneau bas générique (bottom sheet), §9. Monte du bas, avec une poignée et un
    voile sombre. Conteneur neutre : l'ouverture/fermeture (état Alpine) et la
    fermeture au tap sur le voile sont fournies par l'appelant via les attributs
    (x-show, x-transition, x-on:click.self="…"), pour qu'il serve aussi bien au
    filtre qu'à d'autres usages.
--}}
<div {{ $attributes->merge(['class' => 'fixed inset-0 z-40 flex items-end bg-navy/45']) }} x-cloak>
    <div class="max-h-[88%] w-full overflow-y-auto rounded-t-[20px] bg-creme px-4 pb-5 pt-2">
        <div class="mx-auto mb-4 mt-1.5 h-[5px] w-11 rounded-full bg-bord" aria-hidden="true"></div>

        @if ($titre)
            <h3 class="mb-3.5 font-title text-[21px] font-bold">{{ $titre }}</h3>
        @endif

        {{ $slot }}
    </div>
</div>
