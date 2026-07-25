{{--
    Fragment de lignes de la liste, réutilisé par l'écran complet ET par le
    défilement infini (§5) : les pages suivantes ne renvoient que ce fragment,
    que le JS ajoute à la suite. La sentinelle porte l'URL de la page suivante.
--}}
@foreach ($contacts as $contact)
    <x-carte-contact :contact="$contact" />
@endforeach

@if ($contacts->hasMorePages())
    <div data-sentinelle data-url="{{ $contacts->nextPageUrl().'&fragment=liste' }}" class="h-8"></div>
@endif
