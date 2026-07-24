@extends('layouts.app')

@section('title', 'Ma journée')
@section('nav-active', 'journee')

@section('content')
    <div class="flex flex-col items-center justify-center px-6 py-24 text-center">
        <svg width="56" height="56" viewBox="0 0 24 24" fill="none" class="stroke-taupe-clair"
             stroke-width="1.6" aria-hidden="true">
            <circle cx="12" cy="12" r="4" />
            <path stroke-linecap="round"
                  d="M12 2v2m0 16v2M4.9 4.9l1.4 1.4m11.4 11.4 1.4 1.4M2 12h2m16 0h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4" />
        </svg>

        <h2 class="mt-5 font-title text-2xl font-bold">
            Bonjour {{ \Illuminate\Support\Str::before($utilisateur->name, ' ') ?: $utilisateur->name }}
        </h2>
        <p class="mt-2 max-w-xs text-base text-taupe">
            Votre journée s'affichera ici. Les visites et les contacts arrivent dans une prochaine version.
        </p>
    </div>
@endsection
