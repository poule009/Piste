{{--
    Fil d'historique (§9), réutilisé par la fiche (5 dernières lignes, collection)
    et par l'écran d'historique complet (paginé, défilement infini). Chaque ligne :
    date d'événement (mono), type en gras, note. Le tri est toujours par
    date_evenement, jamais created_at.

    $actions (fiche et historique) ajoute le menu de correction par ligne (§3.10) :
    « Modifier » tant que la ligne est dans le délai de 48 h et que l'utilisateur en
    est l'auteur (ou responsable) ; sinon « Ajouter une correction », qui ouvre un
    compte-rendu neuf sans toucher à l'originale. Le calcul reste sans requête
    (created_at déjà chargé) : aucun N+1.

    $paginable (défini uniquement par l'historique complet) déclenche la sentinelle
    de défilement infini ; la fiche passe une simple collection.
--}}
@foreach ($interactions as $interaction)
    <div class="mb-[18px] flex items-start justify-between gap-2 last:mb-0">
        <div class="min-w-0">
            <p class="mb-[3px] font-mono text-[13px] text-taupe-clair">
                {{ $interaction->date_evenement->format('d/m/Y') }} · {{ $interaction->date_evenement->format('H:i') }}
            </p>
            <p class="text-[15px] leading-snug">
                <b class="font-semibold">{{ $interaction->type->libelle() }}</b>@if (filled($interaction->note)) — {{ $interaction->note }}@endif
            </p>

            {{-- Ligne reprise d'une fiche absorbée par une fusion (Phase 8 §2.6).
                 « Conservé, jamais mélangé silencieusement » : l'origine est dite,
                 sinon cette visite semblerait avoir eu lieu sur cette fiche-ci —
                 ce qui est faux, et invérifiable une fois la mention perdue. --}}
            @if ($interaction->provientDUneFusion())
                <p class="mt-1 text-[13px] italic text-taupe-clair">
                    Fusionné depuis {{ $interaction->fusionneDepuis?->nom ?? 'une fiche supprimée' }}
                </p>
            @endif
        </div>

        @if ($actions ?? false)
            @php
                $peutModifier = $interaction->estModifiable()
                    && ($interaction->utilisateur_id === auth()->id() || auth()->user()->estResponsable());
            @endphp
            <div x-data="{ menu: false }" class="relative shrink-0">
                <button type="button" x-on:click="menu = !menu"
                        class="flex min-h-tactile w-9 items-start justify-center text-xl leading-none text-taupe-clair"
                        aria-label="Actions sur cette ligne">&#8943;</button>
                <div x-show="menu" x-cloak x-on:click.outside="menu = false"
                     class="absolute right-0 top-10 z-10 w-64 overflow-hidden rounded-lg border border-bord bg-white shadow-[0_12px_32px_rgba(28,43,58,.16)]">
                    @if ($peutModifier)
                        <a href="{{ route('interactions.edit', $interaction) }}"
                           class="flex min-h-tactile items-center px-5 py-3 text-base text-navy">Modifier</a>
                    @else
                        <a href="{{ route('interactions.correction', $interaction) }}"
                           class="flex min-h-tactile items-center px-5 py-3 text-base text-navy">Ajouter une correction</a>
                        <p class="border-t border-sep px-5 py-2.5 text-[13px] text-taupe-clair">Modifier — indisponible après 48 h</p>
                    @endif
                </div>
            </div>
        @endif
    </div>
@endforeach

@if (($paginable ?? false) && $interactions->hasMorePages())
    <div data-sentinelle data-url="{{ $interactions->nextPageUrl().'&fragment=liste' }}" class="h-8"></div>
@endif
