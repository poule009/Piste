@props(['titre'])

{{--
    Un écran de la présentation (Phase 10 §2.1) : un visuel, un titre, une
    phrase. Rien d'autre — pas d'animation, pas de paragraphe.

    Le gabarit est ici plutôt que recopié cinq fois : c'est la seule façon de
    garantir que les cinq écrans se ressemblent, et que celui qu'on ajoutera un
    jour leur ressemblera aussi.

    Slot `visuel` facultatif, slot par défaut pour la phrase, slot `detail` pour
    ce qui demande plus qu'une phrase — le seul cas est la marche à suivre pour
    installer l'application, qui compte des étapes numérotées.
--}}
<div class="text-center">
    @isset($visuel)
        <div class="mb-8 flex justify-center">{{ $visuel }}</div>
    @endisset

    <h1 class="font-title text-[30px] font-bold leading-tight text-navy">{{ $titre }}</h1>

    <p class="mx-auto mt-3 max-w-[20rem] text-[17px] leading-relaxed text-taupe">{{ $slot }}</p>

    @isset($detail)
        <div class="mt-7 text-left">{{ $detail }}</div>
    @endisset
</div>
