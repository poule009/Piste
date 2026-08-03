@props([
    'libelle',              // état courant, en gras (« Tous les contacts », « Toutes les zones »)
    'complement' => null,   // seconde moitié de l'état (« Récents d'abord », « Tous les statuts »)
    'titre' => null,        // libellé accessible du bouton
])

{{--
    LE MENU DÉROULANT ANCRÉ (Phase 12 §2.4).

    Le pendant desktop du tiroir [[panneau]] qui monte du bas sur téléphone :
    mêmes options, même formulaire, autre attache. Un tiroir plein écran répond
    au pouce ; sous un curseur, à côté du bouton qui l'ouvre, c'est un menu qui
    répond — et l'écran derrière reste lisible pendant qu'on choisit.

    Il ne s'affiche QUE au-dessus du seuil : en dessous, c'est le tiroir de la
    Phase 3 qui sert, inchangé. Les deux existent dans la page et se relaient par
    CSS, ce qui fait suivre le redimensionnement en direct sans rien recharger.

    Conteneur neutre : il ne connaît ni les options ni leur destination, il rend
    le slot qu'on lui donne. Contacts et Carte l'utilisent tous deux avec leur
    propre formulaire GET.
--}}
<div {{ $attributes->merge(['class' => 'relative hidden bureau:inline-block']) }}
     x-data="{ ouvert: false }"
     x-on:keydown.escape.window="ouvert = false">

    <button type="button"
            x-on:click="ouvert = ! ouvert"
            x-bind:aria-expanded="ouvert ? 'true' : 'false'"
            @if ($titre) aria-label="{{ $titre }}" @endif
            class="flex min-h-[42px] items-center gap-2.5 rounded-md border border-bord bg-white px-3.5 text-left text-sm text-navy">
        <span class="min-w-0 truncate">
            <b class="font-semibold">{{ $libelle }}</b>
            @if ($complement)
                <span class="text-taupe-clair"> · </span>{{ $complement }}
            @endif
        </span>
        <span class="text-[13px] text-taupe-clair" aria-hidden="true">&#9662;</span>
    </button>

    <div x-show="ouvert" x-cloak x-on:click.outside="ouvert = false"
         class="absolute left-0 top-[calc(100%+6px)] z-30 w-[300px] rounded-lg border border-bord bg-white p-3.5 text-left shadow-[0_12px_30px_rgba(28,43,58,.18)]">
        {{ $slot }}
    </div>
</div>
