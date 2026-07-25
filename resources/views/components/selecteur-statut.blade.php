@props([
    'statuts',   // liste des cas StatutContact à proposer
])

{{--
    Les six statuts en grille (§3.2, §8). Un seul est sélectionné à la fois ; la
    sélection pilote aussi l'apparition de l'encart de durée d'essai, via la portée
    Alpine (`statut`, `estEssai`).

    Les tons de la maquette : « en essai » amber, « signé » vert, « pas intéressé »
    éteint — un seul amber PLEIN dans toute la phase reste l'encart d'essai, jamais
    un bouton d'action.
--}}
<div class="mb-[22px]">
    <p class="mb-2.5 text-[13px] font-semibold uppercase tracking-wide text-taupe">Où ça en est</p>
    <div class="grid grid-cols-2 gap-2">
        @foreach ($statuts as $statut)
            @php
                $actif = match ($statut->value) {
                    'en_essai' => 'border-amber bg-amber-doux font-semibold',
                    'signe' => 'border-vert bg-vert-doux font-semibold',
                    'pas_interesse' => 'border-taupe-clair bg-creme-fonce font-semibold',
                    default => 'border-2 border-navy bg-navy/[.06] font-semibold',
                };
            @endphp
            <label class="flex min-h-[52px] cursor-pointer items-center justify-center rounded-md border bg-white px-2 text-center text-[15px] font-medium"
                   x-bind:class="statut === '{{ $statut->value }}' ? '{{ $actif }}' : 'border-bord'">
                <input type="radio" name="statut" value="{{ $statut->value }}" class="sr-only" x-model="statut">
                {{ $statut->libelle() }}
            </label>
        @endforeach
    </div>
</div>
