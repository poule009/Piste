{{--
    Le formulaire ZONE & STATUT de la carte (Phase 7 §4.8).

    Rendu deux fois par l'écran, dans deux contenants qui se relaient par CSS :
    le tiroir qui monte du bas sur téléphone, le menu ancré sous son bouton
    au-dessus de 900px (Phase 12 §2.6, même règle que la liste de contacts).
    Mêmes options, même formulaire GET, aucune sauvegarde d'une visite à
    l'autre.

    Variables attendues : $zone, $zones, $statut. `dense` réduit les cibles pour
    le menu desktop (le tactile garde ses 48px).
--}}
@php
    $dense = $dense ?? false;
    $option = $dense
        ? 'inline-flex min-h-[34px] cursor-pointer items-center rounded-full border border-bord bg-white px-3 text-[13px]'
        : 'inline-flex min-h-tactile cursor-pointer items-center rounded-full border border-bord bg-white px-4 text-[15px]';
    $option .= ' has-[:checked]:border-navy has-[:checked]:bg-navy has-[:checked]:font-semibold has-[:checked]:text-white';
@endphp

<form method="GET" action="{{ route('carte') }}">
    <div class="{{ $dense ? 'mb-3.5' : 'mb-5' }}">
        <p class="mb-2.5 text-[13px] font-semibold uppercase tracking-wide text-taupe">Zone</p>
        <div class="flex flex-wrap gap-2">
            <label class="{{ $option }}">
                <input type="radio" name="zone" value="" class="sr-only" @checked($zone === null)>
                Toutes
            </label>
            @foreach ($zones as $valeur)
                <label class="{{ $option }}">
                    <input type="radio" name="zone" value="{{ $valeur }}" class="sr-only" @checked($zone === $valeur)>
                    {{ $valeur }}
                </label>
            @endforeach
        </div>
    </div>

    <div class="{{ $dense ? 'mb-4' : 'mb-6' }}">
        <p class="mb-2.5 text-[13px] font-semibold uppercase tracking-wide text-taupe">Statut</p>
        <div class="flex flex-wrap gap-2">
            <label class="{{ $option }}">
                <input type="radio" name="statut" value="" class="sr-only" @checked($statut === null)>
                Tous
            </label>
            @foreach (\App\Enums\StatutContact::cases() as $cas)
                <label class="{{ $option }}">
                    <input type="radio" name="statut" value="{{ $cas->value }}" class="sr-only"
                           @checked($statut === $cas)>
                    {{ $cas->libelle() }}
                </label>
            @endforeach
        </div>
    </div>

    @if ($dense)
        <button type="submit"
                class="flex h-11 w-full items-center justify-center rounded-md bg-navy px-4 text-[15px] font-semibold text-white">
            Appliquer
        </button>
    @else
        <x-bouton type="submit">Appliquer</x-bouton>
    @endif
</form>
