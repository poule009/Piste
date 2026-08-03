{{--
    ===================================================================
     LE PANNEAU DE DÉTAIL DU MAÎTRE-DÉTAIL (Phase 12 §2.4)
    ===================================================================

    La moitié droite de l'écran Contacts au-dessus de 900px : la fiche du
    contact choisi dans la liste de gauche. C'est aussi le FRAGMENT que le JS
    récupère quand on change de sélection, ce qui évite de recharger la liste,
    la recherche et le filtre pour lire une autre fiche.

    Le contenu de la fiche n'est pas réécrit ici : c'est [[contacts._fiche]],
    celui-là même que sert l'écran plein sur téléphone.

    ---------------------------------------------------------------------
     `contents` — pourquoi cette enveloppe transparente
    ---------------------------------------------------------------------

    Les modales sont `fixed`, mais un ancêtre en `display:none` les masquerait
    quand même. Si la colonne de détail portait elle-même le `hidden` du
    téléphone, une fenêtre réduite EN COURS DE SAISIE ferait disparaître le
    formulaire ouvert, et la saisie avec (§5). L'enveloppe est donc transparente
    à la mise en page (`contents`), le `hidden` ne porte que sur la colonne, et
    les modales lui échappent : sous le seuil, elles retombent en plein écran
    sans rien réinitialiser.

    ---------------------------------------------------------------------
     PREMIÈRE VISITE : ÉTAT VIDE, PAS DE SÉLECTION AUTOMATIQUE
    ---------------------------------------------------------------------

    Le brief laisse le choix (§5), en demandant de le trancher et de l'écrire :
    à l'ouverture de /contacts, AUCUN contact n'est sélectionné et le panneau
    invite à en choisir un. Sélectionner d'office le premier de la liste ferait
    croire à une fiche mise en avant — la plus urgente ? la plus récente ? —
    alors que ce n'est que le premier du tri courant, et ferait payer une
    requête de fiche à chaque affichage de la liste.

    Variables attendues : $contact (null = aucune sélection) et, quand il n'est
    pas null, les variables de [[contacts._fiche]] plus celles des deux modales.
--}}
@php
    // Un enregistrement refusé revient sur la liste par le référent (le
    // navigateur est sur /contacts?selection=…) : on rouvre alors la modale que
    // l'utilisateur avait sous les yeux, avec sa saisie et ses erreurs.
    $modaleAOuvrir = $errors->any() ? old('formulaire') : null;
@endphp

<div class="contents"
     x-data="{ modale: @js($modaleAOuvrir) }"
     x-on:keydown.escape.window="modale = null">

    {{-- Les liens `data-modale` de la fiche (compte-rendu, relance) sont
         interceptés ICI, à la racine du panneau : le formulaire prend le centre
         de l'écran au lieu de remplacer la fiche qu'on vient de lire (§2.5).

         `.prevent` ne s'applique qu'à ces liens-là ; tout le reste de la fiche —
         téléphone, itinéraire, interlocuteurs, historique — navigue comme avant.
         Sur téléphone cette colonne n'est jamais affichée, donc jamais cliquée :
         les mêmes liens y mènent aux écrans pleins des Phases 4 et 5. --}}
    <div class="hidden min-w-0 bureau:block bureau:flex-1 bureau:overflow-y-auto"
         x-on:click="
             const lien = $event.target.closest('[data-modale]');
             if (lien) { $event.preventDefault(); modale = lien.dataset.modale; }
         ">
        @if ($contact === null)
            <div class="flex h-full flex-col items-center justify-center px-8 py-16 text-center">
                <h2 class="font-title text-[21px] font-bold">Choisissez une fiche</h2>
                <p class="mt-2 max-w-[280px] text-[15px] leading-relaxed text-taupe">
                    Sélectionnez {{ $motCible }} dans la liste pour voir son historique et ses interlocuteurs.
                </p>
            </div>
        @else
            {{-- Les actions de fiche — modifier, supprimer — restent atteignables
                 ici comme sur l'écran plein : le panneau porte la fiche COMPLÈTE
                 (§2.4), pas un extrait. --}}
            <div x-data="{ menu: false, confirmer: false }" class="relative">
                <div class="absolute right-2 top-2 z-20">
                    <button type="button" x-on:click="menu = ! menu"
                            class="flex min-h-tactile w-11 items-center justify-center text-2xl leading-none text-taupe"
                            aria-label="Actions">&#8943;</button>
                    <div x-show="menu" x-cloak x-on:click.outside="menu = false"
                         class="absolute right-0 top-12 z-20 w-60 overflow-hidden rounded-lg border border-bord bg-white text-navy shadow-[0_12px_32px_rgba(28,43,58,.16)]">
                        <a href="{{ route('contacts.edit', $contact) }}"
                           class="flex min-h-tactile items-center px-5 py-3 text-base">Modifier la fiche</a>
                        <button type="button" x-on:click="menu = false; confirmer = true"
                                class="flex min-h-tactile w-full items-center border-t border-sep px-5 py-3 text-left text-base font-medium text-rouge">
                            Supprimer la fiche
                        </button>
                    </div>
                </div>

                @include('contacts._fiche')

                {{-- Même confirmation que sur l'écran plein (Phase 3 §3.7) : elle
                     nomme le contact et annonce ce qui disparaît avec lui. --}}
                <x-modale x-show="confirmer" x-on:click.self="confirmer = false"
                          titre="Supprimer {{ $contact->nom }} ?">
                    <p class="mb-5 text-[15px] leading-relaxed text-taupe">
                        {{ $totalInteractions }} {{ \Illuminate\Support\Str::plural('ligne', $totalInteractions) }} d'historique,
                        {{ $contact->interlocuteurs->count() }} {{ \Illuminate\Support\Str::plural('interlocuteur', $contact->interlocuteurs->count()) }}
                        et {{ $contact->taches_count }} {{ \Illuminate\Support\Str::plural('relance', $contact->taches_count) }}
                        seront masqués en même temps.
                    </p>
                    <form method="POST" action="{{ route('contacts.destroy', $contact) }}" class="mb-2.5">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                class="flex h-14 w-full items-center justify-center rounded-md border border-rouge bg-white px-4 text-base font-semibold text-rouge">
                            Supprimer
                        </button>
                    </form>
                    <x-bouton variante="secondaire" type="button" x-on:click="confirmer = false">Annuler</x-bouton>
                </x-modale>
            </div>
        @endif
    </div>

    @if ($contact !== null)
        {{-- ============== LES DEUX FORMULAIRES EN MODALE (§2.5) ==============

             Hors de la colonne, donc hors de son `hidden` : une fenêtre réduite
             pendant la saisie fait passer la modale en plein écran, elle ne la
             démonte pas, et rien de ce qui a été tapé n'est perdu (§5). --}}
        <x-modale x-show="modale === 'compte-rendu'" x-on:click.self="modale = null"
                  titre="Compte-rendu" :sous="$contact->nom">
            @include('comptes-rendus._formulaire', ['correctionDe' => null, 'relance' => null])
        </x-modale>

        <x-modale x-show="modale === 'relance'" x-on:click.self="modale = null"
                  titre="Programmer une relance" :sous="$contact->nom">
            @include('relances._formulaire')
        </x-modale>
    @endif
</div>
