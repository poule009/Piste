@extends('layouts.invite')

@section('title', 'Email')

@section('content')
{{--
    Le détour quand il manque une adresse (maquette 4, §3.5).

    Le bouton « Email » de la fiche n'est ni absent ni grisé : il mène ici. Un
    bouton muet laisse l'utilisateur chercher ce qui ne va pas ; une phrase et un
    champ règlent la question en un geste, et l'adresse est enregistrée SUR LA
    FICHE — le détour ne se reproduira pas.
--}}
<x-entete titre="Email" :retour="route('contacts.show', $contact)" petit />

<div class="flex-1 px-[18px] py-6">
    <div class="mb-4">
        <x-alerte variante="neutre" titre="Aucune adresse email">
            {{ $interlocuteur->nom }} n'a pas d'adresse enregistrée. Ajoutez-la pour pouvoir envoyer un email.
        </x-alerte>
    </div>

    <form method="POST" action="{{ route('interlocuteurs.email', $interlocuteur) }}">
        @csrf
        @method('PATCH')

        <x-champ name="email" type="email" mono autofocus
                 :label="'Email de '.$interlocuteur->nom"
                 placeholder="prenom@pharmacie.sn"
                 hint="Elle sera enregistrée sur sa fiche pour la prochaine fois." />

        <x-bouton type="submit">Enregistrer et continuer</x-bouton>
    </form>
</div>
@endsection
