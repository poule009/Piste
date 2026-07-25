@extends('layouts.invite')

@section('title', 'Modifier')

@php
    $mixte = auth()->user()->mode_travail === \App\Enums\ModeTravail::Mixte;

    // Heures restantes avant que la ligne ne se fige (§3.10), pour le bandeau.
    $limite = $interaction->created_at->copy()->addHours((int) config('piste.delai_correction_heures', 48));
    $heuresRestantes = max(0, (int) floor(now()->diffInHours($limite, false)));

    // Statut pré-sélectionné : celui que la ligne a fixé, sinon le statut courant.
    $statutDefaut = old('statut', $interaction->statut_resultant?->value ?? $contact->statut->value);

    $statuts = \App\Enums\StatutContact::cases();
@endphp

@section('content')
    <x-entete titre="Modifier" :retour="route('contacts.show', $contact)" petit />

    <div class="flex-1 px-6 py-6"
         x-data="compteRenduData({
            typeDefaut: '{{ old('type', $interaction->type->value) }}',
            statutDefaut: '{{ $statutDefaut }}',
            interlocuteurDefaut: '{{ old('interlocuteur_id', $interaction->interlocuteur_id ?? '') }}',
         })">

        <p class="mb-4 font-title text-[19px] font-bold">{{ $contact->nom }}</p>

        <div class="mb-5">
            <x-alerte variante="neutre">
                Modifiable encore {{ $heuresRestantes }} h. Passé ce délai, cette ligne sera figée
                dans l'historique et se corrigera par ajout.
            </x-alerte>
        </div>

        <form method="POST" action="{{ route('interactions.update', $interaction) }}">
            @csrf
            @method('PATCH')

            {{-- Ce que j'ai fait --}}
            <x-selecteur-type :mixte="$mixte" />

            {{-- Date de l'événement : modifiable (§3.9), jamais dans le futur. --}}
            <div class="mb-[22px]">
                <label for="ev-date" class="mb-2 block text-sm font-semibold">Date de l'événement</label>
                <input id="ev-date" type="date" name="date_evenement" max="{{ now()->toDateString() }}"
                       value="{{ old('date_evenement', $interaction->date_evenement->toDateString()) }}"
                       class="h-14 w-full rounded-md bg-white px-4 font-mono text-base text-navy outline-none focus:outline-2 focus:outline-navy focus:-outline-offset-2 {{ $errors->has('date_evenement') ? 'border-2 border-rouge' : 'border border-bord' }}">
                <p class="mt-2 text-sm text-taupe">À corriger si l'événement a eu lieu un autre jour.</p>
                @error('date_evenement')
                    <p class="mt-2 text-sm font-medium text-rouge" role="alert">{{ $message }}</p>
                @enderror
            </div>

            {{-- Note --}}
            <div class="mb-[22px]">
                <label for="ev-note" class="mb-2 block text-sm font-semibold">Note</label>
                <textarea id="ev-note" name="note" rows="4"
                          class="min-h-24 w-full resize-none rounded-md bg-white px-4 py-3.5 text-base leading-normal text-navy outline-none focus:outline-2 focus:outline-navy focus:-outline-offset-2 {{ $errors->has('note') ? 'border-2 border-rouge' : 'border border-bord' }}">{{ old('note', $interaction->note) }}</textarea>
                @error('note')
                    <p class="mt-2 text-sm font-medium text-rouge" role="alert">{{ $message }}</p>
                @enderror
            </div>

            {{-- Qui j'ai vu : choix parmi les interlocuteurs connus, ou personne.
                 La création d'un interlocuteur ne se fait pas en correction. --}}
            <div class="mb-[22px]">
                <p class="mb-2.5 text-[13px] font-semibold uppercase tracking-wide text-taupe">Qui j'ai vu</p>
                <input type="hidden" name="interlocuteur_id" x-bind:value="interlocuteurChoix">
                <div class="flex flex-col gap-2">
                    <label class="flex min-h-tactile cursor-pointer items-center gap-3 rounded-md border bg-white px-3.5 py-2.5"
                           x-bind:class="interlocuteurChoix === '' ? 'border-2 border-navy bg-navy/5' : 'border-bord'">
                        <input type="radio" name="_interlocuteur_ui" value="" x-model="interlocuteurChoix" class="h-5 w-5 shrink-0 accent-navy">
                        <span class="text-[15px] text-taupe">Personne en particulier</span>
                    </label>
                    @foreach ($interlocuteurs as $i)
                        <label class="flex min-h-tactile cursor-pointer items-center gap-3 rounded-md border bg-white px-3.5 py-2.5"
                               x-bind:class="interlocuteurChoix === '{{ $i->id }}' ? 'border-2 border-navy bg-navy/5' : 'border-bord'">
                            <input type="radio" name="_interlocuteur_ui" value="{{ $i->id }}" x-model="interlocuteurChoix" class="h-5 w-5 shrink-0 accent-navy">
                            <span class="min-w-0">
                                <span class="block font-title text-base font-bold leading-tight">{{ $i->nom }}</span>
                                @if ($i->poste)
                                    <span class="mt-0.5 block text-[13px] text-taupe">{{ $i->poste }}</span>
                                @endif
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>

            {{-- Où ça en est --}}
            <x-selecteur-statut :statuts="$statuts" />

            <x-bouton type="submit">Enregistrer les modifications</x-bouton>
        </form>
    </div>

    @include('comptes-rendus._script')
@endsection
