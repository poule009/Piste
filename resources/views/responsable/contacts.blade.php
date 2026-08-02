@extends('layouts.pilotage')

@section('title', \Illuminate\Support\Str::ucfirst($motCibles))
@section('nav-actif', 'contacts')

@section('sous-titre')
    <span class="font-mono">{{ $contacts->total() }}</span> {{ $motCibles }} · toute l'équipe
@endsection

@section('content')
{{--
    La vue GLOBALE de l'équipe (§0.1) : elle sert la réassignation par lot, pas
    la prospection. La liste avec laquelle le responsable travaille SES fiches
    reste /contacts, dans le mode terrain, avec sa recherche et son bouton « + ».
    Ici : qui possède quoi, et comment le redistribuer.
--}}
{{-- `coches` porte des CHAÎNES : c'est ce que rend la valeur d'une case cochée,
     et x-model compare à l'identique. Des entiers ici et la case « tout
     sélectionner » ne surlignerait aucune ligne. --}}
<div x-data="{
        coches: [],
        tous: @js($contacts->pluck('id')->map(fn ($id) => (string) $id)->all()),
        get nombre() { return this.coches.length },
     }">

    @if (session('status') === 'lot-reassigne')
        <x-alerte variante="succes" class="mb-4">
            {{ session('lot_nombre') }} {{ \Illuminate\Support\Str::plural('fiche', session('lot_nombre')) }}
            {{ session('lot_nombre') > 1 ? 'confiées' : 'confiée' }} à {{ session('reassigne_vers') }}.
            Les relances ouvertes ont suivi.
        </x-alerte>
    @endif

    @error('contacts')
        <x-alerte variante="erreur" class="mb-4">{{ $message }}</x-alerte>
    @enderror
    @error('proprietaire_id')
        <x-alerte variante="erreur" class="mb-4">{{ $message }}</x-alerte>
    @enderror

    {{-- Filtres : par agent (la question centrale de cet écran) et par statut. --}}
    <form method="GET" action="{{ route('responsable.contacts') }}" class="mb-4 flex flex-wrap items-end gap-3">
        <label class="text-sm">
            <span class="mb-1.5 block font-semibold">Propriétaire</span>
            <select name="agent" class="h-11 w-[220px] rounded-md border border-bord bg-white px-3 text-[15px]">
                <option value="">Tous</option>
                @foreach ($agents as $agent)
                    <option value="{{ $agent->id }}" @selected($agentId === $agent->id)>{{ $agent->name }}</option>
                @endforeach
            </select>
        </label>

        <label class="text-sm">
            <span class="mb-1.5 block font-semibold">Statut</span>
            <select name="statut" class="h-11 w-[200px] rounded-md border border-bord bg-white px-3 text-[15px]">
                <option value="">Tous</option>
                @foreach (\App\Enums\StatutContact::cases() as $cas)
                    <option value="{{ $cas->value }}" @selected($statut === $cas)>{{ $cas->libelle() }}</option>
                @endforeach
            </select>
        </label>

        <button type="submit" class="flex h-11 items-center rounded-md border border-bord bg-white px-4 text-[15px] font-semibold">
            Filtrer
        </button>
    </form>

    <form method="POST" action="{{ route('contacts.reassigner-lot') }}">
        @csrf

        {{-- La barre d'action n'apparaît QUE quand une sélection existe : une
             barre permanente proposant « réassigner 0 fiche » est du bruit. --}}
        <div x-show="nombre > 0" x-cloak
             class="mb-3.5 flex flex-wrap items-center justify-between gap-3 rounded-md bg-navy px-4 py-3 text-white">
            <span class="text-sm">
                <b class="font-mono" x-text="nombre"></b>
                <span x-text="nombre > 1 ? 'fiches sélectionnées' : 'fiche sélectionnée'"></span>
            </span>

            <div class="flex flex-wrap items-center gap-2">
                <select name="proprietaire_id" class="h-10 rounded-md border-0 bg-white px-3 text-sm text-navy">
                    <option value="">— Confier à —</option>
                    @foreach ($agents as $agent)
                        <option value="{{ $agent->id }}">{{ $agent->name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="flex h-10 items-center rounded-md bg-amber px-4 text-sm font-semibold text-white">
                    Réassigner
                </button>
            </div>
        </div>

        <x-panneau-pilotage :corps="false">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] border-collapse">
                    <thead>
                        <tr class="text-left text-[11.5px] uppercase tracking-wide text-taupe">
                            <th class="w-10 border-b border-sep px-3 pb-2.5 pl-5 pt-4">
                                <input type="checkbox" class="h-[17px] w-[17px] accent-navy"
                                       x-bind:checked="nombre === tous.length && nombre > 0"
                                       x-on:change="coches = $event.target.checked ? [...tous] : []"
                                       aria-label="Tout sélectionner">
                            </th>
                            <th class="border-b border-sep px-3 pb-2.5 pt-4 font-semibold">Nom</th>
                            <th class="border-b border-sep px-3 pb-2.5 pt-4 font-semibold">Zone</th>
                            <th class="border-b border-sep px-3 pb-2.5 pt-4 font-semibold">Propriétaire</th>
                            <th class="border-b border-sep px-3 pb-2.5 pr-5 pt-4 font-semibold">Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($contacts as $contact)
                            <tr :class="coches.includes('{{ $contact->id }}') ? 'bg-amber-doux' : ''">
                                <td class="border-b border-sep px-3 py-3 pl-5">
                                    <input type="checkbox" name="contacts[]" value="{{ $contact->id }}"
                                           x-model="coches" class="h-[17px] w-[17px] accent-navy"
                                           aria-label="Sélectionner {{ $contact->nom }}">
                                </td>
                                <td class="border-b border-sep px-3 py-3">
                                    <a href="{{ route('contacts.show', $contact) }}"
                                       class="text-sm font-semibold text-navy underline-offset-2 hover:underline">
                                        {{ $contact->nom }}
                                    </a>
                                </td>
                                <td class="border-b border-sep px-3 py-3 text-sm text-taupe">{{ $contact->zone ?: '—' }}</td>
                                <td class="border-b border-sep px-3 py-3 text-sm">{{ $contact->utilisateur?->name ?? '—' }}</td>
                                <td class="border-b border-sep px-3 py-3 pr-5">
                                    @php $badge = $contact->badgeStatut(); @endphp
                                    <x-badge :ton="$badge['ton']">{{ $badge['texte'] }}</x-badge>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-8 text-center text-[15px] text-taupe">
                                    Aucune fiche ne correspond à ce filtre.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-panneau-pilotage>
    </form>

    <div class="mt-4">{{ $contacts->links() }}</div>
</div>
@endsection
