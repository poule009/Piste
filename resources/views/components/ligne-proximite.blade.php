@props([
    'contact',
    'rang' => null,      // position dans le classement (null = pas de tri par distance)
    'metres' => null,    // distance à vol d'oiseau, ou null sans position
])

{{--
    Une pharmacie dans « Autour de moi » (maquette 4).

    Volontairement plus MAIGRE que [[carte-contact]] : ici on parcourt une liste
    pour choisir où aller ensuite, pas pour se souvenir de ce qui s'est dit. D'où
    un rang, une pastille de statut, le nom, la zone, la distance — et rien
    d'autre. Le motif de la relance et la dernière note vivent sur la fiche, à un
    tap.

    Le rang et la distance disparaissent ensemble : sans position, il n'y a ni
    classement ni distance à afficher (§4.4), et la liste retombe sur l'ordre
    alphabétique. Numéroter un ordre alphabétique laisserait croire à un tri par
    éloignement qui n'a pas eu lieu.
--}}
@php
    // Même couleur que le marqueur du même contact sur la carte : la liste et la
    // carte sont deux vues d'une seule chose, elles ne peuvent pas se contredire.
    $pastille = match ($contact->tonCarte()) {
        'rouge' => 'bg-rouge',
        'amber' => 'bg-amber',
        'vert' => 'bg-vert',
        'mort' => 'bg-creme-fonce',
        default => 'bg-taupe-clair',
    };
@endphp

<a href="{{ route('contacts.show', $contact) }}"
   class="mb-2 flex min-h-tactile items-center gap-3 rounded-md border border-bord bg-white px-3.5 py-3 text-navy">
    @if ($rang !== null)
        <span class="flex h-[26px] w-[26px] shrink-0 items-center justify-center rounded-full bg-creme-fonce font-mono text-[13px] font-semibold text-taupe"
              aria-hidden="true">{{ $rang }}</span>
    @endif

    <span class="h-2.5 w-2.5 shrink-0 rounded-full {{ $pastille }}" aria-hidden="true"></span>

    <span class="min-w-0 flex-1">
        <span class="block truncate font-title text-[17px] font-bold leading-tight">{{ $contact->nom }}</span>
        @if ($contact->zone)
            <span class="mt-px block truncate text-[13px] text-taupe-clair">{{ $contact->zone }}</span>
        @endif
    </span>

    @if ($metres !== null)
        <span class="shrink-0 whitespace-nowrap font-mono text-[15px] font-medium">
            {{ \App\Services\DistanceVolDOiseau::lisible($metres) }}
        </span>
    @endif
</a>
