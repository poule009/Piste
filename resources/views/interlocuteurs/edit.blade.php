@extends('layouts.invite')

@section('title', 'Modifier l\'interlocuteur')

@section('content')
    <x-entete titre="Modifier l'interlocuteur" :retour="route('contacts.show', $contact)" petit />

    <div class="flex-1 px-6 py-6"
         x-data="interlocuteurEmail({ urlVerif: '{{ route('verification.doublon') }}', csrf: '{{ csrf_token() }}', interlocuteurId: {{ $interlocuteur->id }} })">

        <form method="POST" action="{{ route('interlocuteurs.update', $interlocuteur) }}">
            @csrf
            @method('PATCH')

            <x-champ name="nom" label="Nom" :value="$interlocuteur->nom" />
            <x-champ name="poste" label="Poste" :value="$interlocuteur->poste" placeholder="Ex. Gérante" />
            <x-champ name="telephone" label="Téléphone" type="tel" mono inputmode="tel" :value="$interlocuteur->telephone" />

            <x-champ name="email" label="Email" type="email" mono :value="$interlocuteur->email"
                     x-on:blur="verifierEmail($event.target.value)" />

            <div x-show="existe" x-cloak class="mb-5 -mt-2">
                <x-alerte variante="neutre" titre="Cette adresse est déjà utilisée">
                    Un autre contact utilise cette adresse. C'est normal si la même personne gère plusieurs {{ $motCibles }}.
                </x-alerte>
            </div>

            <x-bouton type="submit">Enregistrer les modifications</x-bouton>
        </form>

        {{-- Suppression définitive (§3.9) : les lignes d'historique survivent. --}}
        <form method="POST" action="{{ route('interlocuteurs.destroy', $interlocuteur) }}" class="mt-8">
            @csrf
            @method('DELETE')
            <button type="submit"
                    class="flex h-14 w-full items-center justify-center rounded-md border border-rouge bg-white px-4 text-base font-semibold text-rouge">
                Supprimer cet interlocuteur
            </button>
        </form>
    </div>

    @include('interlocuteurs._script')
@endsection
