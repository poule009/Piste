@extends('layouts.invite')

@section('title', 'Créer un compte')

@section('content')
    <div class="flex-1 px-6 py-8">
        <x-marque />

        <x-bascule actif="inscription" />

        <h1 class="mb-2.5 font-title text-[34px] font-bold leading-[1.1] tracking-[-.01em]">Créez votre entreprise</h1>
        <p class="mb-8 text-base text-taupe">Vous en serez le responsable. Vous ajouterez vos commerciaux juste après.</p>

        <form method="POST" action="{{ route('inscription.store') }}">
            @csrf

            <x-champ name="entreprise" label="Nom de l'entreprise" placeholder="Ex. BIMO-tech" autofocus />

            {{-- Le vocabulaire de la cible (Phase 11 §2.3). Les deux formes sont
                 demandées séparément : Piste ne devine ni le pluriel, ni le
                 genre — le français a trop d'exceptions pour que ce soit sûr.
                 Aucune valeur n'est pré-remplie (§5). --}}
            <x-champ name="nom_cible_singulier" label="Vous prospectez — au singulier"
                     placeholder="Ex. pharmacie, agence, cabinet…"
                     hint="Le mot qui désigne vos clients. Il s'affichera partout dans l'application." />

            <x-champ name="nom_cible_pluriel" label="Le même mot au pluriel"
                     placeholder="Ex. pharmacies, agences, cabinets…" />

            <x-champ name="name" label="Votre nom" placeholder="Prénom et nom" />

            <x-champ name="email" label="Adresse email" type="email" mono
                     inputmode="email" autocomplete="email" placeholder="vous@entreprise.sn" />

            {{-- Un seul champ mot de passe (pas de confirmation), conforme maquette. --}}
            <x-champ name="password" label="Mot de passe" type="password" autocomplete="new-password"
                     placeholder="8 caractères minimum" class="mb-8" />

            <x-bouton type="submit">Créer mon entreprise</x-bouton>
        </form>
    </div>
@endsection
