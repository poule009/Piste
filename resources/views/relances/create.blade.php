@extends('layouts.invite')

@section('title', 'Programmer une relance')

@section('content')
{{--
    Relance directe depuis la fiche (§3.6) — pour un simple rappel, sans échange
    à noter. Trois champs seulement : quand, éventuellement à quelle heure, et
    pourquoi.

    Le formulaire vit dans [[relances._formulaire]] depuis la Phase 12 (§3) : le
    même partiel remplit la modale ouverte depuis le panneau de détail sur grand
    écran.
--}}
<div class="flex shrink-0 items-center gap-1 bg-navy py-3.5 pl-2 pr-4 text-white">
    <a href="{{ route('contacts.show', $contact) }}"
       class="flex min-h-tactile w-12 shrink-0 items-center justify-center text-[26px] leading-none"
       aria-label="Retour">&#8249;</a>
    <div class="min-w-0">
        <h2 class="truncate font-title text-[21px] font-bold leading-none">Programmer une relance</h2>
        <p class="mt-[3px] truncate font-mono text-[13px] text-white/60">{{ $contact->nom }}</p>
    </div>
</div>

<div class="flex-1 px-[18px] py-6">
    {{-- Arrivée depuis « Oui, consigner l'envoi » (Phase 6 §3.2) : la ligne est
         déjà dans l'historique, on enchaîne sur la suite naturelle du geste —
         « je repasse quand ? ». Rien n'oblige à programmer : quitter cet écran
         laisse la consignation en place. --}}
    @if (session('status') === 'email-consigne')
        <div class="mb-5">
            <x-alerte variante="succes" titre="Envoi consigné">
                Programmez une relance de suivi, ou revenez à la fiche.
            </x-alerte>
        </div>
    @endif

    @include('relances._formulaire')
</div>
@endsection
