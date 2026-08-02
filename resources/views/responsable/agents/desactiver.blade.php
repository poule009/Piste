@extends('layouts.pilotage')

@section('title', 'Désactiver ' . $membre->name)
@section('nav-actif', 'agents')

@section('content')
<div class="max-w-[720px]">
    <form method="POST" action="{{ route('responsable.agents.desactiver', $membre) }}">
        @csrf

        @if ($contacts->isEmpty())
            {{-- Le cas simple du §2.3 : aucune fiche active, la désactivation se
                 fait directement, sans étape intermédiaire. --}}
            <x-panneau-pilotage class="mb-4">
                <p class="text-[15px] leading-relaxed">
                    <b>{{ $membre->name }}</b> ne suit aucune fiche active. Son compte peut être
                    fermé immédiatement.
                </p>
                <p class="mt-3 text-sm text-taupe">
                    Son historique reste intact et signé de son nom : les comptes-rendus qu'il a
                    écrits ne changent pas d'auteur.
                </p>
            </x-panneau-pilotage>
        @else
            <x-alerte variante="erreur" titre="Ces fiches doivent trouver preneur" class="mb-4">
                {{ $contacts->count() }} {{ \Illuminate\Support\Str::plural('fiche', $contacts->count()) }}
                {{ $contacts->count() > 1 ? 'appartiennent' : 'appartient' }} à {{ $membre->name }}.
                La désactivation ne se fera qu'une fois chacune confiée à quelqu'un — aucune fiche
                ne doit rester sans propriétaire actif.
            </x-alerte>

            @error('repartition')
                <x-alerte variante="erreur" class="mb-4">{{ $message }}</x-alerte>
            @enderror

            @if ($destinataires->isEmpty())
                {{-- Impasse honnête : sans personne à qui confier les fiches, la
                     désactivation est impossible. Le dire vaut mieux qu'un
                     formulaire qui refusera à l'envoi. --}}
                <x-alerte variante="erreur" titre="Personne à qui confier ces fiches" class="mb-4">
                    Cette entreprise n'a aucun autre compte actif. Ajoutez d'abord un agent,
                    puis revenez fermer celui-ci.
                </x-alerte>
            @else
                {{-- Le choix global, celui du cas courant : tout à une personne. --}}
                <x-panneau-pilotage titre="Confier toutes ces fiches à" class="mb-4">
                    <select name="proprietaire_id"
                            class="h-11 w-full max-w-[320px] rounded-md border border-bord bg-white px-3 text-[15px]
                                   outline-none focus:outline-2 focus:-outline-offset-2 focus:outline-navy">
                        <option value="">— Choisir une personne —</option>
                        @foreach ($destinataires as $destinataire)
                            <option value="{{ $destinataire->id }}" @selected(old('proprietaire_id') == $destinataire->id)>
                                {{ $destinataire->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('proprietaire_id')
                        <p class="mt-2 text-sm font-medium text-rouge">{{ $message }}</p>
                    @enderror

                    <p class="mt-3 text-sm text-taupe">
                        Les relances ouvertes suivent chaque fiche : elles apparaîtront dans
                        « Ma journée » du nouveau propriétaire. L'historique, lui, garde son
                        auteur d'origine.
                    </p>
                </x-panneau-pilotage>

                {{-- La répartition fiche par fiche, dépliée à la demande : le §2.3
                     l'autorise, mais c'est le cas rare. La proposer d'emblée sur
                     quarante lignes ferait passer le geste courant — tout à une
                     personne — pour le geste compliqué. --}}
                <div x-data="{ detail: {{ $errors->has('repartition') ? 'true' : 'false' }} }" class="mb-4">
                    <button type="button" x-on:click="detail = !detail"
                            class="mb-3 flex min-h-tactile items-center text-[15px] font-semibold text-navy underline">
                        <span x-show="!detail">Répartir fiche par fiche</span>
                        <span x-show="detail" x-cloak>Masquer la répartition détaillée</span>
                    </button>

                    <x-panneau-pilotage x-show="detail" x-cloak :corps="false">
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[520px] border-collapse">
                                <thead>
                                    <tr class="text-left text-[11.5px] uppercase tracking-wide text-taupe">
                                        <th class="border-b border-sep px-3 pb-2.5 pl-5 pt-4 font-semibold">Fiche</th>
                                        <th class="border-b border-sep px-3 pb-2.5 pt-4 font-semibold">Statut</th>
                                        <th class="border-b border-sep px-3 pb-2.5 pr-5 pt-4 font-semibold">Revient à</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($contacts as $contact)
                                        <tr>
                                            <td class="border-b border-sep px-3 py-3 pl-5">
                                                <span class="block text-sm font-semibold">{{ $contact->nom }}</span>
                                                @if ($contact->zone)
                                                    <span class="block text-xs text-taupe-clair">{{ $contact->zone }}</span>
                                                @endif
                                            </td>
                                            <td class="border-b border-sep px-3 py-3 text-sm">{{ $contact->statut->libelle() }}</td>
                                            <td class="border-b border-sep px-3 py-3 pr-5">
                                                <select name="repartition[{{ $contact->id }}]"
                                                        class="h-10 w-full max-w-[220px] rounded-md border border-bord bg-white px-2 text-sm
                                                               outline-none focus:outline-2 focus:-outline-offset-2 focus:outline-navy">
                                                    <option value="">Comme ci-dessus</option>
                                                    @foreach ($destinataires as $destinataire)
                                                        <option value="{{ $destinataire->id }}"
                                                                @selected(old('repartition.'.$contact->id) == $destinataire->id)>
                                                            {{ $destinataire->name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </x-panneau-pilotage>
                </div>
            @endif
        @endif

        {{-- Les modèles d'email personnels ne sont NI réassignés NI transférés
             (§2.3, §8) : ils appartiennent à la personne, pas aux fiches. Le dire
             ici évite qu'on cherche plus tard où ils sont passés. --}}
        <p class="mb-5 text-sm leading-relaxed text-taupe">
            Ses modèles d'email personnels ne sont pas transférés : ils lui appartiennent et
            deviennent simplement inaccessibles avec son compte.
        </p>

        <div class="flex flex-wrap gap-3">
            @if ($contacts->isEmpty() || $destinataires->isNotEmpty())
                <button type="submit"
                        class="flex h-14 items-center justify-center rounded-md bg-rouge px-6 text-base font-semibold text-white">
                    {{ $contacts->isEmpty() ? 'Désactiver le compte' : 'Réassigner et désactiver' }}
                </button>
            @endif
            <x-bouton variante="secondaire" :href="route('responsable.agents.index')" class="!w-auto !px-6">Annuler</x-bouton>
        </div>
    </form>
</div>
@endsection
