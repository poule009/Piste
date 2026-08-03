@props(['contact'])

{{--
    Carte d'un contact dans la liste (§9). Toute la carte est cliquable et mène à
    la fiche. Elle porte :
      - une barre colorée à gauche (priorité : relance en retard, du jour, statut) ;
      - le nom (Fraunces), une ligne meta (zone · téléphone ou repère de date) ;
      - éventuellement le motif de la relance ouverte, sinon la dernière note ;
      - UN SEUL badge (même règle de priorité). La logique vit dans
        Contact::badge(), pas ici : « un seul badge » est ainsi garanti en un point.
--}}
@php
    $badge = $contact->badge();

    $barre = match ($badge['barre']) {
        'rouge' => 'bg-rouge',
        'amber' => 'bg-amber',
        'vert' => 'bg-vert',
        default => 'bg-bord',
    };

    // Deuxième jeton de la ligne meta : le téléphone s'il existe, sinon la date de
    // la dernière activité, sinon la mention « pas de coordonnées » (contact créé
    // à distance, jamais rappelé). Reproduit la maquette.
    $dateActivite = $contact->derniereInteraction?->date_evenement?->format('d/m/Y');
    $second = $contact->telephone ?: ($dateActivite ?: 'pas de coordonnées');
    $meta = trim(($contact->zone ? $contact->zone.' · ' : '').$second);

    // Ligne de contexte : le motif de la relance ouverte prime sur la dernière note.
    $note = $contact->tacheOuverteUrgente?->libelle ?: $contact->derniereInteraction?->note;
@endphp

{{-- `data-contact` n'est lu que par le maître-détail de la Phase 12, qui charge
     la fiche dans le panneau de droite au lieu de quitter la liste. Partout
     ailleurs — sur téléphone, et dans les autres listes qui rendent cette carte
     — l'attribut est inerte et le lien navigue comme avant. --}}
<a href="{{ route('contacts.show', $contact) }}" data-contact="{{ $contact->id }}"
   class="relative mb-2.5 flex items-start justify-between gap-3 overflow-hidden rounded-md border border-bord bg-white px-[18px] py-4 text-navy">
    <span class="absolute inset-y-0 left-0 w-[5px] {{ $barre }}" aria-hidden="true"></span>

    <div class="min-w-0">
        <h4 class="font-title text-[19px] font-bold leading-tight">{{ $contact->nom }}</h4>
        <p class="mt-[5px] font-mono text-sm text-taupe-clair">{{ $meta }}</p>
        @if (filled($note))
            <p class="mt-[7px] text-sm leading-snug text-taupe">{{ $note }}</p>
        @endif
    </div>

    <x-badge :ton="$badge['ton']" :style="$badge['style']">{{ $badge['texte'] }}</x-badge>
</a>
