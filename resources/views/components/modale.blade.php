@props([
    'titre' => null,
    'sous' => null,     // seconde ligne du titre (le nom du contact)
])

{{--
    LA MODALE CENTRÉE (Phase 12 §2.5).

    Le conteneur des formulaires ouverts depuis le panneau de détail sur grand
    écran — compte-rendu, relance. Un formulaire de saisie mérite toute
    l'attention : le coincer dans la colonne de droite, entre l'historique et
    les interlocuteurs, en ferait un champ parmi d'autres.

    SEUL LE CONTENANT CHANGE (§4). Les champs, les règles de validation et le
    comportement sont ceux des Phases 4 et 5, rendus par les mêmes partiels que
    les écrans pleine page. Une modale n'est pas un second formulaire.

    Sous le seuil, elle retombe en plein écran plutôt que de disparaître : si la
    fenêtre est réduite pendant la saisie, le même DOM reste monté et rien de ce
    qui a été tapé n'est perdu (§5).

    Conteneur neutre, comme [[panneau]] : l'ouverture et la fermeture (x-show,
    x-on:click.self) sont fournies par l'appelant.
--}}
<div {{ $attributes->merge(['class' => 'fixed inset-0 z-50 flex items-center justify-center bg-navy/50 max-bureau:p-0 bureau:p-6']) }}
     x-cloak role="dialog" aria-modal="true"
     @if ($titre) aria-label="{{ $titre }}" @endif>

    <div class="w-full overflow-y-auto bg-creme max-bureau:h-full max-bureau:max-h-none
                bureau:max-h-[88vh] bureau:max-w-[520px] bureau:rounded-lg bureau:shadow-[0_24px_60px_rgba(0,0,0,.35)]">
        @if ($titre)
            <div class="px-6 pt-5">
                <h3 class="font-title text-[21px] font-bold">{{ $titre }}</h3>
                @if ($sous)
                    <p class="mt-1 text-[13px] text-taupe">{{ $sous }}</p>
                @endif
            </div>
        @endif

        <div class="px-6 pb-6 pt-4">
            {{ $slot }}
        </div>
    </div>
</div>
