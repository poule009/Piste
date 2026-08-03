@props([
    'sous' => null,           // seconde ligne sous le wordmark (le nom de l'entreprise)
    'sortie' => null,         // URL de la porte de sortie, en bas
    'sortieLibelle' => null,  // son libellé (« Retour à mes pistes », …)
])

{{--
    LA COLONNE DE NAVIGATION VERTICALE — le cadre, pas les entrées.

    Écrite en Phase 8 pour le mode pilotage, EXTRAITE ici (Phase 12 §2.2) pour
    servir aussi les écrans de l'agent sur grand écran. Il n'y a donc qu'une
    seule nav verticale dans tout Piste, dans un seul fichier : les deux
    contextes en changent le contenu, jamais la forme.

    Ce qu'elle porte, de haut en bas : le wordmark, éventuellement une ligne de
    contexte, les entrées (fournies en slot), puis — collée en bas — la porte de
    sortie et l'identité de l'utilisateur connecté.

    ⚠ Elle ne décide PAS de sa propre visibilité : c'est l'appelant qui dit à
    partir de quelle largeur elle s'affiche, par une classe. Le pilotage bascule
    à `lg` (1024px, Phase 8), les écrans de l'agent à `bureau` (900px,
    Phase 12) — deux seuils, une seule colonne.

    Les deux navigations ne se mélangent JAMAIS dans un même écran : soit les
    entrées de l'agent, soit celles du pilotage, jamais les deux (§2.2). Le
    passage de l'une à l'autre se fait par la sortie du bas, dans les deux sens.
--}}
<nav {{ $attributes->merge(['class' => 'w-[230px] shrink-0 flex-col bg-navy py-5 text-white']) }}>
    <div class="flex items-center gap-2.5 px-5 pb-5">
        <span class="relative h-[30px] w-[30px] shrink-0 rounded-[9px] border-[1.5px] border-amber bg-[#2A3D50]">
            <span class="absolute left-1/2 top-1/2 h-[5px] w-[5px] -translate-x-1/2 -translate-y-1/2 rounded-full bg-creme"></span>
        </span>
        <b class="font-title text-lg font-bold">Piste</b>
    </div>

    @if ($sous)
        <p class="mb-3.5 border-b border-white/10 px-5 pb-4 text-xs text-white/50">{{ $sous }}</p>
    @endif

    {{ $slot }}

    <div class="mt-auto border-t border-white/10 px-5 pt-4">
        @if ($sortie)
            <a href="{{ $sortie }}"
               class="mb-3 flex min-h-tactile items-center rounded-md bg-amber/15 px-3 text-[13.5px] text-white">
                &larr;&nbsp; {{ $sortieLibelle }}
            </a>
        @endif

        <p class="flex items-center gap-2.5 text-[13px] text-white/65">
            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-amber font-title text-[13px] text-white">
                {{ mb_substr(auth()->user()->name, 0, 1) }}
            </span>
            <span class="truncate">{{ auth()->user()->name }}</span>
        </p>
    </div>
</nav>
