@props([
    'lien' => null,       // URL de l'action à droite
    'libelle' => null,    // libellé de cette action
])

{{--
    Bandeau bas de la carte (maquettes 1 et 5) : une phrase à gauche, une sortie à
    droite. Deux usages, un seul habillage, parce que les deux disent la même
    chose sous des formes différentes — « il manque quelque chose, et voici où
    aller le chercher » :

      - « 3 pharmacies sans position · Voir la liste » (§4.7) ;
      - « Position désactivée — pas de tri par distance · Activer » (§4.6).

    Aucun des deux n'est une erreur, aucun ne bloque quoi que ce soit : la carte
    fonctionne dans les deux cas. C'est pourquoi ce n'est pas une [[alerte]] mais
    un bandeau neutre, posé sur la carte sans la masquer.

    L'action à droite est un LIEN par défaut (« Voir la liste » mène à un écran).
    Quand elle doit faire autre chose que naviguer — « Activer » redemande la
    position au navigateur et reste sur place —, l'appelant fournit le slot
    `action` et rend son propre bouton : le composant ne cherche pas à deviner un
    gestionnaire Alpine à travers ses attributs.
--}}
@php
    // Reprise telle quelle par le slot `action` quand l'appelant rend son propre
    // bouton, pour que les deux formes soient à la même taille tactile.
    $classeAction = 'flex min-h-tactile shrink-0 items-center whitespace-nowrap px-1 text-sm font-semibold text-navy';
@endphp

<div {{ $attributes->merge(['class' => 'absolute inset-x-3 bottom-3 z-10 flex items-center justify-between gap-2.5 rounded-md border border-bord bg-white px-3.5 py-3 text-sm text-navy shadow-[0_4px_14px_rgba(28,43,58,.14)]']) }}>
    <span class="min-w-0">{{ $slot }}</span>

    @if (isset($action))
        {{ $action }}
    @elseif ($lien && $libelle)
        <a href="{{ $lien }}" class="{{ $classeAction }}">{{ $libelle }}</a>
    @endif
</div>
