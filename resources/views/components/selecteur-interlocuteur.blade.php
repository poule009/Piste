@props([
    'interlocuteurs',   // interlocuteurs connus du contact (peut être vide)
])

@php
    // Pharmacie déjà connue → on choisit ; pharmacie nouvelle ou fiche sans
    // interlocuteur → champs de création ouverts d'emblée (§3.7).
    $avecChoix = $interlocuteurs->isNotEmpty();
@endphp

{{--
    « Qui j'ai vu » (§3.7). On ne ressaisit jamais une personne déjà enregistrée :
    on la désigne. Le choix pilote un unique champ caché `interlocuteur_id` ; le
    bloc de création n'envoie `nouvel_interlocuteur[...]` que lorsqu'aucun existant
    n'est sélectionné. Portée Alpine attendue : `interlocuteurChoix`.
--}}
<div class="mb-[22px]">
    <p class="mb-2.5 text-[13px] font-semibold uppercase tracking-wide text-taupe">Qui j'ai vu</p>

    {{-- Un seul champ transmis : l'existant choisi, ou rien si on crée / ne vise
         personne. --}}
    <input type="hidden" name="interlocuteur_id"
           x-bind:value="interlocuteurChoix !== 'nouveau' ? interlocuteurChoix : ''">

    @if ($avecChoix)
        <div class="flex flex-col gap-2">
            @foreach ($interlocuteurs as $i)
                <label class="flex min-h-tactile cursor-pointer items-center gap-3 rounded-md border bg-white px-3.5 py-2.5"
                       x-bind:class="interlocuteurChoix === '{{ $i->id }}' ? 'border-2 border-navy bg-navy/5' : 'border-bord'">
                    <input type="radio" name="_interlocuteur_ui" value="{{ $i->id }}" x-model="interlocuteurChoix"
                           class="h-5 w-5 shrink-0 accent-navy">
                    <span class="min-w-0">
                        <span class="block font-title text-base font-bold leading-tight">{{ $i->nom }}</span>
                        @if ($i->poste || $loop->first)
                            <span class="mt-0.5 block text-[13px] text-taupe">{{ collect([$i->poste, $loop->first ? 'vu la dernière fois' : null])->filter()->implode(' · ') }}</span>
                        @endif
                    </span>
                </label>
            @endforeach
        </div>

        <button type="button" x-on:click="interlocuteurChoix = 'nouveau'"
                class="mt-2 flex min-h-tactile w-full items-center gap-2 rounded-md border border-dashed border-bord px-3.5 py-2.5 text-[15px] font-semibold text-navy">
            <span class="text-xl leading-none">+</span> Une autre personne
        </button>
    @endif

    {{-- Champs de création. Ouverts d'emblée pour une pharmacie nouvelle ; dépliés
         par « Une autre personne » sinon. --}}
    <div class="{{ $avecChoix ? 'mt-3' : '' }}" @if ($avecChoix) x-show="interlocuteurChoix === 'nouveau'" x-cloak @endif>
        @php
            $champBase = 'h-14 w-full rounded-md bg-white px-4 text-base text-navy placeholder:text-taupe-clair outline-none focus:outline-2 focus:outline-navy focus:-outline-offset-2';
        @endphp

        <div class="mb-4">
            <label for="il-nom" class="mb-2 block text-sm font-semibold">Nom</label>
            <input id="il-nom" type="text" name="nouvel_interlocuteur[nom]" value="{{ old('nouvel_interlocuteur.nom') }}"
                   placeholder="Prénom et nom"
                   class="{{ $champBase }} {{ $errors->has('nouvel_interlocuteur.nom') ? 'border-2 border-rouge' : 'border border-bord' }}">
            @error('nouvel_interlocuteur.nom')
                <p class="mt-2 text-sm font-medium text-rouge" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="mb-4">
            <label for="il-poste" class="mb-2 block text-sm font-semibold">Poste</label>
            <input id="il-poste" type="text" name="nouvel_interlocuteur[poste]" value="{{ old('nouvel_interlocuteur.poste') }}"
                   placeholder="Ex. Gérante" class="{{ $champBase }} border border-bord">
        </div>

        <div class="mb-4">
            <label for="il-tel" class="mb-2 block text-sm font-semibold">Téléphone</label>
            <input id="il-tel" type="tel" inputmode="tel" name="nouvel_interlocuteur[telephone]" value="{{ old('nouvel_interlocuteur.telephone') }}"
                   placeholder="+221 77 000 00 00" autocapitalize="none" autocorrect="off" spellcheck="false"
                   class="{{ $champBase }} font-mono {{ $errors->has('nouvel_interlocuteur.telephone') ? 'border-2 border-rouge' : 'border border-bord' }}">
            @error('nouvel_interlocuteur.telephone')
                <p class="mt-2 text-sm font-medium text-rouge" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="il-email" class="mb-2 block text-sm font-semibold">Email</label>
            <input id="il-email" type="email" name="nouvel_interlocuteur[email]" value="{{ old('nouvel_interlocuteur.email') }}"
                   placeholder="prenom@pharmacie.sn" autocapitalize="none" autocorrect="off" spellcheck="false"
                   class="{{ $champBase }} font-mono {{ $errors->has('nouvel_interlocuteur.email') ? 'border-2 border-rouge' : 'border border-bord' }}">
            @error('nouvel_interlocuteur.email')
                <p class="mt-2 text-sm font-medium text-rouge" role="alert">{{ $message }}</p>
            @enderror
        </div>
    </div>
</div>
