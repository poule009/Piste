<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#1C2B3A">
    <title>@yield('title') · Piste</title>
    @include('layouts._pwa')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
{{-- Layout des pages d'erreur : autonome, sans dépendance à l'authentification. --}}
<body class="h-full overflow-x-hidden bg-creme font-sans text-navy antialiased">
    <div class="mx-auto flex min-h-screen w-full max-w-md flex-col items-center justify-center px-6 text-center">
        @php $accueil = auth()->check() ? route('ma-journee') : route('connexion'); @endphp

        <p class="font-title text-6xl font-bold @yield('code-couleur', 'text-navy')">@yield('code')</p>
        <h1 class="mt-4 font-title text-xl font-bold text-navy">@yield('titre')</h1>
        <p class="mt-2 max-w-xs text-base text-taupe">@yield('message')</p>

        <a href="{{ $accueil }}"
           class="mt-8 flex h-14 w-full max-w-xs items-center justify-center rounded-md bg-navy px-6 text-base font-semibold text-white active:opacity-90">
            @yield('lien-libelle', 'Retour à l\'accueil')
        </a>
    </div>
</body>
</html>
