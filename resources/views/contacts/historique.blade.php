@extends('layouts.invite')

@section('title', 'Historique')

@section('content')
    <x-entete titre="Historique" :retour="route('contacts.show', $contact)" petit />

    <div class="flex-1 px-4 py-6">
        <p class="mb-4 font-title text-[19px] font-bold">{{ $contact->nom }}</p>

        @if ($interactions->total() === 0)
            <x-etat-vide titre="Aucune interaction">
                L'historique de cette pharmacie est encore vide.
            </x-etat-vide>
        @else
            <div class="rounded-lg border border-bord bg-white px-4 py-4">
                <div id="historique" data-liste-infinie class="border-l-2 border-sep pl-4">
                    @include('contacts._timeline', ['paginable' => true, 'actions' => true])
                </div>
            </div>
        @endif
    </div>

    @include('contacts._defilement')
@endsection
