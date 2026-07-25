@extends('layouts.invite')

@section('title', 'Nouvel interlocuteur')

@section('content')
    <x-entete titre="Nouvel interlocuteur" :retour="route('contacts.show', $contact)" petit />

    <div class="flex-1 px-6 py-6"
         x-data="interlocuteurEmail({ urlVerif: '{{ route('verification.doublon') }}', csrf: '{{ csrf_token() }}' })">

        <form method="POST" action="{{ route('interlocuteurs.store', $contact) }}">
            @csrf

            <x-champ name="nom" label="Nom" placeholder="Prénom et nom" autofocus />
            <x-champ name="poste" label="Poste" placeholder="Ex. Gérante" />
            <x-champ name="telephone" label="Téléphone" type="tel" mono inputmode="tel" placeholder="+221 77 000 00 00" />

            <x-champ name="email" label="Email" type="email" mono placeholder="prenom@pharmacie.sn"
                     x-on:blur="verifierEmail($event.target.value)" />

            <div x-show="existe" x-cloak class="mb-5 -mt-2">
                <x-alerte variante="neutre" titre="Cette adresse est déjà utilisée">
                    Un autre contact utilise cette adresse. C'est normal si la même personne gère plusieurs officines.
                </x-alerte>
            </div>

            <x-bouton type="submit">Enregistrer</x-bouton>
            <p class="mt-2 text-sm text-taupe">
                L'email n'empêche jamais l'enregistrement, contrairement au téléphone de l'officine.
            </p>
        </form>
    </div>

    @include('interlocuteurs._script')
@endsection
