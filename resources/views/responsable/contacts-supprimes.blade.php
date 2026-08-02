@extends('layouts.pilotage')

@section('title', 'Contacts supprimés')
@section('nav-actif', 'supprimes')

@section('sous-titre')
    <span class="font-mono">{{ $contacts->count() }}</span>
    {{ \Illuminate\Support\Str::plural('fiche récupérable', $contacts->count()) }}, sans limite de temps
@endsection

@section('content')
    @if (session('status') === 'contact-restaure')
        <x-alerte variante="succes" class="mb-4">
            {{ session('restaure_nom') }} est de retour, chez {{ session('restaure_vers') }}.
            Son historique est intact.
        </x-alerte>
    @endif

    @error('proprietaire_id')
        <x-alerte variante="erreur" class="mb-4">{{ $message }}</x-alerte>
    @enderror

    @if ($contacts->isEmpty())
        <x-panneau-pilotage>
            <p class="py-4 text-center text-[15px] text-taupe">
                Aucune fiche supprimée. Ce qui est retiré de la prospection atterrit ici,
                et y reste indéfiniment.
            </p>
        </x-panneau-pilotage>
    @else
        <x-panneau-pilotage :corps="false">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] border-collapse">
                    <thead>
                        <tr class="text-left text-[11.5px] uppercase tracking-wide text-taupe">
                            <th class="border-b border-sep px-3 pb-2.5 pl-5 pt-4 font-semibold">Fiche</th>
                            <th class="border-b border-sep px-3 pb-2.5 pt-4 font-semibold">Ancien propriétaire</th>
                            <th class="border-b border-sep px-3 pb-2.5 pt-4 font-semibold">Supprimée le</th>
                            <th class="border-b border-sep px-3 pb-2.5 pr-5 pt-4 font-semibold">Restaurer chez</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($contacts as $contact)
                            @php
                                $ancien = $contact->utilisateur;
                                // Le pré-remplissage saute quand l'ancien propriétaire a quitté
                                // l'entreprise (§2.5) : il n'est plus dans la liste, et proposer
                                // son nom mènerait à un refus à l'envoi.
                                $preRempli = ($ancien !== null && $ancien->estActif()) ? $ancien->id : null;
                            @endphp
                            <tr>
                                <td class="border-b border-sep px-3 py-3.5 pl-5">
                                    <span class="block text-sm font-semibold">{{ $contact->nom }}</span>
                                    @if ($contact->zone)
                                        <span class="block text-xs text-taupe-clair">{{ $contact->zone }}</span>
                                    @endif
                                </td>
                                <td class="border-b border-sep px-3 py-3.5 text-sm">
                                    {{ $ancien?->name ?? '—' }}
                                    @if ($ancien?->estDesactive())
                                        <span class="block text-xs text-rouge">compte désactivé</span>
                                    @endif
                                </td>
                                <td class="border-b border-sep px-3 py-3.5 font-mono text-sm text-taupe">
                                    {{ $contact->deleted_at->format('d/m/Y') }}
                                </td>
                                <td class="border-b border-sep px-3 py-3.5 pr-5">
                                    <form method="POST"
                                          action="{{ route('responsable.contacts-supprimes.restaurer', $contact->id) }}"
                                          class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        <select name="proprietaire_id"
                                                class="h-10 w-[190px] rounded-md border border-bord bg-white px-2 text-sm">
                                            <option value="">— Choisir —</option>
                                            @foreach ($destinataires as $destinataire)
                                                <option value="{{ $destinataire->id }}" @selected($preRempli === $destinataire->id)>
                                                    {{ $destinataire->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <button type="submit"
                                                class="flex h-10 items-center rounded-md bg-navy px-4 text-sm font-semibold text-white">
                                            Restaurer
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-panneau-pilotage>

        {{-- Dire l'absence de limite est utile : c'est contre-intuitif, la plupart
             des corbeilles se vident toutes seules (§2.5, §8). --}}
        <p class="mt-4 text-sm text-taupe">
            Aucune de ces fiches n'expire. Elles restent récupérables tant que personne ne les
            purge — et rien ne les purge aujourd'hui. Une fiche restaurée retrouve son
            historique complet : la suppression ne l'avait que masqué.
        </p>
    @endif
@endsection
