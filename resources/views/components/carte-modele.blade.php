@props([
    'modele',
    'href' => null,     // si présent, toute la carte est cliquable
])

{{--
    Un modèle d'email, tel qu'il apparaît dans « Mes modèles » (maquette 6).

    Le nom, puis les premières lignes du corps sur deux lignes au plus : c'est
    l'aperçu qui permet de reconnaître un modèle, le nom seul ne suffit pas quand
    on en a cinq. Les variables sont montrées TELLES QU'ÉCRITES ({interlocuteur},
    {etablissement}) — c'est ici le texte source, pas un envoi ; elles ne seront
    résolues qu'à la préparation d'un mail.

    Le slot `action` (facultatif) est rendu à droite : menu « ⋯ » de la liste.
--}}
<div {{ $attributes->merge(['class' => 'rounded-lg border border-bord bg-white p-4']) }}>
    <div class="flex items-start justify-between gap-3">
        @if ($href)
            <a href="{{ $href }}" class="min-w-0 flex-1">
                <p class="truncate font-title text-[18px] font-bold">{{ $modele->nom }}</p>
                <p class="mt-1 line-clamp-2 text-sm leading-relaxed text-taupe">{{ $modele->corps }}</p>
            </a>
        @else
            <div class="min-w-0 flex-1">
                <p class="truncate font-title text-[18px] font-bold">{{ $modele->nom }}</p>
                <p class="mt-1 line-clamp-2 text-sm leading-relaxed text-taupe">{{ $modele->corps }}</p>
            </div>
        @endif

        @isset($action)
            <div class="shrink-0">{{ $action }}</div>
        @endisset
    </div>
</div>
