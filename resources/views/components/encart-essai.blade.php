@props([
    'durees',   // liste des cas DureeEssai
])

{{--
    Encart de durée d'essai (§3.3). Apparaît sous la grille de statut quand « En
    essai » est choisi. La durée ne sert qu'à calculer l'échéance de la relance
    « Fin d'essai » côté serveur — aucun compteur de jours, aucune date de fin
    stockée.

    C'est le SEUL amber plein de l'écran, jamais un bouton d'action (§9). La
    condition est écrite en clair (et non via un getter) pour rester réactive
    quand cet état est agrégé par spread dans le x-data de la création de contact.
--}}
<div x-show="statut === 'en_essai'" x-cloak
     class="mt-3 rounded-md border border-amber/40 bg-amber-doux p-4">
    <p class="mb-3 text-[15px] font-semibold text-[#7a4a10]">Le test dure combien de temps ?</p>

    <div class="flex flex-wrap gap-2">
        @foreach ($durees as $duree)
            <label class="inline-flex min-h-tactile cursor-pointer items-center rounded-full border px-4 text-[15px]"
                   x-bind:class="dureeEssai === '{{ $duree->value }}' ? 'border-amber bg-amber font-semibold text-white' : 'border-amber/50 bg-white text-[#7a4a10]'">
                <input type="radio" name="duree_essai" value="{{ $duree->value }}" class="sr-only" x-model="dureeEssai">
                {{ $duree->libelle() }}
            </label>
        @endforeach
    </div>

    <p class="mt-3 text-[13px] leading-snug text-[#7a4a10]">
        Une relance « Fin d'essai — faire le point » sera créée à l'échéance choisie.
        Vous la retrouverez dans Ma journée.
    </p>

    @error('duree_essai')
        <p class="mt-2 text-sm font-medium text-rouge" role="alert">{{ $message }}</p>
    @enderror
</div>
