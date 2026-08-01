@extends('layouts.invite')

{{-- « Nouveau contact » et non « Nouvelle {mot} » : l'adjectif s'accorderait au
     mot configurable, dont le genre n'est pas connu (Phase 11 §2.4). Le mot
     réapparaît sur le libellé du champ « Nom », où rien ne s'accorde. --}}
@section('title', 'Nouveau contact')

@php
    $mode = auth()->user()->mode_travail;
    $mixte = $mode === \App\Enums\ModeTravail::Mixte;

    // Type par défaut de la première visite : visite (le cas courant sur le
    // terrain, cf. maquette). En mixte, le GPS pourra le basculer sur « appel »
    // s'il n'y a pas de position (§3.5) ; hors mixte, il est simplement forcé.
    $typeDefaut = match ($mode) {
        \App\Enums\ModeTravail::Telephone => 'appel',
        default => 'visite',
    };

    $interlocuteurDefaut = old('interlocuteur_id')
        ?? (old('nouvel_interlocuteur.nom') !== null ? 'nouveau' : '');

    $statuts = \App\Enums\StatutContact::cases();
    $durees = \App\Enums\DureeEssai::cases();
    $statutDefaut = old('statut', \App\Enums\StatutContact::Nouveau->value);
@endphp

@section('content')
    <x-entete titre="Nouveau contact" :retour="route('contacts.index')" petit />

    <div class="flex-1 px-6 py-6"
         x-data="creationContact({
            urlVerif: '{{ route('verification.doublon') }}',
            csrf: '{{ csrf_token() }}',
            latInit: '{{ old('latitude') }}',
            lngInit: '{{ old('longitude') }}',
            mixte: {{ $mixte ? 'true' : 'false' }},
            typeDefaut: '{{ old('type', $typeDefaut) }}',
            statutDefaut: '{{ $statutDefaut }}',
            interlocuteurDefaut: '{{ $interlocuteurDefaut }}',
            dureeEssaiDefaut: '{{ old('duree_essai') }}',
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

            {{-- Marqueur : cette création enchaîne le premier compte-rendu (§3.1). --}}
            <input type="hidden" name="avec_compte_rendu" value="1">

            {{-- Coordonnées captées en arrière-plan. Repopulées depuis old() après
                 une erreur de validation : elles ne sont jamais perdues (§7). --}}
            <input type="hidden" name="latitude" x-bind:value="latitude">
            <input type="hidden" name="longitude" x-bind:value="longitude">

            {{-- « Nom — {mot} » : le tiret remplace « de la », qui s'accorderait.
                 L'exemple reprend le mot de l'entreprise pour rester parlant. --}}
            <x-champ name="nom" :label="'Nom — '.$motCible"
                     :placeholder="'Ex. '.\Illuminate\Support\Str::ucfirst($motCible).' Sahel'" autofocus />

            <x-champ name="zone" label="Zone" placeholder="Ex. Mermoz" list="zones-connues"
                     hint="Réutilisez une zone existante pour que le filtre reste fiable." />
            <datalist id="zones-connues">
                @foreach ($zones as $zone)
                    <option value="{{ $zone }}"></option>
                @endforeach
            </datalist>

            {{-- « officine » était le mot du secteur pharmaceutique : il désigne
                 ici le téléphone de l'établissement, par opposition à celui d'un
                 interlocuteur. Le tiret évite « de l'», qui s'élide ou non selon
                 le mot (Phase 11 §2.4). --}}
            <x-champ name="telephone" :label="'Téléphone — '.$motCible" type="tel" mono
                     inputmode="tel" placeholder="+221 33 000 00 00"
                     x-on:blur="verifierTelephone($event.target.value)" />

            {{-- Doublon : mon contact → lien vers la fiche ; collègue → blocage sans
                 aucun détail (§7). --}}
            <div x-show="doublon && doublon.etat === 'mien'" x-cloak class="mb-5 -mt-2">
                <x-alerte variante="neutre" titre="Vous suivez déjà ce contact">
                    <span x-text="doublon && doublon.zone ? doublon.nom + ', à ' + doublon.zone + '.' : (doublon ? doublon.nom + '.' : '')"></span>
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

            {{-- Séparateur : fin du bloc contact, début du compte-rendu (§8). --}}
            <div class="mb-[22px] border-t border-bord"></div>

            <x-compte-rendu-corps :mixte="$mixte"
                                  :statuts="$statuts"
                                  :durees="$durees"
                                  :interlocuteurs="collect()" />

            {{-- Bouton désactivé UNIQUEMENT dans le cas « collègue » : la création
                 est alors impossible. Le cas « mien » n'empêche pas de continuer. --}}
            <button type="submit" x-bind:disabled="bloque"
                    x-bind:class="bloque ? 'bg-creme-fonce text-taupe-clair cursor-not-allowed' : 'bg-navy text-white'"
                    class="flex h-14 w-full items-center justify-center rounded-md px-4 text-[17px] font-semibold">
                Enregistrer
            </button>
        </form>
    </div>

    @include('comptes-rendus._script')

    <script>
        document.addEventListener('alpine:init', function () {
            Alpine.data('creationContact', function (config) {
                return {
                    // Agrège l'état partagé du compte-rendu (type, statut,
                    // interlocuteur, durée) au x-data de la création.
                    ...compteRenduData(config),

                    gps: 'attente',
                    latitude: config.latInit || '',
                    longitude: config.lngInit || '',
                    doublon: null,
                    mixte: config.mixte,

                    init() {
                        if (this.latitude && this.longitude) {
                            this.gps = 'ok';
                            this.syncTypeAvecGps();
                            return;
                        }
                        this.capterPosition();
                    },

                    capterPosition() {
                        if (!('geolocation' in navigator)) {
                            this.gps = 'absent';
                            this.syncTypeAvecGps();
                            return;
                        }
                        this.gps = 'attente';
                        navigator.geolocation.getCurrentPosition(
                            (pos) => {
                                this.latitude = pos.coords.latitude.toFixed(6);
                                this.longitude = pos.coords.longitude.toFixed(6);
                                this.gps = 'ok';
                                this.syncTypeAvecGps();
                            },
                            () => { this.gps = 'absent'; this.syncTypeAvecGps(); },
                            { enableHighAccuracy: true, timeout: 8000, maximumAge: 0 }
                        );
                    },

                    // En mode mixte, le type par défaut suit la présence de position
                    // (§3.5) : visite si captée, appel sinon — tant que l'utilisateur
                    // n'a pas choisi lui-même.
                    syncTypeAvecGps() {
                        if (this.mixte && !this.typeTouche) {
                            this.type = this.gps === 'ok' ? 'visite' : 'appel';
                        }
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
