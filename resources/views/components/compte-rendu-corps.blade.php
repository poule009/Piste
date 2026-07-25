@props([
    'mixte' => false,          // sélecteur visite/appel affiché (mode mixte, §3.4)
    'statuts',                 // cas StatutContact à proposer
    'durees',                  // cas DureeEssai pour l'encart d'essai
    'interlocuteurs',          // interlocuteurs connus du contact (peut être vide)
])

{{--
    LE corps du compte-rendu (§8), partagé entre la création enchaînée d'une
    pharmacie et le compte-rendu depuis une fiche. L'ordre suit celui du geste du
    commercial : ce que j'ai fait → qui j'ai vu → où ça en est → quand je repasse.
    Tout est déplié : sur le terrain, l'ennemi n'est pas la longueur mais le nombre
    de gestes.

    La portée Alpine (type, statut, interlocuteurChoix, dureeEssai, estEssai) est
    fournie par la PAGE hôte, pour que ce corps serve aussi bien à un x-data dédié
    qu'à celui, plus large, de la création de contact.
--}}

{{-- Date d'événement : pré-remplie à aujourd'hui, non affichée ici (absente de la
     maquette de saisie ; elle ne se corrige que depuis l'écran de modification,
     §3.9). Transmise pour que le serveur date la ligne. --}}
<input type="hidden" name="date_evenement" value="{{ old('date_evenement', now()->toDateString()) }}">

{{-- 1 — Ce que j'ai fait --}}
<x-selecteur-type :mixte="$mixte" />

<div class="mb-[22px]">
    <label for="cr-note" class="mb-2 block text-sm font-semibold">Note</label>
    <textarea id="cr-note" name="note" rows="4" placeholder="Ce qui s'est dit, ce qu'elle demande…"
              class="min-h-24 w-full resize-none rounded-md bg-white px-4 py-3.5 text-base leading-normal text-navy placeholder:text-taupe-clair outline-none focus:outline-2 focus:outline-navy focus:-outline-offset-2 {{ $errors->has('note') ? 'border-2 border-rouge' : 'border border-bord' }}">{{ old('note') }}</textarea>
    @error('note')
        <p class="mt-2 text-sm font-medium text-rouge" role="alert">{{ $message }}</p>
    @enderror
</div>

{{-- 2 — Qui j'ai vu --}}
<x-selecteur-interlocuteur :interlocuteurs="$interlocuteurs" />

{{-- 3 — Où ça en est (+ encart d'essai sous la grille) --}}
<x-selecteur-statut :statuts="$statuts" />
<x-encart-essai :durees="$durees" />

{{-- 4 — Quand je repasse (facultatif) --}}
<div class="mb-[22px] mt-[22px]">
    <p class="mb-2.5 text-[13px] font-semibold uppercase tracking-wide text-taupe">
        Quand je repasse <span class="font-normal normal-case tracking-normal text-taupe-clair">· facultatif</span>
    </p>
    <div class="flex gap-2">
        <input type="date" name="relance_date" value="{{ old('relance_date') }}" min="{{ now()->toDateString() }}"
               class="h-14 flex-1 rounded-md bg-white px-4 font-mono text-base text-navy outline-none focus:outline-2 focus:outline-navy focus:-outline-offset-2 {{ $errors->has('relance_date') ? 'border-2 border-rouge' : 'border border-bord' }}">
        <input type="text" name="relance_motif" value="{{ old('relance_motif') }}" placeholder="Motif" maxlength="120"
               class="h-14 rounded-md border border-bord bg-white px-4 text-base text-navy placeholder:text-taupe-clair outline-none focus:outline-2 focus:outline-navy focus:-outline-offset-2"
               style="flex:1.4">
    </div>
    @error('relance_date')
        <p class="mt-2 text-sm font-medium text-rouge" role="alert">{{ $message }}</p>
    @enderror
</div>
