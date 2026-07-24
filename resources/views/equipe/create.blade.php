@extends('layouts.invite')

@section('title', 'Ajouter une personne')

@section('content')
    <x-entete titre="Ajouter une personne" :retour="route('equipe.index')" petit />

    <div class="flex-1 px-6 py-6">
        <form method="POST" action="{{ route('equipe.store') }}">
            @csrf

            <x-champ name="name" label="Nom" placeholder="Prénom et nom" autofocus />

            <x-champ name="email" label="Adresse email" type="email" mono
                     inputmode="email" autocomplete="off" placeholder="prenom@entreprise.sn"
                     hint="Servira d'identifiant de connexion." />

            <p class="mb-3 text-base font-semibold">Comment travaille cette personne ?</p>
            <x-radio-mode question="" selected="mixte" class="mb-6" />

            <x-alerte variante="neutre" class="mb-7">
                Un mot de passe provisoire s'affichera après la création. Notez-le : il ne sera plus visible ensuite.
            </x-alerte>

            <x-bouton type="submit">Créer le compte</x-bouton>
        </form>
    </div>
@endsection
