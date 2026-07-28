{{--
    Corps commun de création et d'édition d'un modèle (maquette 7).

    Trois champs, et les variables rappelées sous le message. Rien de plus : un
    modèle est un texte à trous, pas un objet à configurer. Les variables sont
    saisies TELLES QUELLES et ne sont jamais validées — elles ne seront résolues
    qu'à la préparation d'un mail (§3.3).

    Attend : $action, $modele (null en création), $variables, $libelleBouton.
--}}
<form method="POST" action="{{ $action }}" class="pb-[96px]">
    @csrf
    @if ($modele)
        @method('PATCH')
    @endif

    <x-champ name="nom" label="Nom du modèle" :value="$modele?->nom"
             placeholder="Ex. Suivi après visite" maxlength="120"
             hint="Visible par vous seul, pour retrouver le modèle." />

    <x-champ name="sujet" label="Sujet" :value="$modele?->sujet"
             placeholder="Ex. Suite à notre rencontre" maxlength="200" />

    @php $corps = old('corps', $modele?->corps); @endphp

    <label for="corps" class="mb-2 block text-sm font-semibold">Message</label>
    <textarea id="corps" name="corps" rows="7" maxlength="4000"
              @if ($errors->has('corps')) aria-invalid="true" aria-describedby="corps-aide" @endif
              class="min-h-[120px] w-full resize-none rounded-md bg-white px-4 py-3.5 text-base leading-relaxed text-navy outline-none placeholder:text-taupe-clair focus:outline-2 focus:-outline-offset-2 focus:outline-navy {{ $errors->has('corps') ? 'border-2 border-rouge' : 'border border-bord' }}"
              placeholder="Bonjour {interlocuteur}, …">{{ $corps }}</textarea>

    @error('corps')
        <p id="corps-aide" class="mt-2 text-sm font-medium text-rouge" role="alert">{{ $message }}</p>
    @enderror

    <x-rappel-variables :variables="$variables" cible="corps" />

    <p class="mt-2 text-sm leading-relaxed text-taupe">
        Ces variables se remplissent automatiquement à l'envoi. Touchez-en une pour l'insérer.
    </p>

    {{-- Barre basse : l'action de l'écran, toujours atteignable au pouce. --}}
    <div class="fixed inset-x-0 bottom-0 mx-auto w-full max-w-md bg-gradient-to-t from-creme from-[72%] px-4 pb-4 pt-3">
        <x-bouton type="submit">{{ $libelleBouton }}</x-bouton>
    </div>
</form>
