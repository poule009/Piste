@extends('layouts.pilotage')

@section('title', 'Doublons possibles')
@section('nav-actif', 'doublons')

@section('sous-titre')
    <span class="font-mono">{{ $paires->count() }}</span>
    {{ \Illuminate\Support\Str::plural('paire détectée', $paires->count()) }} — nom proche et zone proche
@endsection

@section('content')
    @if (session('status') === 'fusion-faite')
        @php $repris = session('fusion_repris'); @endphp
        <x-alerte variante="succes" titre="Fusion effectuée" class="mb-4">
            « {{ session('fusion_absorbee') }} » a rejoint « {{ session('fusion_principale') }} » :
            {{ $repris['interactions'] }} {{ \Illuminate\Support\Str::plural('ligne', $repris['interactions']) }}
            d'historique, {{ $repris['interlocuteurs'] }} {{ \Illuminate\Support\Str::plural('interlocuteur', $repris['interlocuteurs']) }}
            et {{ $repris['taches'] }} {{ \Illuminate\Support\Str::plural('relance', $repris['taches']) }} repris.
            La fiche absorbée est récupérable dans les contacts supprimés.
        </x-alerte>
    @endif

    {{-- Le cadre, dit une fois en haut : ce sont des SUGGESTIONS. Rien n'a été
         fusionné, rien ne le sera sans confirmation (§2.6, §8). --}}
    <x-alerte variante="neutre" class="mb-5">
        Ces paires se ressemblent, elles ne sont pas forcément des doublons. Rien n'est fusionné
        automatiquement : examinez, puis désignez vous-même la fiche à conserver.
        Deux établissements homonymes dans deux quartiers voisins sont un cas normal.
    </x-alerte>

    @if ($paires->isEmpty())
        <x-panneau-pilotage>
            <p class="py-4 text-center text-[15px] text-taupe">
                Aucune paire suspecte pour l'instant.
            </p>
        </x-panneau-pilotage>
    @else
        <div class="flex flex-col gap-3">
            @foreach ($paires as $paire)
                @php $ouverte = $examinee !== null && $examinee->cle() === $paire->cle(); @endphp

                <x-panneau-pilotage>
                    <div class="flex flex-wrap items-center gap-4">
                        @foreach ([$paire->premier, $paire->second] as $index => $fiche)
                            @if ($index === 1)
                                <span class="font-mono text-xs text-taupe-clair" aria-hidden="true">&harr;</span>
                            @endif
                            <div class="min-w-[220px] flex-1 rounded-md bg-creme px-3.5 py-3">
                                <p class="font-title text-base font-bold">{{ $fiche->nom }}</p>
                                <p class="mt-0.5 text-[12.5px] text-taupe">
                                    {{ collect([
                                        $fiche->zone,
                                        $fiche->utilisateur?->name,
                                        $fiche->interactions_count . ' ' . \Illuminate\Support\Str::plural('interaction', $fiche->interactions_count),
                                    ])->filter()->implode(' · ') }}
                                </p>
                            </div>
                        @endforeach

                        <div class="shrink-0">
                            @if ($ouverte)
                                <x-bouton variante="secondaire" :href="route('responsable.doublons')" class="!h-10 !w-auto !px-4 !text-[13px]">
                                    Fermer
                                </x-bouton>
                            @else
                                <x-bouton :href="route('responsable.doublons', ['examiner' => $paire->cle()])"
                                          class="!h-10 !w-auto !px-4 !text-[13px]">
                                    Examiner
                                </x-bouton>
                            @endif
                        </div>
                    </div>

                    {{-- ============== L'examen (§6) ==============
                         Les deux historiques et les deux listes d'interlocuteurs
                         côte à côte, AVANT de trancher. Chargé pour la seule
                         paire ouverte : vingt paires × deux historiques complets
                         seraient payés pour rien. --}}
                    @if ($ouverte)
                        <div class="mt-5 border-t border-sep pt-5">
                            <div class="grid gap-4 lg:grid-cols-2">
                                @foreach ([$paire->premier, $paire->second] as $fiche)
                                    @php $apercu = $apercus[$fiche->id]; @endphp
                                    <div class="rounded-md border border-bord p-4">
                                        <p class="mb-3 font-title text-base font-bold">{{ $fiche->nom }}</p>

                                        <p class="mb-1.5 text-[11.5px] font-semibold uppercase tracking-wide text-taupe">Interlocuteurs</p>
                                        @forelse ($apercu['interlocuteurs'] as $interlocuteur)
                                            <p class="text-sm">
                                                {{ $interlocuteur->nom }}
                                                @if ($interlocuteur->poste)
                                                    <span class="text-taupe-clair">— {{ $interlocuteur->poste }}</span>
                                                @endif
                                            </p>
                                        @empty
                                            <p class="text-sm text-taupe-clair">Aucun</p>
                                        @endforelse

                                        <p class="mb-1.5 mt-4 text-[11.5px] font-semibold uppercase tracking-wide text-taupe">
                                            Historique ({{ $apercu['interactions']->count() }})
                                        </p>
                                        @forelse ($apercu['interactions'] as $interaction)
                                            <p class="mb-1.5 text-sm leading-snug">
                                                <span class="font-mono text-xs text-taupe-clair">{{ $interaction->date_evenement->format('d/m/Y') }}</span>
                                                — {{ $interaction->type->libelle() }}
                                                <span class="text-taupe-clair">· {{ $interaction->utilisateur?->name }}</span>
                                            </p>
                                        @empty
                                            <p class="text-sm text-taupe-clair">Aucune ligne</p>
                                        @endforelse

                                        <p class="mt-4 text-sm text-taupe">
                                            {{ $apercu['taches'] }}
                                            {{ \Illuminate\Support\Str::plural('relance ouverte', $apercu['taches']) }}
                                        </p>
                                    </div>
                                @endforeach
                            </div>

                            {{-- La fiche principale est DÉSIGNÉE, jamais déduite (§2.6).
                                 Deux boutons explicites plutôt qu'un choix par défaut :
                                 « celle qui a le plus d'historique » serait une décision
                                 automatique déguisée en commodité. --}}
                            <div class="mt-5 rounded-md bg-creme p-4">
                                <p class="mb-3 text-[15px] font-semibold">Quelle fiche conserver ?</p>
                                <p class="mb-4 text-sm leading-relaxed text-taupe">
                                    L'autre sera absorbée : son historique, ses interlocuteurs et ses relances
                                    rejoignent la fiche conservée, et les lignes reprises y porteront la mention
                                    de leur origine. La fiche absorbée passe en suppression réversible — une
                                    fusion faite par erreur se rattrape depuis les contacts supprimés.
                                </p>

                                <div class="flex flex-wrap gap-3">
                                    @foreach ([[$paire->premier, $paire->second], [$paire->second, $paire->premier]] as [$principale, $absorbee])
                                        <form method="POST" action="{{ route('responsable.doublons.fusionner') }}">
                                            @csrf
                                            <input type="hidden" name="principale_id" value="{{ $principale->id }}">
                                            <input type="hidden" name="absorbee_id" value="{{ $absorbee->id }}">
                                            <button type="submit"
                                                    class="flex min-h-tactile items-center rounded-md border border-navy bg-white px-4 text-sm font-semibold text-navy">
                                                Conserver « {{ $principale->nom }} »
                                            </button>
                                        </form>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif
                </x-panneau-pilotage>
            @endforeach
        </div>
    @endif
@endsection
