@props([
    'relance',            // App\Models\Tache, contact chargé en eager loading
    'ton' => 'rappel',    // retard | rdv | rappel — détermine la barre de gauche
])

@php
    $contact = $relance->contact;

    // Barre colorée de gauche : rouge en retard, ambre rendez-vous, neutre
    // rappel. L'ambre reste un FILET, jamais un aplat d'action — le seul amber
    // plein du produit est le « + » flottant, absent de cet écran (§10).
    $barre = match ($ton) {
        'retard' => 'bg-rouge',
        'rdv' => 'bg-amber',
        default => 'bg-bord',
    };

    // Charges utiles des deux panneaux, montées côté serveur : les URL signées
    // par les routes nommées ne transitent jamais par du JS bricolé.
    $pourFait = [
        'nom' => $contact->nom,
        'libelle' => $relance->libelle,
        'urlMot' => route('comptes-rendus.create', ['contact' => $contact, 'relance' => $relance]),
        'action' => route('taches.faite', $relance),
    ];

    $pourReport = [
        'nom' => $contact->nom,
        'reports' => $relance->reports,
        'action' => route('taches.reporter', $relance),
    ];
@endphp

{{--
    Une relance de Ma journée (§9). Le corps ouvre la fiche du contact ; le pied
    porte les deux seuls gestes possibles — faite, reportée.

    Les boutons ne connaissent pas l'état des panneaux : ils émettent un
    évènement que l'écran hôte intercepte. La carte reste ainsi utilisable
    partout où ces deux panneaux existent.
--}}
<div class="relative mb-2.5 overflow-hidden rounded-md border border-bord bg-white">
    <span class="absolute inset-y-0 left-0 w-[5px] {{ $barre }}" aria-hidden="true"></span>

    <a href="{{ route('contacts.show', $contact) }}" class="block px-4 py-3.5">
        @if ($relance->estRendezVous())
            <div class="flex items-baseline gap-2">
                <span class="shrink-0 font-mono text-[15px] font-medium">{{ $relance->heureCourte() }}</span>
                <span class="font-title text-lg font-bold leading-tight">{{ $contact->nom }}</span>
            </div>
        @else
            <p class="font-title text-lg font-bold leading-tight">{{ $contact->nom }}</p>
        @endif

        <p class="mt-0.5 text-sm text-taupe">{{ $relance->libelle }}</p>

        <div class="mt-1.5 flex flex-wrap items-center gap-x-2.5 gap-y-1.5 font-mono text-[13px] text-taupe-clair">
            @if ($ton === 'retard')
                @php $jours = $relance->joursDeRetard(); @endphp
                <span class="rounded-full bg-rouge px-2.5 py-[3px] text-xs font-semibold text-white">
                    {{ $jours }} {{ \Illuminate\Support\Str::plural('jour', $jours) }}
                </span>
            @endif

            @if ($contact->zone)
                <span>{{ $contact->zone }}</span>
            @endif

            {{-- Compteur de reports : information FACTUELLE, jamais un
                 avertissement (§3.3). Affiché seulement s'il dépasse zéro. --}}
            @if ($relance->reports > 0)
                <span class="inline-flex items-center gap-1 rounded-full bg-creme-fonce px-2.5 py-[3px] text-xs font-semibold text-taupe">
                    <x-icone-relance name="reporter" class="h-3.5 w-3.5" />
                    reportée {{ $relance->reports }}×
                </span>
            @endif
        </div>
    </a>

    <div class="flex border-t border-sep">
        <button type="button"
                x-on:click="$dispatch('relance-faite', {{ \Illuminate\Support\Js::from($pourFait) }})"
                class="flex min-h-tactile flex-1 items-center justify-center gap-1.5 text-[15px] font-semibold text-vert">
            <x-icone-relance name="fait" />
            Fait
        </button>

        <button type="button"
                x-on:click="$dispatch('relance-report', {{ \Illuminate\Support\Js::from($pourReport) }})"
                class="flex min-h-tactile flex-1 items-center justify-center gap-1.5 border-l border-sep text-[15px] font-semibold">
            <x-icone-relance name="reporter" />
            Reporter
        </button>
    </div>
</div>
