@props([
    // Nom de la variable Alpine qui porte la pharmacie choisie (null = fermé).
    'etat' => 'choix',
])

{{--
    La CARTE-INFO (maquette 2, §4.3).

    Ce qu'elle porte, et rien de plus : le nom, la zone, les badges, la distance,
    la dernière ligne d'historique, et deux actions. Elle sert à DÉCIDER vite —
    « j'y vais ou je continue ? » — pas à tout lire. Ni historique complet, ni
    interlocuteurs, ni téléphone : tout cela est à un tap, sur la fiche.

    Elle est remplie par l'évènement `carte-info` qu'émet le JS de la carte au tap
    sur un marqueur ; taper à côté la referme. Le JS ne fabrique aucun HTML : il
    envoie des libellés et des tons, l'habillage vit ici.

    Les classes de badge reprennent celles de [[badge]] plutôt que d'appeler le
    composant : son style se calcule en PHP, à partir de données qui n'existent
    ici qu'au moment du tap. Les deux tables doivent donc bouger ensemble — c'est
    le prix d'un panneau rempli côté client.

    ⚠ ELLE N'EXISTE PAS AU-DESSUS DE 900px (Phase 12 §2.6) : la liste par
    proximité y est affichée en permanence à droite, et elle porte déjà le nom,
    la distance et les deux actions. Une carte-info flottante par-dessus ne
    ferait que recouvrir la carte pour redire ce qui est déjà lisible à côté.
    C'est l'appelant qui la masque au seuil, par une classe.
--}}
@php
    $baseBadge = 'inline-block shrink-0 whitespace-nowrap rounded-full px-3 py-1.5 text-[13px] font-semibold';
@endphp

<div x-show="{{ $etat }}" x-cloak x-transition
     {{ $attributes->merge(['class' => 'absolute inset-x-3 bottom-3 z-10 rounded-lg border border-bord bg-white p-4 shadow-[0_8px_28px_rgba(28,43,58,.28)]']) }}
     role="dialog" aria-label="Contact choisi">
    <template x-if="{{ $etat }}">
        <div>
            <div class="flex items-start justify-between gap-2.5">
                <div class="min-w-0">
                    <h3 class="font-title text-xl font-bold leading-tight" x-text="{{ $etat }}.nom"></h3>
                    <p class="mt-[3px] font-mono text-[13px] text-taupe" x-text="{{ $etat }}.zone"></p>
                </div>

                {{-- La distance n'apparaît QUE si la position est connue (§4.4).
                     Sans elle, pas de nombre inventé : le bandeau du bas explique
                     déjà pourquoi il n'y en a pas. --}}
                <span x-show="{{ $etat }}.distance" class="shrink-0 font-mono text-[15px] font-medium text-navy"
                      x-text="{{ $etat }}.distance"></span>
            </div>

            <div class="mt-2.5 flex flex-wrap gap-1.5">
                <span x-show="{{ $etat }}.relance" x-text="{{ $etat }}.relance"
                      class="{{ $baseBadge }} text-white"
                      :class="{{ $etat }}.relanceTon === 'rouge' ? 'bg-rouge' : 'bg-amber'"></span>

                <span x-text="{{ $etat }}.statut" class="{{ $baseBadge }} border bg-white"
                      :class="{
                          'border-vert text-vert': {{ $etat }}.statutTon === 'vert',
                          'border-amber text-amber': {{ $etat }}.statutTon === 'amber',
                          'border-sep text-taupe-clair': {{ $etat }}.statutTon === 'mort',
                          'border-bord text-taupe': ['vert', 'amber', 'mort'].indexOf({{ $etat }}.statutTon) === -1,
                      }"></span>
            </div>

            <p class="mt-2.5 text-sm leading-snug text-taupe"
               x-text="{{ $etat }}.derniere || 'Aucune interaction pour l\'instant.'"></p>

            <div class="mt-3.5 flex gap-2.5">
                {{-- « Y aller » délègue la navigation (§4.5) : Piste passe la
                     destination, il ne guide pas. Ouvert dans un onglet à part,
                     pour que revenir dans Piste ne demande pas de tout recharger.
                     Le lien n'existe pas sans coordonnées — mais un marqueur en a
                     forcément, d'où le x-show plutôt qu'un cas à part. --}}
                <a x-show="{{ $etat }}.itineraire" :href="{{ $etat }}.itineraire"
                   target="_blank" rel="noopener"
                   class="flex min-h-tactile flex-1 items-center justify-center gap-1.5 rounded-md bg-navy px-3 text-[15px] font-semibold text-white">
                    <x-icone-carte name="itineraire" class="h-[18px] w-[18px]" />
                    Y aller
                </a>

                <a :href="{{ $etat }}.fiche"
                   class="flex min-h-tactile flex-1 items-center justify-center rounded-md border border-bord bg-white px-3 text-[15px] font-semibold text-navy">
                    Ouvrir la fiche
                </a>
            </div>
        </div>
    </template>
</div>
