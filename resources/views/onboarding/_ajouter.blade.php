{{--
    Écran 3/5 — le bouton « + » de la liste des contacts.

    Le visuel reprend exactement le bouton flottant amber de l'écran Contacts,
    taille comprise : c'est ce rond-là qu'il faut reconnaître demain.

    Mode téléphone : ni « sur le terrain », ni « devant la pharmacie » (§2.2).
--}}
<x-ecran-presentation titre="Le bouton +">
    <x-slot:visuel>
        <div class="flex h-16 w-16 items-center justify-center rounded-full bg-amber text-4xl leading-none text-white shadow-[0_8px_24px_rgba(28,43,58,.28)]"
             aria-hidden="true">+</div>
    </x-slot:visuel>

    @if ($mode === \App\Enums\ModeTravail::Telephone)
        En bas de la liste des contacts, il ajoute une pharmacie. Le nom suffit
        pour commencer ; le reste se complète au fil des appels.
    @else
        En bas de la liste des contacts, il ajoute une pharmacie — depuis le
        terrain, devant la porte. Le nom suffit pour commencer ; le reste se
        complète plus tard.
    @endif
</x-ecran-presentation>
