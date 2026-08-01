{{-- Écran 1/5 — ce que Piste est, en une phrase. --}}
<x-ecran-presentation titre="Bienvenue dans Piste">
    <x-slot:visuel>
        {{-- La cible du logo, agrandie : la même que le wordmark de la
             connexion, que l'utilisateur vient de voir. --}}
        <svg width="104" height="104" viewBox="0 0 52 52" fill="none" aria-hidden="true">
            <circle cx="26" cy="26" r="22" class="stroke-navy" stroke-width="3.5" fill="none" />
            <circle cx="26" cy="26" r="12" class="stroke-navy opacity-45" stroke-width="3.5" stroke-dasharray="4 5" fill="none" />
            <circle cx="26" cy="26" r="5" class="fill-amber" />
        </svg>
    </x-slot:visuel>

    {{-- « les {mot} » : déterminant pluriel, invariable en genre (Phase 11 §2.4). --}}
    Piste garde la trace de votre prospection : les {{ $motCibles }} que vous suivez,
    ce que vous vous êtes dit, et ce qu'il reste à faire.
</x-ecran-presentation>
