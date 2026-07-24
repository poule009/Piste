@props([
    'nom',
    'email',
    'detail' => null,   // ex. libellé du mode de travail (agents)
])

{{--
    Carte d'une personne dans la liste d'équipe. Le slot `action` (facultatif)
    est rendu à droite : pastille « Vous » pour le responsable lui-même, ou
    menu d'actions « ⋯ » pour les autres.
--}}
<div {{ $attributes->merge(['class' => 'rounded-lg border border-bord bg-white p-5']) }}>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="font-title text-[19px] font-bold leading-tight truncate">{{ $nom }}</p>
            <p class="mt-1.5 truncate font-mono text-sm text-taupe-clair">{{ $email }}</p>
            @if ($detail)
                <p class="mt-2 text-sm text-taupe">{{ $detail }}</p>
            @endif
        </div>

        @isset($action)
            <div class="shrink-0">{{ $action }}</div>
        @endisset
    </div>
</div>
