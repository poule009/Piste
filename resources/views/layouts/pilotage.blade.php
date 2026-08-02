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
    ===================================================================
     LE MODE PILOTAGE — L'ESPACE RESPONSABLE (Phase 8 §0.1)
    ===================================================================

    Le seul layout du produit pensé POUR UN GRAND ÉCRAN. Tout le reste de Piste
    est mobile d'abord et le reste : le commercial saisit sa visite debout,
    devant l'officine. Piloter une équipe ne se fait pas debout — on compare des
    chiffres, on réassigne des lots, on examine deux fiches côte à côte. C'est un
    travail assis, à un bureau, et l'y contraindre dans 375 pixels serait une
    fidélité mal placée.

    Mais PAS strictement desktop non plus (§8) : le responsable prospecte aussi,
    et il consulte son tableau de bord depuis la voiture. En dessous de `lg`, la
    colonne devient un en-tête avec menu déroulant, la densité tombe, et tout
    reste atteignable. Consultable au téléphone, pilotable au bureau.

    « Retour à mes pistes » est la porte de sortie, toujours visible : un seul
    compte, deux façons de l'utiliser, et rien qui enferme dans l'une des deux.
--}}
<body class="h-full bg-creme font-sans text-navy antialiased">
<div class="flex min-h-screen" x-data="{ menu: false }">

    {{-- ================= Nav verticale (grand écran) ================= --}}
    <nav class="hidden w-[230px] shrink-0 flex-col bg-navy py-5 text-white lg:flex">
        <div class="flex items-center gap-2.5 px-5 pb-5">
            <span class="relative h-[30px] w-[30px] shrink-0 rounded-[9px] border-[1.5px] border-amber bg-[#2A3D50]">
                <span class="absolute left-1/2 top-1/2 h-[5px] w-[5px] -translate-x-1/2 -translate-y-1/2 rounded-full bg-creme"></span>
            </span>
            <b class="font-title text-lg font-bold">Piste</b>
        </div>

        <p class="mb-3.5 border-b border-white/10 px-5 pb-4 text-xs text-white/50">
            {{ auth()->user()->entreprise->nom }}
        </p>

        <x-nav-pilotage actif="@yield('nav-actif', 'tableau')" />

        <div class="mt-auto border-t border-white/10 px-5 pt-4">
            {{-- La sortie vers le mode terrain (§0.1). --}}
            <a href="{{ route('ma-journee') }}"
               class="mb-3 flex min-h-tactile items-center rounded-md bg-amber/15 px-3 text-[13.5px] text-white">
                &larr;&nbsp; Retour à mes pistes
            </a>
            <p class="flex items-center gap-2.5 text-[13px] text-white/65">
                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-amber font-title text-[13px] text-white">
                    {{ mb_substr(auth()->user()->name, 0, 1) }}
                </span>
                <span class="truncate">{{ auth()->user()->name }}</span>
            </p>
        </div>
    </nav>

    <div class="flex min-w-0 flex-1 flex-col">

        {{-- ============= En-tête + menu déroulant (téléphone) ============= --}}
        <div class="bg-navy text-white lg:hidden">
            <div class="flex items-center justify-between px-4 py-3.5">
                <b class="font-title text-xl font-bold">@yield('title', 'Espace Responsable')</b>
                <button type="button" x-on:click="menu = !menu"
                        class="flex min-h-tactile items-center gap-2 px-2 text-[15px]"
                        :aria-expanded="menu ? 'true' : 'false'" aria-label="Menu de pilotage">
                    <span aria-hidden="true">&#9776;</span> Menu
                </button>
            </div>

            <div x-show="menu" x-cloak x-transition class="border-t border-white/10 pb-3">
                <x-nav-pilotage actif="@yield('nav-actif', 'tableau')" />
                <a href="{{ route('ma-journee') }}"
                   class="mx-5 mt-3 flex min-h-tactile items-center rounded-md bg-amber/15 px-3 text-[13.5px] text-white">
                    &larr;&nbsp; Retour à mes pistes
                </a>
            </div>
        </div>

        {{-- ========================= Contenu ========================= --}}
        <main class="min-w-0 flex-1 overflow-x-hidden px-4 py-5 lg:px-8 lg:py-6">
            <div class="mx-auto max-w-[1100px]">
                {{-- Tête d'écran : titre, sous-titre, action principale à droite. --}}
                <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
                    <div class="min-w-0">
                        <h1 class="font-title text-2xl font-bold leading-tight lg:text-[27px]">@yield('title', 'Espace Responsable')</h1>
                        @hasSection('sous-titre')
                            <p class="mt-1 text-[13px] text-taupe">@yield('sous-titre')</p>
                        @endif
                    </div>
                    @hasSection('action')
                        <div class="shrink-0">@yield('action')</div>
                    @endif
                </div>

                @yield('content')
            </div>
        </main>
    </div>
</div>
</body>
</html>
