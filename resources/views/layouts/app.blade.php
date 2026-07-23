<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    {{-- viewport-fit=cover est requis pour que env(safe-area-inset-*) fonctionne sur iOS --}}
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#1C2B3A">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@hasSection('title')@yield('title') · Piste @else Piste @endif</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full overflow-x-hidden bg-gray-100 font-sans text-navy antialiased">
    {{--
        Conteneur mobile centré (max 448px). Trois zones :
        1. Header fixe    (composant app-header)
        2. Contenu scrollable (main) — dégage header et nav via padding
        3. Bottom nav fixe (composant bottom-nav)
    --}}
    <div class="mx-auto w-full max-w-md">
        <x-app-header>
            <x-slot:title>@yield('title', 'Piste')</x-slot:title>

            @hasSection('header-action')
                <x-slot:action>@yield('header-action')</x-slot:action>
            @endif
        </x-app-header>

        <main
            class="min-h-screen px-4"
            style="
                padding-top: calc(3.5rem + env(safe-area-inset-top) + 1rem);
                padding-bottom: calc(3.75rem + env(safe-area-inset-bottom) + 1rem);
            "
        >
            @yield('content')
        </main>

        <x-bottom-nav active="@yield('nav-active', 'journee')" />
    </div>
</body>
</html>
