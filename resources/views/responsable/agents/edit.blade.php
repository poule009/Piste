@extends('layouts.pilotage')

@section('title', 'Modifier ' . $membre->name)
@section('nav-actif', 'agents')
@section('sous-titre', 'Nom, adresse de connexion et mode de travail')

@section('content')
    <div class="max-w-[560px]">
        <form method="POST" action="{{ route('responsable.agents.update', $membre) }}">
            @csrf
            @method('PATCH')

            <x-panneau-pilotage class="mb-4">
                <x-champ name="name" label="Nom" :value="old('name', $membre->name)" />

                {{-- L'email est l'identifiant de connexion (Phase 1) : le changer
                     change la façon dont cette personne se connecte. À prévenir,
                     pas à empêcher — un agent change d'adresse professionnelle. --}}
                <x-champ name="email" label="Adresse de connexion" type="email"
                         :value="old('email', $membre->email)" class="mb-0" />
            </x-panneau-pilotage>

            <x-panneau-pilotage class="mb-4">
                <x-radio-mode :selected="$membre->mode_travail"
                              question="Comment travaille cette personne ?"
                              hint="Le mode « téléphone uniquement » masque la carte et les écrans de déplacement." />
            </x-panneau-pilotage>

            <div class="flex flex-wrap gap-3">
                <x-bouton type="submit" class="!w-auto !px-6">Enregistrer</x-bouton>
                <x-bouton variante="secondaire" :href="route('responsable.agents.index')" class="!w-auto !px-6">
                    Annuler
                </x-bouton>
            </div>
        </form>

        {{-- Le mot de passe ne se modifie pas ici : le remplacer produit un mot
             de passe provisoire à transmettre de vive voix, ce qui est un autre
             geste, avec son propre écran (§2.2). --}}
        <p class="mt-6 text-sm text-taupe">
            Pour changer le mot de passe, utilisez « Réinitialiser » depuis la liste des agents :
            un mot de passe provisoire sera généré et affiché une seule fois.
        </p>
    </div>
@endsection
