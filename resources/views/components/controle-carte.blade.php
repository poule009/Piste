@props([
    'zone',        // libellé de la zone active (ex. « Toutes les zones », « Mermoz »)
    'statut',      // libellé du statut actif (ex. « Tous les statuts », « Signé »)
    'proximite',   // URL de la vue liste (« Autour de moi »)
])

{{--
    Ligne de contrôle de la CARTE (maquettes 1 à 3, 5).

    Reprend le modèle de la Phase 3 — un seul endroit qui dit l'état courant des
    filtres et qui ouvre le panneau au tap, aucun bouton dispersé ailleurs — mais
    c'est un composant à part et non [[ligne-controle]] : sur la carte, la ligne
    FLOTTE au-dessus des tuiles (carte blanche, ombre portée) là où celle de la
    liste est posée à plat dans le flux. Même modèle, deux habillages.

    L'ouverture du panneau est passée par l'appelant via les attributs (ex.
    x-on:click="panneau = true"), comme en Phase 3 : le composant ignore l'état
    Alpine qui le pilote.

    ⚠ ÉCART ASSUMÉ AVEC LA MAQUETTE : le bouton « Liste » à droite n'y figure
    pas. Il est pourtant nécessaire — la maquette montre l'écran « Autour de moi »
    (maquette 4) sans jamais montrer par où l'atteindre, et un écran qu'on ne
    peut pas ouvrir est un écran mort. Plutôt que d'inventer un élément flottant
    de plus, on étend celui qui est déjà là. Le lien porte la position courante
    quand elle est connue (voir le JS de la carte) : c'est elle qui permet le tri
    par éloignement de l'autre côté.
--}}
<div class="absolute inset-x-3 top-3 z-10 flex items-stretch overflow-hidden rounded-md border border-bord bg-white shadow-[0_4px_14px_rgba(28,43,58,.14)]">
    <button type="button"
            {{ $attributes->merge(['class' => 'flex min-h-[52px] flex-1 items-center justify-between gap-2 px-4 text-left text-[15px] text-navy']) }}>
        <span class="min-w-0 truncate">
            <b class="font-semibold">{{ $zone }}</b>
            <span class="text-taupe-clair">·</span>
            {{ $statut }}
        </span>
        <span class="text-[13px] text-taupe-clair" aria-hidden="true">&#9662;</span>
    </button>

    <a href="{{ $proximite }}" data-carte-proximite="{{ $proximite }}"
       class="flex min-h-tactile shrink-0 items-center border-l border-sep px-4 text-[15px] font-semibold text-navy">
        Liste
    </a>
</div>
