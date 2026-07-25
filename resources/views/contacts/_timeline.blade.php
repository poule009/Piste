{{--
    Fil d'historique (§9), réutilisé par la fiche (5 dernières lignes, collection)
    et par l'écran d'historique complet (paginé, défilement infini). Chaque ligne :
    date d'événement (mono), type en gras, note. Le tri est toujours par
    date_evenement, jamais created_at.

    $paginable (défini uniquement par l'historique complet) déclenche la
    sentinelle de défilement infini ; la fiche passe une simple collection.
--}}
@foreach ($interactions as $interaction)
    <div class="mb-[18px] last:mb-0">
        <p class="mb-[3px] font-mono text-[13px] text-taupe-clair">
            {{ $interaction->date_evenement->format('d/m/Y') }} · {{ $interaction->date_evenement->format('H:i') }}
        </p>
        <p class="text-[15px] leading-snug">
            <b class="font-semibold">{{ $interaction->type->libelle() }}</b>@if (filled($interaction->note)) — {{ $interaction->note }}@endif
        </p>
    </div>
@endforeach

@if (($paginable ?? false) && $interactions->hasMorePages())
    <div data-sentinelle data-url="{{ $interactions->nextPageUrl().'&fragment=liste' }}" class="h-8"></div>
@endif
