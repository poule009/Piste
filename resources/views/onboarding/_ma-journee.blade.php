{{--
    Écran 2/5 — Ma journée, l'écran d'accueil.

    Le mode de travail change la dernière phrase (§2.2) : parler de « tournée »
    à quelqu'un qui ne se déplace jamais serait annoncer un écran qu'il n'a pas.
--}}
<x-ecran-presentation titre="Ma journée">
    <x-slot:visuel>
        <div class="flex h-[104px] w-[104px] items-center justify-center rounded-full bg-white text-navy shadow-[0_2px_10px_rgba(28,43,58,.07)]">
            <div class="scale-[2.4]"><x-nav-icon name="journee" /></div>
        </div>
    </x-slot:visuel>

    @if ($mode === \App\Enums\ModeTravail::Telephone)
        C'est l'écran qui s'ouvre chaque matin. Vous y trouvez les rappels du
        jour : qui rappeler, et pour quoi.
    @else
        C'est l'écran qui s'ouvre chaque matin. Vous y trouvez les relances du
        jour : qui revoir, qui rappeler, et à quelle heure.
    @endif
</x-ecran-presentation>
