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
    Colonne pleine hauteur : header navy (fixe en haut), contenu scrollable,
    bottom nav collée en bas (4 entrées max).
--}}
<body class="h-full overflow-x-hidden bg-creme font-sans text-navy antialiased">
    <div class="mx-auto flex min-h-screen w-full max-w-md flex-col">
        <x-app-header>
            <x-slot:title>@yield('title', 'Piste')</x-slot:title>
            @hasSection('header-sous')
                <x-slot:sous>@yield('header-sous')</x-slot:sous>
            @endif
            @hasSection('header-action')
                <x-slot:action>@yield('header-action')</x-slot:action>
            @endif
        </x-app-header>

        <main class="flex-1 @yield('corps-pad', 'p-4')">
            @yield('content')
        </main>

        <x-bottom-nav active="@yield('nav-active', 'journee')" />
    </div>
</body>
</html>
