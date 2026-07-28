@extends('layouts.invite')

@section('title', 'Envoyer un email')

@section('content')
{{--
    Le choix du point de départ (maquette 2), rendu par-dessus la tête de fiche :
    on n'a pas quitté la pharmacie, on lui écrit.

    Deux états selon ce qu'on sait déjà du destinataire (§3.5) :
      - il est connu (une seule adresse, ou déjà choisi) → les modèles ;
      - plusieurs adresses possibles → on demande d'abord à qui.
    Le contrôleur a écarté les deux autres cas (aucune adresse, aucun
    interlocuteur) en emmenant ailleurs : ici, il y a toujours quelqu'un à qui
    écrire.
--}}
<div class="flex shrink-0 items-center gap-1 bg-navy py-4 pl-2 pr-4 text-white">
    <a href="{{ route('contacts.show', $contact) }}"
       class="flex min-h-tactile w-12 shrink-0 items-center justify-center text-[26px] leading-none"
       aria-label="Retour">&#8249;</a>
    <h2 class="flex-1 truncate font-title text-[22px] font-bold leading-none">Contact</h2>
</div>

<div class="flex-1">
    <div class="border-b border-bord bg-white px-4 py-5">
        <h1 class="font-title text-[28px] font-bold leading-tight">{{ $contact->nom }}</h1>
        @if ($contact->zone || $contact->adresse)
            <p class="mt-1.5 text-[15px] text-taupe">{{ collect([$contact->zone, $contact->adresse])->filter()->implode(' · ') }}</p>
        @endif
        <x-actions-fiche :contact="$contact" />
    </div>
</div>

@if ($destinataire)
    <x-panneau-choix-modele :contact="$contact" :destinataire="$destinataire" :modeles="$modeles" />
@else
    {{-- Plusieurs personnes joignables : à qui, avant tout le reste. Choisir le
         modèle d'abord obligerait à revenir en arrière pour corriger le
         destinataire, et un mail parti à la mauvaise personne ne se rattrape
         pas. La plus récemment vue est en tête. --}}
    <div class="fixed inset-0 z-40 flex items-end bg-navy/45">
        <div class="max-h-[88%] w-full overflow-y-auto rounded-t-[20px] bg-creme px-4 pb-5 pt-2">
            <div class="mx-auto mb-4 mt-1.5 h-[5px] w-11 rounded-full bg-bord" aria-hidden="true"></div>

            <h3 class="font-title text-[21px] font-bold">À qui écrivez-vous ?</h3>
            <p class="mb-[18px] mt-1 text-sm text-taupe">{{ $contact->nom }}</p>

            @foreach ($destinataires as $personne)
                <a href="{{ route('emails.choix', ['contact' => $contact, 'interlocuteur' => $personne]) }}"
                   class="mb-2.5 flex min-h-[60px] w-full items-center gap-3.5 rounded-md border border-bord bg-white px-4 py-3 text-left">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-creme-fonce font-title text-base text-taupe">
                        {{ mb_strtoupper(mb_substr($personne->nom, 0, 1)) }}
                    </span>
                    <span class="min-w-0">
                        <span class="block truncate text-[15px] font-semibold">{{ $personne->nom }}</span>
                        <span class="mt-px block truncate font-mono text-[13px] text-taupe">{{ $personne->email }}</span>
                    </span>
                </a>
            @endforeach
        </div>
    </div>
@endif
@endsection
