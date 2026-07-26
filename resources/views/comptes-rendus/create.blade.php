@extends('layouts.invite')

@section('title', $correctionDe ? 'Correction' : 'Compte-rendu')

@php
    $mode = auth()->user()->mode_travail;
    $mixte = $mode === \App\Enums\ModeTravail::Mixte;

    // Type par défaut (§3.4, §3.5) : forcé hors mixte ; en mixte sur une fiche
    // existante, aucune position n'est captée (§3.6) → appel par défaut.
    $typeDefaut = old('type') ?? match ($mode) {
        \App\Enums\ModeTravail::Terrain => 'visite',
        \App\Enums\ModeTravail::Telephone => 'appel',
        default => 'appel',
    };

    $statuts = \App\Enums\StatutContact::cases();
    $durees = \App\Enums\DureeEssai::cases();

    // Reprise après erreur : un existant choisi, sinon le bloc « nouveau » s'il
    // était ouvert, sinon la personne vue le plus récemment (§3.7).
    $interlocuteurDefaut = old('interlocuteur_id')
        ?? (old('nouvel_interlocuteur.nom') !== null ? 'nouveau' : ($interlocuteurDefautId ?? ''));

    $action = $correctionDe
        ? route('interactions.correction.store', $correctionDe)
        : route('comptes-rendus.store', $contact);
@endphp

@section('content')
    <x-entete titre="{{ $correctionDe ? 'Correction' : 'Compte-rendu' }}"
              :retour="route('contacts.show', $contact)" petit />

    <div class="flex-1 px-6 py-6"
         x-data="compteRenduData({
            typeDefaut: '{{ $typeDefaut }}',
            statutDefaut: '{{ old('statut', $contact->statut->value) }}',
            interlocuteurDefaut: '{{ $interlocuteurDefaut }}',
            dureeEssaiDefaut: '{{ old('duree_essai') }}',
         })">

        <p class="mb-4 font-title text-[19px] font-bold">{{ $contact->nom }}</p>

        @if ($correctionDe)
            <div class="mb-5">
                <x-alerte variante="neutre" titre="Correction par ajout">
                    La ligne du {{ $correctionDe->date_evenement->format('d/m/Y') }} est figée (plus de 48 h).
                    Cette correction crée une nouvelle ligne datée d'aujourd'hui ; l'originale reste intacte.
                </x-alerte>
            </div>
        @endif

        <form method="POST" action="{{ $action }}">
            @csrf

            {{-- Ouvert depuis « Fait, avec un mot » (Phase 5 §3.4) : la relance
                 voyage avec le formulaire et n'est close qu'à l'enregistrement.
                 Abandonner cet écran la laisse ouverte. --}}
            @if ($relance)
                <input type="hidden" name="relance" value="{{ $relance->id }}">
            @endif

            <x-compte-rendu-corps :mixte="$mixte"
                                  :statuts="$statuts"
                                  :durees="$durees"
                                  :interlocuteurs="$interlocuteurs" />

            <x-bouton type="submit">Enregistrer</x-bouton>
        </form>
    </div>

    @include('comptes-rendus._script')
@endsection
