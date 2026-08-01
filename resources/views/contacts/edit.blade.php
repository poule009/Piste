@extends('layouts.invite')

@section('title', 'Modifier la fiche')

@section('content')
    <x-entete titre="Modifier la fiche" :retour="route('contacts.show', $contact)" petit />

    <div class="flex-1 px-6 py-6"
         x-data="editionContact({
            urlVerif: '{{ route('verification.doublon') }}',
            csrf: '{{ csrf_token() }}',
            contactId: {{ $contact->id }},
         })">

        <form method="POST" action="{{ route('contacts.update', $contact) }}">
            @csrf
            @method('PATCH')

            {{-- Mêmes libellés qu'à la création, et pour la même raison : le
                 tiret évite tout déterminant devant le mot configurable
                 (Phase 11 §2.4). --}}
            <x-champ name="nom" :label="'Nom — '.$motCible" :value="$contact->nom" />
            <x-champ name="zone" label="Zone" :value="$contact->zone" />

            <x-champ name="telephone" :label="'Téléphone — '.$motCible" type="tel" mono
                     inputmode="tel" :value="$contact->telephone"
                     x-on:blur="verifierTelephone($event.target.value)" />

            <div x-show="doublon && doublon.etat && doublon.etat !== 'aucun'" x-cloak class="mb-5 -mt-2">
                <x-alerte variante="erreur" titre="Numéro déjà enregistré">
                    <span x-text="doublon && doublon.etat === 'collegue'
                        ? 'Une autre personne de votre entreprise suit déjà ce numéro. Rapprochez-vous de votre responsable.'
                        : 'Ce numéro est déjà enregistré sur un autre de vos contacts.'"></span>
                </x-alerte>
            </div>

            <x-champ name="adresse" label="Adresse" :value="$contact->adresse" />

            <button type="submit" x-bind:disabled="bloque"
                    x-bind:class="bloque ? 'bg-creme-fonce text-taupe-clair cursor-not-allowed' : 'bg-navy text-white'"
                    class="flex h-14 w-full items-center justify-center rounded-md px-4 text-[17px] font-semibold">
                Enregistrer les modifications
            </button>
        </form>

        {{-- Position : affichage des coordonnées actuelles + reprise sur place. La
             reprise est une capture GPS qui soumet son propre formulaire (§9). --}}
        <div class="mt-8">
            <p class="mb-2 text-sm font-semibold">Position</p>

            @if ($contact->aDesCoordonnees())
                <div class="mb-2.5 flex items-center gap-2.5 rounded-md border border-vert/30 bg-vert-doux px-3.5 py-3 text-sm text-vert">
                    <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-current"></span>
                    <span class="font-mono">{{ $contact->latitude }}, {{ $contact->longitude }}</span>
                </div>
            @else
                <div class="mb-2.5 flex items-center gap-2.5 rounded-md border border-bord bg-creme-fonce px-3.5 py-3 text-sm text-taupe">
                    <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-current"></span>
                    <span>Aucune position enregistrée.</span>
                </div>
            @endif

            <div x-show="posEtat === 'attente'" x-cloak class="mb-2.5 text-sm text-taupe">Recherche de la position…</div>
            <div x-show="posEtat === 'absent'" x-cloak class="mb-2.5 text-sm text-rouge">Position indisponible pour l'instant.</div>

            <button type="button" x-on:click="reprendrePosition()"
                    class="flex h-14 w-full items-center justify-center rounded-md border border-bord bg-white px-4 text-base font-semibold text-navy">
                Reprendre la position ici
            </button>
            <p class="mt-2 text-sm text-taupe">
                À utiliser si la position enregistrée est décalée — une capture faite à l'intérieur peut être fausse de cent mètres.
            </p>

            {{-- Formulaire dédié, soumis par le JS une fois la position captée. --}}
            <form x-ref="formePosition" method="POST" action="{{ route('contacts.position', $contact) }}" class="hidden">
                @csrf
                @method('PATCH')
                <input type="hidden" name="latitude" x-bind:value="lat">
                <input type="hidden" name="longitude" x-bind:value="lng">
            </form>
        </div>

        {{-- Suppression : bouton destructif + confirmation nommant le contact et
             annonçant ce qui disparaît (§3.7). --}}
        <div class="mt-8">
            <button type="button" x-on:click="confirmer = true"
                    class="flex h-14 w-full items-center justify-center rounded-md border border-rouge bg-white px-4 text-base font-semibold text-rouge">
                Supprimer cette fiche
            </button>
        </div>

        <div x-show="confirmer" x-cloak x-on:click.self="confirmer = false"
             class="fixed inset-0 z-40 flex items-center bg-navy/45 p-6">
            <div class="w-full rounded-lg bg-creme p-6">
                <h3 class="mb-2.5 font-title text-[22px] font-bold">Supprimer {{ $contact->nom }} ?</h3>
                <p class="mb-5 text-[15px] leading-relaxed text-taupe">
                    {{ $contact->interactions_count }} {{ \Illuminate\Support\Str::plural('ligne', $contact->interactions_count) }} d'historique,
                    {{ $contact->interlocuteurs_count }} {{ \Illuminate\Support\Str::plural('interlocuteur', $contact->interlocuteurs_count) }}
                    et {{ $contact->taches_count }} {{ \Illuminate\Support\Str::plural('relance', $contact->taches_count) }}
                    seront masqués en même temps.
                </p>
                <form method="POST" action="{{ route('contacts.destroy', $contact) }}" class="mb-2.5">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="flex h-14 w-full items-center justify-center rounded-md border border-rouge bg-white px-4 text-base font-semibold text-rouge">
                        Supprimer
                    </button>
                </form>
                <x-bouton variante="secondaire" type="button" x-on:click="confirmer = false">Annuler</x-bouton>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('alpine:init', function () {
            Alpine.data('editionContact', function (config) {
                return {
                    doublon: null,
                    confirmer: false,
                    posEtat: 'idle',
                    lat: '',
                    lng: '',

                    verifierTelephone(valeur) {
                        if (!valeur || !valeur.trim()) {
                            this.doublon = null;
                            return;
                        }
                        fetch(config.urlVerif, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': config.csrf,
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            body: JSON.stringify({ champ: 'telephone', valeur: valeur, contact_id: config.contactId }),
                        })
                            .then((r) => (r.ok ? r.json() : Promise.reject()))
                            .then((data) => { this.doublon = data; })
                            .catch(() => { /* échec silencieux : ne bloque jamais (§7) */ });
                    },

                    reprendrePosition() {
                        if (!('geolocation' in navigator)) {
                            this.posEtat = 'absent';
                            return;
                        }
                        this.posEtat = 'attente';
                        navigator.geolocation.getCurrentPosition(
                            (pos) => {
                                this.lat = pos.coords.latitude.toFixed(6);
                                this.lng = pos.coords.longitude.toFixed(6);
                                this.$refs.formePosition.submit();
                            },
                            () => { this.posEtat = 'absent'; },
                            { enableHighAccuracy: true, timeout: 8000, maximumAge: 0 }
                        );
                    },

                    get bloque() {
                        return this.doublon && this.doublon.etat && this.doublon.etat !== 'aucun';
                    },
                };
            });
        });
    </script>
@endsection
