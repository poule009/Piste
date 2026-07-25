@extends('layouts.invite')

@section('title', 'Nouvelle pharmacie')

@section('content')
    <x-entete titre="Nouvelle pharmacie" :retour="route('contacts.index')" petit />

    <div class="flex-1 px-6 py-6"
         x-data="creationContact({
            urlVerif: '{{ route('verification.doublon') }}',
            csrf: '{{ csrf_token() }}',
            latInit: '{{ old('latitude') }}',
            lngInit: '{{ old('longitude') }}',
         })">

        {{-- Indicateur GPS : trois états, aucun ne bloque l'enregistrement (§3.6). --}}
        <div class="mb-6">
            <div x-show="gps === 'ok'" class="flex items-center gap-2.5 rounded-md border border-vert/30 bg-vert-doux px-3.5 py-3 text-sm text-vert">
                <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-current"></span>
                <span>Position enregistrée</span>
            </div>
            <div x-show="gps === 'attente'" class="flex items-center gap-2.5 rounded-md border border-bord bg-creme-fonce px-3.5 py-3 text-sm text-taupe">
                <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-current"></span>
                <span>Recherche de la position…</span>
            </div>
            <div x-show="gps === 'absent'" x-cloak class="flex items-center gap-2.5 rounded-md border border-bord bg-creme-fonce px-3.5 py-3 text-sm text-taupe">
                <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-current"></span>
                <span>Position indisponible — vous pouvez enregistrer sans coordonnées.</span>
            </div>
        </div>

        <form method="POST" action="{{ route('contacts.store') }}">
            @csrf

            {{-- Coordonnées captées en arrière-plan. Repopulées depuis old() après
                 une erreur de validation : elles ne sont jamais perdues (§7). --}}
            <input type="hidden" name="latitude" x-bind:value="latitude">
            <input type="hidden" name="longitude" x-bind:value="longitude">

            <x-champ name="nom" label="Nom de la pharmacie" placeholder="Ex. Pharmacie Sahel" autofocus />

            <x-champ name="zone" label="Zone" placeholder="Ex. Mermoz" list="zones-connues"
                     hint="Réutilisez une zone existante pour que le filtre reste fiable." />
            <datalist id="zones-connues">
                @foreach ($zones as $zone)
                    <option value="{{ $zone }}"></option>
                @endforeach
            </datalist>

            <x-champ name="telephone" label="Téléphone de l'officine" type="tel" mono
                     inputmode="tel" placeholder="+221 33 000 00 00"
                     x-on:blur="verifierTelephone($event.target.value)" />

            {{-- Doublon : mon contact → lien vers la fiche ; collègue → blocage sans
                 aucun détail (§7). Le message serveur est déjà géré à la soumission ;
                 ceci est l'aperçu immédiat à la sortie du champ. --}}
            <div x-show="doublon && doublon.etat === 'mien'" x-cloak class="mb-5 -mt-2">
                <x-alerte variante="neutre" titre="Vous suivez déjà ce contact">
                    <span x-text="doublon && doublon.zone ? doublon.pharmacie + ', à ' + doublon.zone + '.' : (doublon ? doublon.pharmacie + '.' : '')"></span>
                    Ouvrez sa fiche pour y ajouter votre compte-rendu.
                </x-alerte>
                <a x-bind:href="doublon ? doublon.url : '#'"
                   class="mt-2.5 flex h-14 w-full items-center justify-center rounded-md border border-bord bg-white px-4 text-base font-semibold text-navy">
                    Ouvrir la fiche existante
                </a>
            </div>

            <div x-show="doublon && doublon.etat === 'collegue'" x-cloak class="mb-5 -mt-2">
                <x-alerte variante="erreur" titre="Ce contact est déjà suivi">
                    Une autre personne de votre entreprise suit déjà ce numéro.
                    Rapprochez-vous de votre responsable pour qu'il vous l'attribue.
                </x-alerte>
            </div>

            <x-champ name="adresse" label="Adresse" placeholder="Rue, repère visible"
                     hint="Utile surtout quand la position n'a pas pu être captée." />

            {{-- Bouton désactivé UNIQUEMENT dans le cas « collègue » : la création
                 est alors impossible. Le cas « mien » n'empêche pas de continuer. --}}
            <button type="submit" x-bind:disabled="bloque"
                    x-bind:class="bloque ? 'bg-creme-fonce text-taupe-clair cursor-not-allowed' : 'bg-navy text-white'"
                    class="flex h-14 w-full items-center justify-center rounded-md px-4 text-[17px] font-semibold">
                Enregistrer
            </button>

            <x-alerte variante="neutre" class="mt-6">
                <strong class="font-semibold">Zone d'accroche Phase 4.</strong> Le compte-rendu — note, interlocuteur,
                statut, relance — viendra s'insérer ici, sous ce formulaire, sur le même écran.
            </x-alerte>
        </form>
    </div>

    <script>
        document.addEventListener('alpine:init', function () {
            Alpine.data('creationContact', function (config) {
                return {
                    gps: 'attente',
                    latitude: config.latInit || '',
                    longitude: config.lngInit || '',
                    doublon: null,

                    init() {
                        // Coordonnées déjà présentes (retour d'une erreur de
                        // validation) : on les garde, inutile de recapter.
                        if (this.latitude && this.longitude) {
                            this.gps = 'ok';
                            return;
                        }
                        this.capterPosition();
                    },

                    capterPosition() {
                        if (!('geolocation' in navigator)) {
                            this.gps = 'absent';
                            return;
                        }
                        this.gps = 'attente';
                        navigator.geolocation.getCurrentPosition(
                            (pos) => {
                                this.latitude = pos.coords.latitude.toFixed(6);
                                this.longitude = pos.coords.longitude.toFixed(6);
                                this.gps = 'ok';
                            },
                            () => { this.gps = 'absent'; },
                            { enableHighAccuracy: true, timeout: 8000, maximumAge: 0 }
                        );
                    },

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
                            body: JSON.stringify({ champ: 'telephone', valeur: valeur }),
                        })
                            .then((r) => (r.ok ? r.json() : Promise.reject()))
                            .then((data) => { this.doublon = data; })
                            .catch(() => { /* échec silencieux : ne bloque jamais (§7) */ });
                    },

                    get bloque() {
                        return this.doublon && this.doublon.etat === 'collegue';
                    },
                };
            });
        });
    </script>
@endsection
