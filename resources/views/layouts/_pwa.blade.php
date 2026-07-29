{{--
    Déclarations PWA, communes aux trois layouts (app, invité, erreur).

    Elles rendent Piste INSTALLABLE sur l'écran d'accueil du téléphone. Elles ne
    la rendent pas utilisable hors réseau : voir l'en-tête de public/sw.js, qui
    explique pourquoi il n'y a délibérément aucun cache (Phase 10 §3.2).

    L'enregistrement du service worker lui-même se fait dans resources/js/app.js.
--}}
<link rel="manifest" href="/manifest.json">

{{-- iOS ne lit pas le manifeste : l'icône de l'écran d'accueil, le nom court et
     le plein écran s'y déclarent par des balises meta propriétaires. --}}
<link rel="apple-touch-icon" href="/icones/icone-180.png">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="Piste">

{{-- Équivalent standard de la balise ci-dessus, lu par les navigateurs récents. --}}
<meta name="mobile-web-app-capable" content="yes">

<link rel="icon" href="/icones/favicon-32.png" sizes="32x32" type="image/png">
<link rel="icon" href="/piste-logo.svg" type="image/svg+xml">
