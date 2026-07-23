@extends('layouts.app')

@section('title', 'Introuvable')

@section('content')
    <div class="flex flex-col items-center justify-center py-16 text-center">
        <p class="font-title text-5xl font-extrabold text-navy">404</p>
        <h2 class="mt-4 font-title text-lg font-bold text-navy">Page introuvable</h2>
        <p class="mt-2 text-sm text-gray-600">
            La page demandée n'existe pas ou a été déplacée.
        </p>
        <a href="{{ route('accueil') }}"
           class="mt-6 flex min-h-tactile items-center justify-center rounded-md bg-amber px-6 text-base font-semibold text-white active:bg-amber-dark">
            Retour à l'accueil
        </a>
    </div>
@endsection
