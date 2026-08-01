@extends('layouts.app')

@section('title', 'Ma journée')
@section('header-sous', \Illuminate\Support\Str::ucfirst($aujourdhui->translatedFormat('l j F')))
@section('nav-active', 'journee')

@section('content')
{{--
    Ma journée — l'écran d'accueil (§3.1, §9).

    Trois groupes dans un ordre fixe : les retards, les rendez-vous du jour
    classés par heure, puis les rappels sans heure. Un groupe vide ne s'affiche
    pas du tout. Rien d'autre ici : ni les jours à venir, ni les contacts à
    visiter, ni les contacts nouveaux.

    Les deux panneaux sont uniques pour tout l'écran et se remplissent à
    l'ouverture, par l'évènement qu'émet la carte touchée.
--}}
<div x-data="{ fait: null, report: null }"
     x-on:relance-faite="report = null; fait = $event.detail"
     x-on:relance-report="fait = null; report = $event.detail">

    @if (session('status') === 'relance-faite')
        <div class="mb-4"><x-alerte variante="succes">Relance clôturée.</x-alerte></div>
    @elseif (session('status') === 'relance-reportee')
        <div class="mb-4"><x-alerte variante="succes">Relance reportée.</x-alerte></div>
    @endif

    {{-- Un report refusé (date passée) revient ici : le panneau est refermé, le
         message doit donc être porté par l'écran (§7). Rien n'a bougé — la
         relance est restée dans son état antérieur. --}}
    @if ($errors->any())
        <div class="mb-4">
            <x-alerte variante="erreur" titre="Report impossible">{{ $errors->first() }}</x-alerte>
        </div>
    @endif

    @if ($retards->isEmpty() && $rendezVous->isEmpty() && $rappels->isEmpty())
        {{-- Une bonne nouvelle, pas un écran cassé (§8) : c'est le cas normal du
             commercial qui improvise sa journée. --}}
        <x-etat-vide titre="Rien à rattraper">
            <x-slot:icone>
                <x-icone-relance name="journee" class="h-9 w-9" />
            </x-slot:icone>
            {{-- Le mot au PLURIEL : « les » est invariable en genre, là où
                 « une {mot} » s'accorderait (Phase 11 §2.4). --}}
            Aucune relance aujourd'hui. Sur le terrain, ajoutez les {{ $motCibles }} que vous visitez.
        </x-etat-vide>
    @else
        <x-groupe-relances titre="En retard" :relances="$retards" ton="retard" />
        <x-groupe-relances titre="Rendez-vous" :relances="$rendezVous" ton="rdv" />
        <x-groupe-relances titre="À faire aujourd'hui" :relances="$rappels" ton="rappel" />

        {{-- Les deux panneaux, uniques pour l'écran. Rien à ouvrir quand il n'y a
             aucune carte : ils ne sont pas rendus dans l'état vide. --}}
        <x-panneau-relance-faite />
        <x-panneau-report :raccourcis="$raccourcis" />
    @endif
</div>
@endsection
