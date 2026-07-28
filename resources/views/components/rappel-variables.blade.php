@props([
    'variables',
    'cible' => 'corps',     // id du champ où insérer
])

{{--
    Les variables disponibles, rappelées sous le champ du message (maquette 7).

    TROIS, pas davantage (§3.3). La liste vient du service de préparation, point
    de vérité unique : elle ne peut donc pas se désynchroniser de ce qui est
    réellement résolu à l'envoi — un rappel qui annoncerait une quatrième
    variable non résolue serait pire que pas de rappel du tout.

    Toucher une pastille l'insère au point d'insertion. C'est un confort, pas un
    passage obligé : les variables restent tapables à la main, et un texte sans
    aucune variable est un modèle parfaitement valide.
--}}
<div class="mt-2 flex flex-wrap gap-2" x-data>
    @foreach ($variables as $variable)
        <button type="button"
                x-on:click="
                    const champ = document.getElementById('{{ $cible }}');
                    if (! champ) return;
                    const jeton = '{{ '{'.$variable.'}' }}';
                    const debut = champ.selectionStart ?? champ.value.length;
                    const fin = champ.selectionEnd ?? champ.value.length;
                    champ.value = champ.value.slice(0, debut) + jeton + champ.value.slice(fin);
                    champ.dispatchEvent(new Event('input'));
                    champ.focus();
                    champ.selectionStart = champ.selectionEnd = debut + jeton.length;
                "
                class="inline-flex min-h-tactile items-center rounded-full bg-creme-fonce px-4 font-mono text-[13px] text-taupe">
            {{ '{'.$variable.'}' }}
        </button>
    @endforeach
</div>
