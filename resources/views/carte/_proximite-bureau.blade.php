{{--
    ===================================================================
     LA LISTE PAR PROXIMITÉ, EN PERMANENCE À DROITE (Phase 12 §2.6)
    ===================================================================

    Au-dessus de 900px, « Autour de moi » cesse d'être un écran à part : la
    carte a la place de porter les deux à la fois. Plus de bouton « Liste » —
    il n'y a plus rien à ouvrir.

    ELLE EST REMPLIE PAR LES MÊMES DONNÉES QUE LES MARQUEURS, celles de
    `carte.donnees` : un seul chargement, une seule vérité sur ce qui est
    affiché. Un rendu serveur ferait payer à chaque téléphone une liste qu'il
    n'affichera jamais, et surtout ne pourrait pas la trier — l'ordre est celui
    de l'éloignement, et la position n'est connue que du navigateur (Phase 7
    §4.6). D'où un `x-for` : le JS envoie des libellés et des tons, l'habillage
    reste ici, comme pour [[carte-info]].

    Sans position, la liste reste rendue en ordre alphabétique et sans distance
    — exactement la règle de la Phase 7 (§4.4) : une liste ordonnée autrement
    vaut mieux qu'un écran vide, mais on n'invente aucun nombre.

    LA LIAISON DANS LES DEUX SENS : cliquer une ligne accentue le marqueur et
    l'amène sous les yeux ; cliquer un marqueur met la ligne en évidence ici.
    Les deux actions — « Y aller », « Ouvrir la fiche » — apparaissent sous la
    ligne choisie, là où elles étaient dans la carte-info du téléphone.
--}}
<aside class="hidden w-[300px] shrink-0 flex-col overflow-y-auto border-l border-sep bg-white bureau:flex"
       aria-label="Autour de vous">

    <p class="sticky top-0 z-10 border-b border-sep bg-white px-4 py-3 text-[13px] font-semibold uppercase tracking-wide text-taupe">
        Autour de vous
    </p>

    {{-- Même état vide que sur téléphone (Phase 7 §7) : la carte reste là,
         sans marqueur, et la liste dit ce qui manque plutôt que de rester
         blanche. `marqueurs === null` = les points n'ont pas encore répondu. --}}
    <template x-if="marqueurs === 0">
        <p class="px-4 py-5 text-sm leading-relaxed text-taupe">
            Aucun résultat pour ce filtre.
            <a href="{{ route('carte') }}" class="font-semibold text-navy underline">Tout afficher</a>
        </p>
    </template>

    <template x-for="c in liste" :key="c.id">
        <div class="border-b border-sep" :class="selection === c.id ? 'bg-amber-doux' : ''">
            <button type="button"
                    x-on:click="selection = c.id; $dispatch('carte-choisir', { id: c.id })"
                    x-on:mouseenter="$dispatch('carte-survol', { id: c.id })"
                    x-on:mouseleave="$dispatch('carte-survol', { id: selection })"
                    class="flex min-h-tactile w-full items-center gap-2.5 px-4 py-2.5 text-left">
                {{-- Même couleur que le marqueur du même contact : la carte et
                     la liste sont deux vues d'une seule chose. --}}
                <span class="h-2.5 w-2.5 shrink-0 rounded-full" aria-hidden="true"
                      :class="{
                          'bg-rouge': c.ton === 'rouge',
                          'bg-amber': c.ton === 'amber',
                          'bg-vert': c.ton === 'vert',
                          'bg-creme-fonce': c.ton === 'mort',
                          'bg-taupe-clair': ['rouge', 'amber', 'vert', 'mort'].indexOf(c.ton) === -1,
                      }"></span>

                <span class="min-w-0 flex-1">
                    <span class="block truncate font-title text-[15px] font-bold leading-tight" x-text="c.nom"></span>
                    <span class="mt-px block truncate text-[12px] text-taupe-clair" x-text="c.zone"></span>
                </span>

                <span x-show="c.distance" class="shrink-0 whitespace-nowrap font-mono text-[13px] font-medium"
                      x-text="c.distance"></span>
            </button>

            <div x-show="selection === c.id" x-cloak class="flex gap-2 px-4 pb-3">
                {{-- « Y aller » délègue la navigation (Phase 7 §4.5) : Piste
                     passe la destination, il ne guide pas. --}}
                <a x-show="c.itineraire" :href="c.itineraire" target="_blank" rel="noopener"
                   class="flex min-h-[38px] flex-1 items-center justify-center gap-1.5 rounded-md bg-navy px-2 text-[13px] font-semibold text-white">
                    <x-icone-carte name="itineraire" class="h-4 w-4" />
                    Y aller
                </a>
                <a :href="c.fiche"
                   class="flex min-h-[38px] flex-1 items-center justify-center rounded-md border border-bord bg-white px-2 text-[13px] font-semibold text-navy">
                    Ouvrir la fiche
                </a>
            </div>
        </div>
    </template>
</aside>
