{{--
    Le formulaire FILTRE & TRI de la liste de contacts (Phase 3 §9).

    Rendu deux fois par l'écran, dans deux contenants qui se relaient par CSS :
    le tiroir qui monte du bas sur téléphone, le menu ancré sous son bouton
    au-dessus de 900px (Phase 12 §2.4). Mêmes options, même formulaire GET,
    même absence de mémoire d'une visite à l'autre — d'où ce partiel plutôt que
    deux listes d'options qui finiraient par se répondre différemment.

    Variables attendues : $optionsStatut, $triLibelles, $statut, $tri, $terme.
    `dense` réduit les cibles pour le menu desktop (le tactile garde ses 48px).
--}}
@php
    $dense = $dense ?? false;
    $option = $dense
        ? 'inline-flex min-h-[34px] cursor-pointer items-center rounded-full border border-bord bg-white px-3 text-[13px]'
        : 'inline-flex min-h-tactile cursor-pointer items-center rounded-full border border-bord bg-white px-4 text-[15px]';
    $option .= ' has-[:checked]:border-navy has-[:checked]:bg-navy has-[:checked]:font-semibold has-[:checked]:text-white';
@endphp

<form method="GET" action="{{ route('contacts.index') }}">
    <input type="hidden" name="q" value="{{ $terme }}">

    <div class="{{ $dense ? 'mb-3.5' : 'mb-5' }}">
        <p class="mb-2.5 text-[13px] font-semibold uppercase tracking-wide text-taupe">Statut</p>
        <div class="flex flex-wrap gap-2">
            @foreach ($optionsStatut as $valeur => $libelle)
                <label class="{{ $option }}">
                    <input type="radio" name="statut" value="{{ $valeur }}" class="sr-only"
                           @checked(($statut?->value ?? '') === $valeur)>
                    {{ $libelle }}
                </label>
            @endforeach
        </div>
    </div>

    <div class="{{ $dense ? 'mb-4' : 'mb-6' }}">
        <p class="mb-2.5 text-[13px] font-semibold uppercase tracking-wide text-taupe">Trier par</p>
        <div class="flex flex-wrap gap-2">
            @foreach ($triLibelles as $valeur => $libelle)
                <label class="{{ $option }}">
                    <input type="radio" name="tri" value="{{ $valeur }}" class="sr-only" @checked($tri === $valeur)>
                    {{ $libelle }}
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
