@extends('layouts.app')

@section('title', 'Profil')
@section('nav-active', 'profil')

@section('content')
    {{-- Seul des quatre écrans de l'agent à ne pas recevoir de vraie
         redisposition (Phase 12 §2.7) : aucun champ, aucune logique, aucun
         ordre ne change. Le formulaire est simplement CENTRÉ, avec des marges
         confortables, plutôt qu'étiré sur toute la largeur — un champ « Votre
         nom » de 1200px de large ne serait pas plus lisible.

         Ce n'est pas un écran de travail quotidien : on y vient pour changer
         son mode de travail ou son mot de passe, pas pour y passer la journée.
         L'accès à l'espace responsable y reste, comme sur téléphone, en plus du
         lien de la nav verticale. --}}
    <div class="flex flex-col gap-3.5 bureau:mx-auto bureau:w-full bureau:max-w-[520px]">

        @if (session('status'))
            <x-alerte variante="succes">
                @switch(session('status'))
                    @case('profil-mis-a-jour') Vos informations ont été enregistrées. @break
                    @case('mot-de-passe-mis-a-jour') Votre mot de passe a été mis à jour. @break
                    @default {{ session('status') }}
                @endswitch
            </x-alerte>
        @endif

        {{-- Identité (l'email n'est pas modifiable en Phase 1) --}}
        <div class="rounded-lg border border-bord bg-white p-5">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="truncate font-title text-2xl font-bold leading-tight">{{ $utilisateur->name }}</p>
                    <p class="mt-1.5 truncate font-mono text-sm text-taupe-clair">{{ $utilisateur->email }}</p>
                </div>
                <span class="shrink-0 rounded-full border border-bord px-3 py-1.5 text-[13px] font-semibold text-taupe">
                    {{ $utilisateur->role->libelle() }}
                </span>
            </div>
            <p class="mt-4 border-t border-sep pt-4 text-sm text-taupe-clair">{{ $utilisateur->entreprise->nom }}</p>
        </div>

        {{-- Formulaire : nom + mode de travail --}}
        <form method="POST" action="{{ route('profil.update') }}" class="flex flex-col gap-3.5">
            @csrf
            @method('PATCH')

            <div class="rounded-lg border border-bord bg-white p-5">
                <x-champ name="name" label="Votre nom" :value="$utilisateur->name" class="mb-0" />
            </div>

            <div class="rounded-lg border border-bord bg-white p-5">
                <x-radio-mode :selected="$utilisateur->mode_travail"
                              question="Comment travaillez-vous ?"
                              hint="Adapte l'application à votre façon de prospecter." />
            </div>

            <x-bouton type="submit">Enregistrer</x-bouton>
        </form>

        {{-- Navigation secondaire --}}
        <div class="overflow-hidden rounded-lg border border-bord bg-white">
            <a href="{{ route('profil.mot-de-passe') }}"
               class="flex min-h-tactile items-center justify-between px-5 py-3 text-base">
                <span>Changer mon mot de passe</span><span class="text-xl text-taupe-clair">&rsaquo;</span>
            </a>

            {{-- Les modèles d'email vivent ICI, pas dans la barre du bas (Phase 6
                 §3.4) : les ranger est un réglage occasionnel, la barre garde ses
                 quatre entrées quotidiennes. --}}
            <a href="{{ route('modeles.index') }}"
               class="flex min-h-tactile items-center justify-between border-t border-sep px-5 py-3 text-base">
                <span>Mes modèles d'email</span>
                <span class="flex items-center gap-2 text-taupe-clair">
                    <span class="font-mono text-[15px]">{{ $utilisateur->modelesPersonnels()->count() }}</span>
                    <span class="text-xl">&rsaquo;</span>
                </span>
            </a>

            {{-- Rouvre la présentation des cinq écrans à tout moment, sans rien
                 écrire : `onboarding_vu` reste tel quel (Phase 10 §2.3). --}}
            <a href="{{ route('onboarding.revoir') }}"
               class="flex min-h-tactile items-center justify-between border-t border-sep px-5 py-3 text-base">
                <span>Revoir la présentation</span><span class="text-xl text-taupe-clair">&rsaquo;</span>
            </a>

            @if ($utilisateur->estResponsable())
                {{-- LA PORTE DU MODE PILOTAGE (Phase 8 §0.1).

                     Un seul compte, deux façons de l'utiliser : le responsable
                     prospecte comme n'importe quel agent — cette application-ci,
                     inchangée, barre du bas comprise — et pilote son équipe
                     là-bas, dans un espace pensé pour un grand écran.

                     L'entrée est ICI, dans le Profil, et pas dans la barre du
                     bas : celle-ci garde ses quatre entrées quotidiennes, et
                     piloter n'est pas un geste quotidien. « Retour à mes
                     pistes », de l'autre côté, ramène ici. --}}
                <a href="{{ route('responsable.tableau-de-bord') }}"
                   class="flex min-h-tactile items-center justify-between border-t border-sep px-5 py-3 text-base">
                    <span>
                        <span class="block font-semibold">Espace Responsable</span>
                        <span class="block text-[13px] text-taupe-clair">Activité, agents, réassignation, doublons</span>
                    </span>
                    <span class="text-xl text-taupe-clair">&rsaquo;</span>
                </a>

                {{-- Le vocabulaire engage l'entreprise entière, pas son auteur :
                     il vit donc avec « Mon équipe », derrière le rôle
                     Responsable (Phase 11 §2.3). --}}
                <a href="{{ route('entreprise.reglages') }}"
                   class="flex min-h-tactile items-center justify-between border-t border-sep px-5 py-3 text-base">
                    <span>Réglages de l'entreprise</span>
                    <span class="flex items-center gap-2 text-taupe-clair">
                        <span class="text-[15px]">{{ $utilisateur->entreprise->cible(pluriel: true) }}</span>
                        <span class="text-xl">&rsaquo;</span>
                    </span>
                </a>

                <a href="{{ route('equipe.index') }}"
                   class="flex min-h-tactile items-center justify-between border-t border-sep px-5 py-3 text-base">
                    <span>Mon équipe</span>
                    <span class="flex items-center gap-2 text-taupe-clair">
                        <span class="font-mono text-[15px]">{{ $utilisateur->entreprise->utilisateurs()->count() }}</span>
                        <span class="text-xl">&rsaquo;</span>
                    </span>
                </a>
            @endif
        </div>

        {{-- Déconnexion : toujours en POST --}}
        <form method="POST" action="{{ route('deconnexion') }}">
            @csrf
            <x-bouton type="submit" variante="secondaire">Se déconnecter</x-bouton>
        </form>
    </div>
@endsection
