@props([
    'raccourcis',   // array<string, Carbon> — libellé => date
])

@php
    $defaut = collect($raccourcis)->first()->toDateString();
@endphp

{{--
    Panneau « Reporter » (§3.5) — un raccourci, ou une date précise.

    Attend, dans la portée Alpine de l'écran hôte, une variable `report` : null
    quand le panneau est fermé, sinon l'objet émis par la carte (nom, reports,
    action).

    Reporter est LIBRE : le panneau rappelle le nombre de reports déjà faits,
    mais ne bloque rien et ne prévient de rien. L'application ne juge pas.

    Aucun champ d'heure ici : la maquette n'en montre pas, et un report conserve
    l'heure existante de la relance (§3.5). La règle de validation de l'heure
    existe côté serveur pour le jour où l'écran en offrira une.
--}}
<x-panneau x-show="report" x-transition.opacity x-on:click.self="report = null"
           x-data="{ echeance: '{{ $defaut }}' }" style="display:none">
    <h3 class="font-title text-[21px] font-bold">Reporter à quand ?</h3>
    <p class="mb-[18px] mt-1 text-sm text-taupe"
       x-text="! report ? '' : (report.reports > 0 ? report.nom + ' — déjà reportée ' + report.reports + ' fois' : report.nom)"></p>

    <form method="POST" x-bind:action="report?.action">
        @csrf

        <div class="mb-4 flex flex-wrap gap-2">
            @foreach ($raccourcis as $libelle => $date)
                <button type="button" x-on:click="echeance = '{{ $date->toDateString() }}'"
                        x-bind:class="echeance === '{{ $date->toDateString() }}'
                            ? 'border-navy bg-navy font-semibold text-white'
                            : 'border-bord bg-white'"
                        class="inline-flex min-h-tactile items-center rounded-full border px-4 text-[15px]">
                    {{ $libelle }}
                </button>
            @endforeach
        </div>

        <label for="report-echeance" class="mb-2 block text-sm font-semibold">Ou une date précise</label>
        {{-- `value` en plus de x-model : le champ est déjà juste dans le HTML
             rendu, avant qu'Alpine ne prenne la main. --}}
        <input id="report-echeance" type="date" name="echeance" x-model="echeance"
               value="{{ $defaut }}" min="{{ today()->toDateString() }}"
               class="mb-4 h-14 w-full rounded-md border border-bord bg-white px-4 font-mono text-base text-navy outline-none focus:outline-2 focus:-outline-offset-2 focus:outline-navy">

        <x-bouton type="submit">Reporter</x-bouton>
    </form>
</x-panneau>
