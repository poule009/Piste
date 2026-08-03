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

    {{-- Ressources propres à UN écran, poussées par la vue (@push('assets')).
         Sert à la carte, dont Leaflet est une entrée Vite à part : les écrans qui
         ne montrent pas de carte n'en paient pas le poids (Phase 7). --}}
    @stack('assets')
</head>
{{--
    Layout des écrans publics (connexion, inscription, mot de passe).
    Pas de bottom nav. Chaque écran gère son propre en-tête (wordmark centré
    ou barre navy avec retour), rendu dans la section content.

    Le gabarit reste par défaut la colonne téléphone de 448px, CENTRÉE sur un
    grand écran — y compris pour l'onboarding, volontairement laissé hors de la
    Phase 12 (§2.8) : un moment ponctuel de première connexion ne mérite pas une
    seconde disposition. Un écran qui a besoin de toute la largeur au-dessus du
    seuil le dit lui-même par @section('cadre', …) ; c'est le cas de la carte,
    seule redisposée par cette phase.
--}}
<body class="h-full overflow-x-hidden bg-creme font-sans text-navy antialiased">
    <div class="mx-auto flex min-h-screen w-full flex-col @yield('cadre', 'max-w-md')">
        @yield('content')
    </div>
</body>
</html>
