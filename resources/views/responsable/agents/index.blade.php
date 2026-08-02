@extends('layouts.pilotage')

@section('title', 'Agents')
@section('nav-actif', 'agents')
@php $nbActifs = $membres->filter->estActif()->count(); @endphp

@section('sous-titre')
    <span class="font-mono">{{ $nbActifs }}</span>
    {{ \Illuminate\Support\Str::plural('compte actif', $nbActifs) }}
@endsection

@section('action')
    <x-bouton :href="route('equipe.create')" class="!h-11 !w-auto !px-4 !text-[14px]">+ Ajouter un agent</x-bouton>
@endsection

@section('content')
    @if (session('status') === 'agent-modifie')
        <x-alerte variante="succes" class="mb-4">Les informations ont été enregistrées.</x-alerte>
    @elseif (session('status') === 'agent-desactive')
        <x-alerte variante="succes" class="mb-4">
            Le compte de {{ session('agent_desactive_nom') }} est désactivé, et ses fiches ont trouvé preneur.
        </x-alerte>
    @endif

    <x-panneau-pilotage :corps="false">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px] border-collapse">
                <thead>
                    <tr class="text-left text-[11.5px] uppercase tracking-wide text-taupe">
                        <th class="border-b border-sep px-3 pb-2.5 pl-5 pt-4 font-semibold">Agent</th>
                        <th class="border-b border-sep px-3 pb-2.5 pt-4 font-semibold">Mode</th>
                        <th class="border-b border-sep px-3 pb-2.5 pt-4 font-semibold">{{ \Illuminate\Support\Str::ucfirst($motCibles) }}</th>
                        <th class="border-b border-sep px-3 pb-2.5 pt-4 font-semibold">Statut</th>
                        <th class="border-b border-sep px-3 pb-2.5 pr-5 pt-4 font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($membres as $membre)
                        @php
                            $estMoi = $membre->id === $moiId;
                            $desactive = $membre->estDesactive();
                        @endphp
                        <tr class="{{ $desactive ? 'opacity-60' : '' }}">
                            <td class="border-b border-sep px-3 py-3.5 pl-5">
                                <div class="flex items-center gap-2.5">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-creme-fonce font-title text-sm text-taupe">
                                        {{ mb_substr($membre->name, 0, 1) }}
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block truncate text-sm font-semibold">{{ $membre->name }}</span>
                                        <span class="block truncate font-mono text-xs text-taupe-clair">{{ $membre->email }}</span>
                                    </span>
                                </div>
                            </td>
                            <td class="border-b border-sep px-3 py-3.5 text-sm">{{ $membre->mode_travail->libelle() }}</td>
                            <td class="border-b border-sep px-3 py-3.5 font-mono text-sm">{{ $membre->contacts_actifs_count }}</td>
                            <td class="border-b border-sep px-3 py-3.5">
                                @if ($desactive)
                                    {{-- La DATE, pas seulement l'état : « désactivé » sans depuis
                                         quand n'aide personne à retracer ce qui s'est passé. --}}
                                    <x-badge ton="mort">Désactivé le {{ $membre->desactive_le->format('d/m/Y') }}</x-badge>
                                @elseif ($membre->estResponsable())
                                    <x-badge ton="neutre">Responsable</x-badge>
                                @else
                                    <x-badge ton="vert">Actif</x-badge>
                                @endif
                            </td>
                            <td class="border-b border-sep px-3 py-3.5 pr-5">
                                <div class="flex flex-wrap gap-2">
                                    @if ($desactive)
                                        <span class="text-[13px] text-taupe-clair">Compte fermé</span>
                                    @else
                                        <a href="{{ route('responsable.agents.edit', $membre) }}"
                                           class="flex min-h-tactile items-center rounded-md border border-bord bg-white px-3 text-[13px] font-semibold text-navy">
                                            Modifier
                                        </a>

                                        <form method="POST" action="{{ route('responsable.agents.reset', $membre) }}">
                                            @csrf
                                            <button type="submit"
                                                    class="flex min-h-tactile items-center rounded-md border border-bord bg-white px-3 text-[13px] font-semibold text-navy">
                                                Réinitialiser
                                            </button>
                                        </form>

                                        {{-- Désactiver ouvre l'écran de répartition, jamais
                                             directement l'action : tant qu'il reste des fiches
                                             actives, elles doivent d'abord trouver preneur (§2.3).
                                             Absent pour soi-même et pour un responsable, que la
                                             policy refuse — proposer un bouton qui sera refusé
                                             est une impasse. --}}
                                        @can('desactiver', $membre)
                                            <a href="{{ route('responsable.agents.desactiver.confirmer', $membre) }}"
                                               class="flex min-h-tactile items-center rounded-md border border-rouge bg-white px-3 text-[13px] font-semibold text-rouge">
                                                Désactiver
                                            </a>
                                        @else
                                            @if ($estMoi)
                                                <span class="flex min-h-tactile items-center rounded-full border border-bord px-3 text-[13px] font-semibold text-taupe">Vous</span>
                                            @endif
                                        @endcan
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-panneau-pilotage>
@endsection
