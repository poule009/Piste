@extends('layouts.invite')

@section('title', 'Mon équipe')

@section('content')
    <x-entete titre="Mon équipe" :retour="route('profil')" />

    <div class="relative flex-1">
        <div class="p-4 pb-28">
            @if (session('status') === 'agent-cree')
                <x-alerte variante="succes" class="mb-4">Le compte a été créé.</x-alerte>
            @endif

            <p class="mb-3.5 text-sm text-taupe">
                <span class="font-mono">{{ $membres->count() }}</span>
                {{ \Illuminate\Support\Str::plural('personne', $membres->count()) }}
            </p>

            <div class="flex flex-col gap-3.5">
                @foreach ($membres as $membre)
                    @php $estMoi = $membre->id === $moiId; @endphp

                    <x-carte-personne
                        :nom="$membre->name"
                        :email="$membre->email"
                        :detail="$estMoi ? null : $membre->mode_travail->libelle()">

                        <x-slot:action>
                            @if ($estMoi)
                                <span class="rounded-full border border-bord px-3 py-1.5 text-[13px] font-semibold text-taupe">Vous</span>
                            @else
                                <div x-data="{ ouvert: false }" class="relative">
                                    <button type="button" x-on:click="ouvert = !ouvert"
                                            class="flex min-h-tactile w-10 items-start justify-center text-xl text-taupe-clair"
                                            aria-label="Actions">&#8943;</button>

                                    <div x-show="ouvert" x-cloak x-on:click.outside="ouvert = false"
                                         class="absolute right-0 top-11 z-10 w-64 overflow-hidden rounded-lg border border-bord bg-white shadow-[0_12px_32px_rgba(28,43,58,.16)]">
                                        <form method="POST" action="{{ route('equipe.reinitialiser', $membre) }}">
                                            @csrf
                                            <button type="submit" class="flex min-h-tactile w-full items-center px-5 py-3 text-left text-base">
                                                Réinitialiser le mot de passe
                                            </button>
                                        </form>
                                        {{-- Modifier et désactiver vivent dans l'espace responsable
                                             depuis la Phase 8 : la désactivation entraîne la
                                             réassignation de toutes les fiches actives (§2.3),
                                             ce qui demande un écran, pas une entrée de menu.
                                             Ces liens y mènent plutôt que de dupliquer le geste. --}}
                                        <a href="{{ route('responsable.agents.edit', $membre) }}"
                                           class="flex min-h-tactile w-full items-center border-t border-sep px-5 py-3 text-left text-base">
                                            Modifier les informations
                                        </a>
                                        @can('desactiver', $membre)
                                            <a href="{{ route('responsable.agents.desactiver.confirmer', $membre) }}"
                                               class="flex min-h-tactile w-full items-center border-t border-sep px-5 py-3 text-left text-base font-medium text-rouge">
                                                Désactiver le compte
                                            </a>
                                        @endcan
                                    </div>
                                </div>
                            @endif
                        </x-slot:action>
                    </x-carte-personne>
                @endforeach
            </div>
        </div>

        {{-- FAB : seul élément amber plein de toute la phase. --}}
        <a href="{{ route('equipe.create') }}"
           class="absolute bottom-5 right-5 flex h-16 w-16 items-center justify-center rounded-full bg-amber text-4xl leading-none text-white shadow-[0_8px_24px_rgba(28,43,58,.28)]"
           aria-label="Ajouter une personne">+</a>
    </div>
@endsection
