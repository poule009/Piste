@extends('layouts.pilotage')

@section('title', 'Tableau de bord')
@section('nav-actif', 'tableau')
@section('sous-titre', "Vue d'ensemble de l'équipe · " . $motCibles)

@section('action')
    <x-bouton :href="route('equipe.create')" class="!h-11 !w-auto !px-4 !text-[14px]">+ Ajouter un agent</x-bouton>
@endsection

@section('content')
@php
    // La largeur de chaque barre est relative au statut le PLUS fourni, pas au
    // total : sur six statuts, des parts de 4 % à 27 % donneraient six traits
    // indiscernables. Rapportées au maximum, elles se comparent entre elles —
    // c'est la question que le pipeline pose.
    $sommet = max($pipeline->max(), 1);

    // Le ton reprend celui des badges de contact (Phase 3 §9) : vert la
    // signature, ambre l'affaire en cours, neutre ce qui n'appelle rien.
    $tons = [
        \App\Enums\StatutContact::Nouveau->value => 'bg-taupe-clair',
        \App\Enums\StatutContact::EnReflexion->value => 'bg-amber',
        \App\Enums\StatutContact::Interesse->value => 'bg-amber',
        \App\Enums\StatutContact::EnEssai->value => 'bg-amber',
        \App\Enums\StatutContact::Signe->value => 'bg-vert',
        \App\Enums\StatutContact::PasInteresse->value => 'bg-bord',
    ];
@endphp

{{-- Quatre chiffres à l'instant. Aucune évolution dans le temps (§2.1, §8). --}}
<div class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-3.5">
    <x-carte-stat :valeur="$totalContacts" :libelle="\Illuminate\Support\Str::ucfirst($motCibles) . ' au total'" />
    <x-carte-stat :valeur="$signes" libelle="Signés" ton="vert" />
    <x-carte-stat :valeur="$enEssai" libelle="En essai" ton="amber" />
    <x-carte-stat :valeur="$retardsEquipe" libelle="Relances en retard, équipe" ton="rouge" />
</div>

<div class="grid items-start gap-4 lg:grid-cols-[1.1fr_1.4fr]">

    {{-- ===================== Pipeline global ===================== --}}
    <x-panneau-pilotage titre="Pipeline global" note="tous agents confondus">
        @foreach (\App\Enums\StatutContact::cases() as $statut)
            @php $nombre = $pipeline[$statut->value] ?? 0; @endphp
            <div class="mb-3.5 last:mb-0">
                <div class="mb-1.5 flex items-baseline justify-between text-[13px]">
                    <span>{{ $statut->libelle() }}</span>
                    <b class="font-mono font-medium">{{ $nombre }}</b>
                </div>
                <div class="h-2 overflow-hidden rounded-full bg-creme-fonce">
                    <span class="block h-full rounded-full {{ $tons[$statut->value] }}"
                          style="width: {{ round($nombre / $sommet * 100, 1) }}%"></span>
                </div>
            </div>
        @endforeach
    </x-panneau-pilotage>

    {{-- ================= Agents, classés par activité =================

         Cet encadré est LE point de vigilance du §2.1 : il n'existe que sur le
         tableau de bord du responsable. Un agent n'y a pas accès — la route
         entière est derrière le middleware `responsable` (403), et rien de ce
         classement n'apparaît sur son propre compte, pas même sa position.  --}}
    <x-panneau-pilotage titre="Agents"
                        :note="'classés par activité · ' . $fenetreJours . ' derniers jours'"
                        :corps="false">
        @if ($agents->isEmpty())
            <p class="px-5 py-6 text-[15px] text-taupe">Aucun compte actif dans cette entreprise.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[520px] border-collapse">
                    <thead>
                        <tr class="text-left text-[11.5px] uppercase tracking-wide text-taupe">
                            <th class="w-10 border-b border-sep px-3 pb-2.5 pl-5 font-semibold"></th>
                            <th class="border-b border-sep px-3 pb-2.5 font-semibold">Agent</th>
                            <th class="border-b border-sep px-3 pb-2.5 font-semibold">Actifs</th>
                            <th class="border-b border-sep px-3 pb-2.5 font-semibold">Retards</th>
                            <th class="border-b border-sep px-3 pb-2.5 pr-5 font-semibold">Comptes-rendus</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($agents as $rang => $agent)
                            <tr>
                                <td class="border-b border-sep px-3 py-3 pl-5">
                                    <span class="flex h-[22px] w-[22px] items-center justify-center rounded-full font-mono text-xs font-semibold
                                                 {{ $rang === 0 ? 'bg-amber text-white' : 'bg-creme-fonce text-taupe' }}">
                                        {{ $rang + 1 }}
                                    </span>
                                </td>
                                <td class="border-b border-sep px-3 py-3">
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-creme-fonce font-title text-sm text-taupe">
                                            {{ mb_substr($agent->name, 0, 1) }}
                                        </span>
                                        <span class="min-w-0">
                                            <span class="block truncate text-sm font-semibold">{{ $agent->name }}</span>
                                            <span class="block text-xs text-taupe-clair">{{ $agent->mode_travail->libelle() }}</span>
                                        </span>
                                    </div>
                                </td>
                                <td class="border-b border-sep px-3 py-3 font-mono text-sm">{{ $agent->contacts_actifs_count }}</td>
                                <td class="border-b border-sep px-3 py-3 font-mono text-sm {{ $agent->retards_count > 0 ? 'font-semibold text-rouge' : '' }}">
                                    {{ $agent->retards_count }}
                                </td>
                                <td class="border-b border-sep px-3 py-3 pr-5 font-mono text-sm font-medium">{{ $agent->activite_count }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-panneau-pilotage>
</div>
@endsection
