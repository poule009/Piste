{{--
    Écran 4/5 — le compte-rendu, le geste central de Piste.

    Mode téléphone : « après chaque appel », jamais « après chaque visite ».
--}}
<x-ecran-presentation titre="Le compte-rendu">
    <x-slot:visuel>
        <div class="flex h-[104px] w-[104px] items-center justify-center rounded-full bg-white text-navy shadow-[0_2px_10px_rgba(28,43,58,.07)]">
            {{-- Feuille + crayon, style « line » du reste des icônes. --}}
            <svg xmlns="http://www.w3.org/2000/svg" class="h-14 w-14" fill="none"
                 viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M14 3H6.5A1.5 1.5 0 0 0 5 4.5v15A1.5 1.5 0 0 0 6.5 21h11a1.5 1.5 0 0 0 1.5-1.5V8l-5-5Z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M14 3v5h5" />
                <path stroke-linecap="round" d="M8.5 13h7M8.5 16.5h4.5" />
            </svg>
        </div>
    </x-slot:visuel>

    @if ($mode === \App\Enums\ModeTravail::Telephone)
        Après chaque appel, notez ce qui s'est dit et quand rappeler. C'est ce
        geste qui fait apparaître la relance dans Ma journée.
    @else
        Après chaque visite ou chaque appel, notez ce qui s'est dit et quand
        revenir. C'est ce geste qui fait apparaître la relance dans Ma journée.
    @endif
</x-ecran-presentation>
