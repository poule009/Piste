<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#1C2B3A">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@hasSection('title')@yield('title') · Piste @else Piste @endif</title>

    @include('layouts._pwa')

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
{{--
    Layout des écrans authentifiés avec barre de navigation.

    TÉLÉPHONE (Phases 1 à 11, inchangé) — colonne pleine hauteur : header navy
    (fixe en haut), contenu scrollable, bottom nav collée en bas (4 entrées max).

    GRAND ÉCRAN (Phase 12, au-dessus de 900px) — la même page, redisposée par
    CSS seul : la barre du bas passe en colonne verticale à gauche
    ([[nav-agent]]), l'en-tête navy cède la place à une tête d'écran en Fraunces
    sur le crème, et le contenu occupe la largeur au lieu des 448px du gabarit
    téléphone.

    Tout tient dans des classes `bureau:` — aucune duplication de balisage,
    aucune décision côté serveur. C'est ce qui permet au redimensionnement en
    direct de basculer sans recharger la page et sans rien perdre de la saisie
    en cours (§5).
--}}
<body class="h-full overflow-x-hidden bg-creme font-sans text-navy antialiased">
    {{-- Sous le seuil, ce conteneur est un simple bloc : la colonne téléphone
         qu'il enveloppe se comporte exactement comme avant cette phase. --}}
    <div class="bureau:flex bureau:min-h-screen">

        <x-nav-agent actif="@yield('nav-active', 'journee')" />

        <div class="mx-auto flex min-h-screen w-full max-w-md flex-col
                    bureau:mx-0 bureau:min-w-0 bureau:max-w-none bureau:flex-1">
            <x-app-header class="bureau:hidden">
                <x-slot:title>@yield('title', 'Piste')</x-slot:title>
                @hasSection('header-sous')
                    <x-slot:sous>@yield('header-sous')</x-slot:sous>
                @endif
                @hasSection('header-action')
                    <x-slot:action>@yield('header-action')</x-slot:action>
                @endif
            </x-app-header>

            {{-- Tête d'écran desktop : le même titre et la même seconde ligne
                 que l'en-tête navy ci-dessus, jamais les deux visibles. --}}
            <div class="hidden bureau:flex bureau:items-end bureau:justify-between bureau:gap-4 bureau:px-8 bureau:pb-5 bureau:pt-7">
                <div class="min-w-0">
                    <h1 class="font-title text-[27px] font-bold leading-tight">@yield('title', 'Piste')</h1>
                    @hasSection('header-sous')
                        <p class="mt-1 text-[13px] text-taupe">@yield('header-sous')</p>
                    @endif
                </div>
                @hasSection('header-action')
                    <div class="shrink-0">@yield('header-action')</div>
                @endif
            </div>

            <main class="flex-1 @yield('corps-pad', 'p-4') bureau:px-8 bureau:pb-8 bureau:pt-0">
                @yield('content')
            </main>

            <x-bottom-nav class="bureau:hidden" active="@yield('nav-active', 'journee')" />
        </div>
    </div>
</body>
</html>
