{{--
    LE FORMULAIRE DE COMPTE-RENDU — extrait de comptes-rendus/create en
    Phase 12 (§3), pour servir deux contenants : l'écran plein de la Phase 4
    (téléphone, et fiche en profondeur) et la modale centrée du maître-détail
    (grand écran, §2.5).

    SEUL LE CONTENANT CHANGE (§4). Les champs, leurs valeurs par défaut, la
    reprise après erreur et les règles de validation sont exactement ceux de la
    Phase 4 — il n'y a pas un « compte-rendu desktop ».

    Le champ caché `formulaire` ne participe à rien côté serveur : il sert au
    RETOUR d'un enregistrement refusé. La validation renvoie sur la page
    précédente, où l'ancien contenu est réinjecté par old() ; ce marqueur dit au
    panneau de détail quelle modale rouvrir pour que la saisie soit là où
    l'utilisateur l'a laissée, avec ses messages d'erreur.

    Variables attendues : $contact, $interlocuteurs, $interlocuteurDefautId,
    $correctionDe, $relance.
--}}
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

<div x-data="compteRenduData({
        typeDefaut: '{{ $typeDefaut }}',
        statutDefaut: '{{ old('statut', $contact->statut->value) }}',
        interlocuteurDefaut: '{{ $interlocuteurDefaut }}',
        dureeEssaiDefaut: '{{ old('duree_essai') }}',
     })">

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
        <input type="hidden" name="formulaire" value="compte-rendu">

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
