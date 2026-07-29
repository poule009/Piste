{{--
    Écran 5/5 — installer Piste sur l'écran d'accueil (§3.3).

    Les instructions suivent la plateforme devinée par [[Plateforme]]. iOS ne
    propose RIEN tout seul : sans ces trois étapes écrites, un utilisateur
    d'iPhone n'installera jamais l'application. D'où des étapes explicites,
    plutôt qu'un « ajoutez Piste à votre écran d'accueil » qui ne dit pas où
    appuyer.

    Cas indéterminé (ordinateur, navigateur inconnu) : les deux marches à
    suivre, jamais un écran vide.

    ⚠ Installée, Piste n'est pas utilisable SANS RÉSEAU (§3.2). Ne pas laisser
      entendre le contraire dans ces textes : c'est un raccourci plein écran,
      pas une application hors-ligne.
--}}
@php
    use App\Enums\Plateforme;

    $etapes = match ($plateforme) {
        Plateforme::Ios => [
            'Appuyez sur le bouton Partager, en bas de Safari.',
            'Faites défiler, puis choisissez « Sur l\'écran d\'accueil ».',
            'Confirmez avec « Ajouter ».',
        ],
        Plateforme::Android => [
            'Ouvrez le menu de Chrome (les trois points, en haut à droite).',
            'Choisissez « Installer l\'application ».',
            'Confirmez avec « Installer ».',
        ],
        Plateforme::Indeterminee => [
            'Sur Android : menu de Chrome (trois points), puis « Installer l\'application ».',
            'Sur iPhone : bouton Partager de Safari, puis « Sur l\'écran d\'accueil ».',
        ],
    };
@endphp

<x-ecran-presentation titre="Installer Piste">
    <x-slot:visuel>
        {{-- L'icône réelle de l'application, celle qui apparaîtra sur l'écran
             d'accueil une fois l'installation faite. --}}
        <img src="{{ asset('icones/icone-192.png') }}" alt=""
             width="88" height="88"
             class="h-[88px] w-[88px] rounded-[20px] shadow-[0_8px_24px_rgba(28,43,58,.22)]">
    </x-slot:visuel>

    Ajoutez Piste à l'écran d'accueil de votre téléphone : elle s'ouvrira en
    plein écran, comme une application.

    <x-slot:detail>
        <ol class="flex flex-col gap-3 rounded-lg border border-bord bg-white p-5">
            @foreach ($etapes as $rang => $etape)
                <li class="flex gap-3 text-[15px] leading-relaxed text-navy">
                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-creme-fonce font-mono text-[13px] font-medium text-taupe">
                        {{ $rang + 1 }}
                    </span>
                    <span>{{ $etape }}</span>
                </li>
            @endforeach
        </ol>

        <p class="mt-3 px-1 text-[13px] leading-relaxed text-taupe-clair">
            Piste a besoin d'une connexion pour fonctionner, installée comme dans
            le navigateur.
        </p>
    </x-slot:detail>
</x-ecran-presentation>
