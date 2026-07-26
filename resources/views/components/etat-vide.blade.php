@props(['titre'])

{{--
    État vide (§8) : titre, texte, action facultative (slot `action`). Trois
    causes distinctes réutilisent ce composant avec trois messages différents —
    les confondre est une erreur d'interface, d'où des textes fournis par
    l'appelant plutôt qu'un message générique ici.
--}}
<div class="my-6 rounded-lg border-2 border-dashed border-bord bg-white px-6 py-9 text-center">
    @isset($icone)
        <div class="mb-2 flex justify-center text-taupe-clair">{{ $icone }}</div>
    @endisset

    <h4 class="mb-2 font-title text-[22px] font-bold">{{ $titre }}</h4>

    @if (trim($slot) !== '')
        <p class="mb-5 text-[15px] leading-relaxed text-taupe">{{ $slot }}</p>
    @endif

    @isset($action)
        <div class="mx-auto max-w-[260px]">{{ $action }}</div>
    @endisset
</div>
