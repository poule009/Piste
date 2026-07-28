@extends('layouts.invite')

@section('title', 'Email')

@section('content')
{{--
    L'écran d'écriture (maquette 3) — le seul endroit où le texte existe encore
    dans Piste.

    Le bouton n'envoie RIEN : il ouvre un lien `mailto:`, et l'application mail
    du téléphone prend le relais, depuis l'adresse personnelle du commercial
    (§2). C'est pour cela que l'aide sous le bouton le dit en toutes lettres :
    croire que Piste a envoyé le mail, et ne pas le confirmer dans son app, est
    l'erreur qui coûterait le plus cher.

    Deux constructions du même lien, volontairement :
      - CÔTÉ SERVEUR (`$mailto`), rendu dans le href. C'est le point de vérité,
        c'est ce qui part si le texte n'est pas retouché, et c'est ce qu'un test
        vérifie.
      - CÔTÉ CLIENT, recalculé à chaque frappe par Alpine — sans quoi éditer le
        sujet ou le message ne changerait rien à ce qui s'ouvre. Les deux suivent
        la même règle d'encodage (RFC 3986).
--}}
<div x-data="ecritureEmail({
        sujet: @js($sujet),
        corps: @js($corps),
        destinataire: @js($destinataire->email),
        urlModeles: @js(route('modeles.store')),
        csrf: @js(csrf_token()),
     })"
     class="flex min-h-screen flex-col">

    <div class="flex shrink-0 items-center gap-1 bg-navy py-3.5 pl-2 pr-4 text-white">
        <a href="{{ route('emails.choix', $contact) }}"
           class="flex min-h-tactile w-12 shrink-0 items-center justify-center text-[26px] leading-none"
           aria-label="Retour">&#8249;</a>
        <div class="min-w-0">
            <h2 class="truncate font-title text-[21px] font-bold leading-none">Email</h2>
            <p class="mt-[3px] truncate font-mono text-[13px] text-white/60">{{ $modele?->nom ?? $contact->nom }}</p>
        </div>
    </div>

    <div class="flex-1 px-[18px] py-[18px] pb-[170px]">

        {{-- Destinataire résolu : on écrit à quelqu'un, pas à une adresse. --}}
        <div class="mb-4 flex items-center gap-2.5 rounded-md border border-bord bg-white px-4 py-3">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-creme-fonce font-title text-base text-taupe">
                {{ mb_strtoupper(mb_substr($destinataire->nom, 0, 1)) }}
            </span>
            <span class="min-w-0">
                <span class="block truncate text-[15px] font-semibold">{{ $destinataire->nom }}</span>
                <span class="mt-px block truncate font-mono text-[13px] text-taupe">{{ $destinataire->email }}</span>
            </span>
        </div>

        {{-- Variable connue restée sans valeur (§3.3, §7) : signalée, JAMAIS
             bloquante. Elle est visible telle quelle dans le texte ci-dessous ;
             cet encart dit seulement où regarder. --}}
        @if ($trous->isNotEmpty())
            <div class="mb-4">
                <x-alerte variante="neutre" titre="Un blanc à compléter">
                    {{ $trous->implode(', ') }} n'a pas pu être rempli. Corrigez le texte avant d'ouvrir votre app mail.
                </x-alerte>
            </div>
        @endif

        <label for="sujet" class="mb-2 block text-sm font-semibold">Sujet</label>
        <input id="sujet" type="text" x-model="sujet" value="{{ $sujet }}" maxlength="200"
               class="h-14 w-full rounded-md border border-bord bg-white px-4 text-base text-navy outline-none placeholder:text-taupe-clair focus:outline-2 focus:-outline-offset-2 focus:outline-navy"
               placeholder="Ex. Suite à notre rencontre">

        <label for="corps" class="mb-2 mt-4 block text-sm font-semibold">Message</label>
        <textarea id="corps" x-model="corps" rows="10" maxlength="4000"
                  class="min-h-[200px] w-full resize-none rounded-md border border-bord bg-white px-4 py-3.5 text-base leading-relaxed text-navy outline-none placeholder:text-taupe-clair focus:outline-2 focus:-outline-offset-2 focus:outline-navy"
                  placeholder="Bonjour…">{{ $corps }}</textarea>

        {{-- LA porte principale de création d'un modèle (§3.4) : le modèle naît
             de l'usage, pas d'un formulaire vide qu'on irait remplir un jour.

             Le texte est enregistré TEL QU'ÉCRIT — « Fatou Ndiaye » n'est pas
             re-transformé en {interlocuteur}. Deviner ce que l'utilisateur
             voulait généraliser produirait des modèles faux ; il ajuste les
             variables depuis « Mes modèles » s'il le souhaite. Le nom est repris
             du sujet, pour ne rien demander de plus au moment où il a la tête à
             son mail.

             L'enregistrement part en arrière-plan : cocher ne doit pas quitter
             l'écran, l'utilisateur n'a pas fini. --}}
        <label class="mt-1 flex min-h-tactile cursor-pointer items-center gap-3">
            <input type="checkbox" x-on:change="enregistrerModele($event)"
                   x-bind:disabled="modeleEnregistre"
                   class="h-[22px] w-[22px] accent-navy">
            <span class="text-[15px]" x-text="modeleEnregistre ? 'Modèle enregistré' : 'Enregistrer ce texte comme modèle'">
                Enregistrer ce texte comme modèle
            </span>
        </label>

        <p x-show="erreurModele" x-cloak class="mt-1 text-sm font-medium text-rouge" role="alert"
           x-text="erreurModele"></p>
    </div>

    {{-- Barre basse : le dernier geste de l'écran. --}}
    <div class="fixed inset-x-0 bottom-0 mx-auto w-full max-w-md bg-gradient-to-t from-creme from-[72%] px-4 pb-4 pt-3">
        <a href="{{ $mailto }}" x-bind:href="mailto"
           x-on:click="consigne = true"
           class="flex h-14 w-full items-center justify-center gap-2 rounded-md bg-navy px-4 text-[17px] font-semibold text-white">
            <x-icone-email name="enveloppe" class="h-5 w-5" />
            Ouvrir dans mon app mail
        </a>
        <p class="mt-2 text-center text-sm leading-relaxed text-taupe">
            Le message s'ouvre dans votre application mail, déjà rempli. Vous l'envoyez de là.
        </p>
    </div>

    {{-- Proposition de consigner (maquette 5). Elle monte au retour du tap sur
         le bouton : c'est le seul signal dont Piste dispose — il ne sait pas si
         le mail est parti (§2). Refuser ne laisse AUCUNE trace et aucun état à
         réconcilier : rien n'avait été ouvert côté base. --}}
    <div x-show="consigne" x-cloak x-transition.opacity x-on:click.self="consigne = false"
         class="fixed inset-0 z-40 flex items-end bg-navy/45">
        <div class="max-h-[88%] w-full overflow-y-auto rounded-t-[20px] bg-creme px-4 pb-5 pt-2">
            <div class="mx-auto mb-4 mt-1.5 h-[5px] w-11 rounded-full bg-bord" aria-hidden="true"></div>

            <h3 class="font-title text-[21px] font-bold">Email envoyé ?</h3>
            <p class="mb-[18px] mt-1 text-sm text-taupe">
                Notez-le dans l'historique pour garder la trace de votre suivi.
            </p>

            <form method="POST" action="{{ route('emails.consigner', $contact) }}" class="mb-2.5">
                @csrf
                <input type="hidden" name="interlocuteur" value="{{ $destinataire->id }}">
                <button type="submit"
                        class="flex min-h-[60px] w-full items-center gap-3.5 rounded-md border border-bord bg-white px-[18px] py-3 text-left">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-vert-doux text-vert">
                        <x-icone-email name="coche" class="h-5 w-5" />
                    </span>
                    <span>
                        <span class="block text-base font-semibold">Oui, consigner l'envoi</span>
                        <span class="mt-px block text-[13px] leading-relaxed text-taupe">
                            Ajoute une ligne « Email envoyé à {{ $destinataire->nom }} » et propose une relance de suivi
                        </span>
                    </span>
                </button>
            </form>

            <a href="{{ route('contacts.show', $contact) }}"
               class="flex min-h-tactile w-full items-center justify-center rounded-md border border-dashed border-bord bg-white px-4 text-base font-semibold">
                Pas maintenant
            </a>
        </div>
    </div>
</div>

@include('emails._script')
@endsection
