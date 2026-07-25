@props([
    'filtre',  // libellé du filtre actif (ex. « Tous les contacts », « Signé »)
    'tri',     // libellé du tri actif (ex. « Récents d'abord »)
])

{{--
    Ligne de contrôle unique de la liste (§9) : affiche l'état courant du filtre
    et du tri, et ouvre le panneau au tap. Aucun bouton dispersé ailleurs.

    Le comportement d'ouverture est passé par l'appelant via les attributs (ex.
    x-on:click="panneau = true"), pour rester agnostique de l'état Alpine.
--}}
<div class="border-b border-bord bg-creme px-4">
    <button type="button"
            {{ $attributes->merge(['class' => 'flex min-h-tactile w-full items-center justify-between gap-2 text-left text-[15px] text-navy']) }}>
        <span>
            <b class="font-semibold">{{ $filtre }}</b>
            <span class="text-taupe-clair">·</span>
            {{ $tri }}
        </span>
        <span class="text-[13px] text-taupe-clair" aria-hidden="true">&#9662;</span>
    </button>
</div>
