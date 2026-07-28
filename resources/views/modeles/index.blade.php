@extends('layouts.invite')

@section('title', 'Mes modèles')

@section('content')
{{--
    « Mes modèles » (maquette 6) — la gestion à FROID.

    On y vient depuis le Profil, jamais depuis la barre du bas : ranger ses
    modèles est un réglage occasionnel, pas une des quatre choses qu'on fait
    tous les jours. La porte principale de création reste la case de l'écran
    d'écriture (§3.4) ; le « + » d'ici est la seconde.

    Les modèles sont PERSONNELS : cette liste ne montre que les siens, et rien
    n'indique que d'autres existent ailleurs.
--}}
<div class="flex min-h-screen flex-col">
    <x-entete titre="Mes modèles" :retour="route('profil')" />

    <div class="relative flex-1 p-4 pb-[110px]">
        @if (session('status'))
            <div class="mb-3.5">
                <x-alerte variante="succes">
                    @switch(session('status'))
                        @case('modele-cree') Modèle enregistré. @break
                        @case('modele-modifie') Modèle mis à jour. @break
                        @case('modele-supprime') Modèle supprimé. @break
                        @default {{ session('status') }}
                    @endswitch
                </x-alerte>
            </div>
        @endif

        @forelse ($modeles as $modele)
            <x-carte-modele :modele="$modele" class="mb-2.5">
                <x-slot:action>
                    <div x-data="{ actions: false }" class="relative">
                        <button type="button" x-on:click="actions = !actions"
                                class="flex min-h-tactile w-10 items-start justify-center text-xl text-taupe-clair"
                                aria-label="Actions">&#8943;</button>
                        <div x-show="actions" x-cloak x-on:click.outside="actions = false"
                             class="absolute right-0 top-11 z-10 w-56 overflow-hidden rounded-lg border border-bord bg-white shadow-[0_12px_32px_rgba(28,43,58,.16)]">
                            <a href="{{ route('modeles.edit', $modele) }}"
                               class="flex min-h-tactile items-center px-5 py-3 text-left text-base">Modifier</a>
                            <form method="POST" action="{{ route('modeles.destroy', $modele) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="flex min-h-tactile w-full items-center border-t border-sep px-5 py-3 text-left text-base font-medium text-rouge">
                                    Supprimer
                                </button>
                            </form>
                        </div>
                    </div>
                </x-slot:action>
            </x-carte-modele>
        @empty
            <x-etat-vide titre="Aucun modèle">
                <x-slot:icone>
                    <x-icone-email name="feuille" class="h-9 w-9" />
                </x-slot:icone>
                Vos modèles naissent de l'usage : écrivez un email depuis une fiche,
                puis cochez « Enregistrer ce texte comme modèle ».
            </x-etat-vide>
        @endforelse

        {{-- Bouton flottant : le seul endroit du produit où l'amber sert. --}}
        <a href="{{ route('modeles.create') }}"
           class="fixed bottom-5 right-5 flex h-[60px] w-[60px] items-center justify-center rounded-full bg-amber text-[34px] leading-none text-white shadow-[0_8px_24px_rgba(28,43,58,.28)]"
           aria-label="Nouveau modèle">+</a>
    </div>
</div>
@endsection
