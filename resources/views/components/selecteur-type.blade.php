@props([
    'mixte' => false,   // le sélecteur n'est montré qu'en mode mixte (§3.4)
])

{{--
    Sélecteur visite/appel (§3.4). Un sélecteur qui n'a qu'une réponse possible
    n'est pas affiché : en mode terrain (visite forcée) ou téléphone (appel forcé),
    seul un champ caché transmet le type — que le serveur re-force de toute façon.

    Suppose une portée Alpine fournissant `type` et `typeTouche`.
--}}
@if ($mixte)
    <div class="mb-[22px]">
        <p class="mb-2.5 text-[13px] font-semibold uppercase tracking-wide text-taupe">Ce que j'ai fait</p>
        <div class="flex gap-2">
            @foreach (['visite' => 'Visite', 'appel' => 'Appel'] as $valeur => $libelle)
                <label class="flex min-h-[56px] flex-1 cursor-pointer items-center justify-center gap-2 rounded-md border bg-white text-base font-semibold"
                       x-bind:class="type === '{{ $valeur }}' ? 'border-2 border-navy bg-navy/5' : 'border-bord'">
                    <input type="radio" name="type" value="{{ $valeur }}" class="sr-only"
                           x-model="type" x-on:change="typeTouche = true">
                    {{ $libelle }}
                </label>
            @endforeach
        </div>
    </div>
@else
    {{-- Type forcé : transmis sans être affiché. --}}
    <input type="hidden" name="type" x-bind:value="type">
@endif
