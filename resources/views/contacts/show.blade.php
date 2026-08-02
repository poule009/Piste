@extends('layouts.invite')

@section('title', $contact->nom)

@section('content')
@php
    $relance = $contact->apercuRelance();
    $badgeStatut = $contact->badgeStatut();

    // Décompte annoncé par la confirmation de suppression (§3.7).
    $nbHistorique = $totalInteractions;
    $nbInterlocuteurs = $contact->interlocuteurs->count();
    $nbRelances = $contact->taches_count;
@endphp

<div x-data="{ menu: false, confirmer: false }" class="flex min-h-screen flex-col">
    {{-- En-tête : retour, titre, menu d'actions ⋯ --}}
    <div class="flex shrink-0 items-center gap-1 bg-navy py-4 pl-2 pr-2 text-white">
        <a href="{{ route('contacts.index') }}"
           class="flex min-h-tactile w-12 shrink-0 items-center justify-center text-[26px] leading-none"
           aria-label="Retour">&#8249;</a>
        <h2 class="flex-1 truncate font-title text-[22px] font-bold leading-none">Contact</h2>

        <div class="relative shrink-0">
            <button type="button" x-on:click="menu = !menu"
                    class="flex min-h-tactile w-11 items-center justify-center text-2xl leading-none"
                    aria-label="Actions">&#8943;</button>
            <div x-show="menu" x-cloak x-on:click.outside="menu = false"
                 class="absolute right-0 top-12 z-20 w-60 overflow-hidden rounded-lg border border-bord bg-white text-navy shadow-[0_12px_32px_rgba(28,43,58,.16)]">
                <a href="{{ route('contacts.edit', $contact) }}"
                   class="flex min-h-tactile items-center px-5 py-3 text-base">Modifier la fiche</a>
                <button type="button" x-on:click="menu = false; confirmer = true"
                        class="flex min-h-tactile w-full items-center border-t border-sep px-5 py-3 text-left text-base font-medium text-rouge">
                    Supprimer la fiche
                </button>
            </div>
        </div>
    </div>

    <div class="flex-1 overflow-y-auto">
        @if (session('status') === 'doublon-mien')
            <div class="px-4 pt-4">
                <x-alerte variante="neutre" titre="Vous suivez déjà ce contact">
                    Ce numéro est déjà enregistré sur cette fiche. Ajoutez-y votre compte-rendu.
                </x-alerte>
            </div>
        @elseif (session('status') === 'compte-rendu-enregistre')
            <div class="px-4 pt-4">
                <x-alerte variante="succes">Compte-rendu enregistré.</x-alerte>
            </div>
        @elseif (session('status') === 'relance-programmee')
            <div class="px-4 pt-4">
                <x-alerte variante="succes">Relance programmée. Elle vous attendra dans Ma journée.</x-alerte>
            </div>
        @elseif (session('status') === 'correction-ajoutee')
            <div class="px-4 pt-4">
                <x-alerte variante="succes">Correction ajoutée en tête de l'historique.</x-alerte>
            </div>
        @elseif (in_array(session('status'), ['contact-cree', 'contact-modifie', 'contact-restaure', 'position-reprise', 'interaction-modifiee', 'interlocuteur-ajoute', 'interlocuteur-modifie', 'interlocuteur-supprime'], true))
            <div class="px-4 pt-4">
                <x-alerte variante="succes">Modifications enregistrées.</x-alerte>
            </div>
        @endif

        {{-- Tête de fiche : nom, zone · adresse, badges --}}
        <div class="border-b border-bord bg-white px-4 py-5">
            <h1 class="font-title text-[28px] font-bold leading-tight">{{ $contact->nom }}</h1>
            @if ($contact->zone || $contact->adresse)
                <p class="mt-1.5 text-[15px] text-taupe">{{ collect([$contact->zone, $contact->adresse])->filter()->implode(' · ') }}</p>
            @endif
            <div class="mt-3.5 flex flex-wrap gap-2">
                @if ($relance)
                    @if ($relance['etat'] === 'retard')
                        <x-badge ton="rouge" style="plein">En retard · {{ $relance['jours'] }}j</x-badge>
                    @else
                        <x-badge ton="amber" style="plein">Aujourd'hui</x-badge>
                    @endif
                @endif
                <x-badge :ton="$badgeStatut['ton']" style="contour">{{ $badgeStatut['texte'] }}</x-badge>
            </div>

            {{-- Les deux gestes de suivi, en TÊTE de fiche (Phase 6 §3.1) : le
                 compte-rendu et l'email, côte à côte et toujours atteignables
                 sans dérouler l'historique. --}}
            <x-actions-fiche :contact="$contact" />
        </div>

        <div class="p-4">
            {{-- Les deux moyens d'atteindre l'établissement — le téléphone
                 tapable, et l'itinéraire quand la position est connue. Chaque
                 ligne n'apparaît que si l'information existe ; la section
                 entière disparaît quand il n'y en a aucune.

                 Le titre de section porte le mot de l'entreprise, seul : aucun
                 déterminant ne peut donc s'y accorder (Phase 11 §2.4). Il
                 remplace « Officine », qui était le mot du seul secteur
                 pharmaceutique. --}}
            @if ($contact->telephone || $contact->lienItineraire())
                <section class="mb-2.5">
                    <p class="mb-2.5 mt-5 text-[13px] font-semibold uppercase tracking-wide text-taupe">{{ $motCible }}</p>
                    <div class="overflow-hidden rounded-lg border border-bord bg-white">
                        @if ($contact->telephone)
                            <a href="tel:{{ $contact->telephone }}"
                               class="flex min-h-tactile items-center justify-between gap-3 px-4 py-3 text-navy">
                                <span class="min-w-0">
                                    <span class="block text-[13px] text-taupe-clair">Téléphone</span>
                                    <span class="mt-0.5 block truncate font-mono text-base">{{ $contact->telephone }}</span>
                                </span>
                                <span class="shrink-0 text-lg text-taupe-clair" aria-hidden="true">&#9742;</span>
                            </a>
                        @endif

                        {{-- « Y aller » (Phase 7 §4.5) : Piste passe la destination
                             à l'application de navigation, il ne guide pas et ne
                             calcule aucun itinéraire. ABSENT — pas grisé — quand la
                             fiche n'a pas de coordonnées (§7) : rien à
                             proposer, rien à afficher. --}}
                        @if ($lienItineraire = $contact->lienItineraire())
                            <a href="{{ $lienItineraire }}" target="_blank" rel="noopener"
                               class="flex min-h-tactile items-center justify-between gap-3 px-4 py-3 text-navy {{ $contact->telephone ? 'border-t border-sep' : '' }}">
                                <span class="min-w-0">
                                    <span class="block text-[13px] text-taupe-clair">Itinéraire</span>
                                    <span class="mt-0.5 block truncate text-base font-semibold">Y aller</span>
                                </span>
                                <span class="shrink-0 text-taupe-clair">
                                    <x-icone-carte name="itineraire" class="h-5 w-5" />
                                </span>
                            </a>
                        @endif
                    </div>
                </section>
            @endif

            {{-- Interlocuteurs --}}
            <section class="mb-2.5">
                <p class="mb-2.5 mt-5 text-[13px] font-semibold uppercase tracking-wide text-taupe">Interlocuteurs</p>
                <div class="overflow-hidden rounded-lg border border-bord bg-white">
                    @foreach ($contact->interlocuteurs as $interlocuteur)
                        <div class="flex items-start justify-between gap-3 border-b border-sep px-4 py-3 last:border-b-0">
                            <div class="min-w-0">
                                <p class="font-title text-[17px] font-bold">{{ $interlocuteur->nom }}</p>
                                @if ($interlocuteur->poste)
                                    <p class="mt-0.5 text-sm text-taupe">{{ $interlocuteur->poste }}</p>
                                @endif
                                @if ($interlocuteur->telephone)
                                    <a href="tel:{{ $interlocuteur->telephone }}" class="mt-1.5 block truncate font-mono text-base text-navy">{{ $interlocuteur->telephone }}</a>
                                @endif
                                @if ($interlocuteur->email)
                                    <a href="mailto:{{ $interlocuteur->email }}" class="block truncate font-mono text-base text-navy">{{ $interlocuteur->email }}</a>
                                @endif
                            </div>

                            <div x-data="{ actions: false }" class="relative shrink-0">
                                <button type="button" x-on:click="actions = !actions"
                                        class="flex min-h-tactile w-10 items-start justify-center text-xl text-taupe-clair"
                                        aria-label="Actions">&#8943;</button>
                                <div x-show="actions" x-cloak x-on:click.outside="actions = false"
                                     class="absolute right-0 top-11 z-10 w-56 overflow-hidden rounded-lg border border-bord bg-white shadow-[0_12px_32px_rgba(28,43,58,.16)]">
                                    <a href="{{ route('interlocuteurs.edit', $interlocuteur) }}"
                                       class="flex min-h-tactile items-center px-5 py-3 text-left text-base">Modifier</a>
                                    <form method="POST" action="{{ route('interlocuteurs.destroy', $interlocuteur) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="flex min-h-tactile w-full items-center border-t border-sep px-5 py-3 text-left text-base font-medium text-rouge">
                                            Supprimer
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach

                    <a href="{{ route('interlocuteurs.create', $contact) }}"
                       class="flex min-h-tactile items-center justify-between gap-3 px-4 py-3 text-navy {{ $contact->interlocuteurs->isNotEmpty() ? 'border-t border-sep' : '' }}">
                        <span class="text-[15px] font-semibold">Ajouter un interlocuteur</span>
                        <span class="text-lg text-taupe-clair" aria-hidden="true">+</span>
                    </a>
                </div>
            </section>

            {{-- ================= Propriétaire =================

                 Réservé au responsable (Phase 8 §2.4) : un agent ne peut ni se
                 défaire d'une fiche, ni s'en attribuer une. La section entière
                 est absente pour lui — pas grisée, pas masquée en CSS.

                 Les relances OUVERTES suivent la fiche ; l'historique garde son
                 auteur d'origine. C'est écrit sous le champ, parce que c'est la
                 question que le responsable se pose au moment de cliquer. --}}
            @if ($agentsPourReassignation !== null)
                <section class="mb-2.5">
                    <p class="mb-2.5 mt-5 text-[13px] font-semibold uppercase tracking-wide text-taupe">Propriétaire</p>
                    <div class="rounded-lg border border-bord bg-white px-4 py-4">
                        @if (session('status') === 'contact-reassigne')
                            <x-alerte variante="succes" class="mb-3.5">
                                Cette fiche est maintenant suivie par {{ session('reassigne_vers') }}.
                            </x-alerte>
                        @endif

                        <form method="POST" action="{{ route('contacts.reassigner', $contact) }}"
                              class="flex flex-wrap items-center gap-2.5">
                            @csrf
                            @method('PATCH')
                            <select name="proprietaire_id"
                                    class="h-12 min-w-0 flex-1 rounded-md border border-bord bg-white px-3 text-base
                                           outline-none focus:outline-2 focus:-outline-offset-2 focus:outline-navy">
                                @foreach ($agentsPourReassignation as $agent)
                                    <option value="{{ $agent->id }}" @selected($contact->utilisateur_id === $agent->id)>
                                        {{ $agent->name }}
                                    </option>
                                @endforeach
                            </select>
                            <button type="submit"
                                    class="flex h-12 shrink-0 items-center rounded-md border border-bord bg-white px-4 text-[15px] font-semibold text-navy">
                                Confier
                            </button>
                        </form>

                        @error('proprietaire_id')
                            <p class="mt-2 text-sm font-medium text-rouge">{{ $message }}</p>
                        @enderror

                        <p class="mt-3 text-sm text-taupe">
                            Les relances ouvertes suivront le nouveau propriétaire.
                            L'historique garde l'auteur de chaque ligne.
                        </p>
                    </div>
                </section>
            @endif

            {{-- Historique : cinq dernières lignes + lien vers le reste --}}
            <section class="mb-2.5">
                <p class="mb-2.5 mt-5 text-[13px] font-semibold uppercase tracking-wide text-taupe">Historique</p>
                <div class="rounded-lg border border-bord bg-white px-4 py-4">
                    @if ($interactions->isEmpty())
                        <p class="text-[15px] text-taupe">Aucune interaction pour l'instant.</p>
                    @else
                        <div class="border-l-2 border-sep pl-4">
                            @include('contacts._timeline', ['interactions' => $interactions, 'actions' => true])
                        </div>
                        @if ($totalInteractions > $interactions->count())
                            <a href="{{ route('contacts.historique', $contact) }}"
                               class="mt-3.5 flex min-h-tactile items-center justify-center border-t border-sep text-[15px] font-semibold text-navy">
                                Voir tout l'historique ({{ $totalInteractions }})
                            </a>
                        @endif
                    @endif
                </div>
            </section>

            {{-- La relance directe — « je veux juste un rappel », sans échange à
                 noter (Phase 5 §3.6). Le compte-rendu et l'email, eux, sont
                 passés en TÊTE de fiche en Phase 6 : les répéter ici donnerait
                 deux chemins pour le même geste, et le doute sur la différence
                 entre les deux. --}}
            <div class="mt-6 mb-2">
                <x-bouton variante="secondaire" :href="route('relances.create', $contact)">Programmer une relance</x-bouton>
            </div>
        </div>
    </div>

    {{-- Confirmation de suppression : nomme le contact et ce qui disparaît (§3.7). --}}
    <div x-show="confirmer" x-cloak x-on:click.self="confirmer = false"
         class="fixed inset-0 z-40 flex items-center bg-navy/45 p-6">
        <div class="w-full rounded-lg bg-creme p-6">
            <h3 class="mb-2.5 font-title text-[22px] font-bold">Supprimer {{ $contact->nom }} ?</h3>
            <p class="mb-5 text-[15px] leading-relaxed text-taupe">
                {{ $nbHistorique }} {{ \Illuminate\Support\Str::plural('ligne', $nbHistorique) }} d'historique,
                {{ $nbInterlocuteurs }} {{ \Illuminate\Support\Str::plural('interlocuteur', $nbInterlocuteurs) }}
                et {{ $nbRelances }} {{ \Illuminate\Support\Str::plural('relance', $nbRelances) }}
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
@endsection
