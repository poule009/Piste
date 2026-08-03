@props([
    // Entrée active : 'journee' | 'contacts' | 'carte' | 'profil'
    'actif' => 'journee',
])

{{--
    LA NAV VERTICALE DES ÉCRANS DE L'AGENT (Phase 12 §2.2).

    Les MÊMES quatre entrées que la barre du bas, dans le MÊME ordre, avec les
    mêmes icônes : sur grand écran, elles passent simplement de l'horizontale à
    la verticale. Rien n'est ajouté au passage — un écran plus large n'est pas
    une raison de proposer davantage de destinations.

    Comme la barre du bas, l'entrée Carte disparaît pour les commerciaux
    exclusivement téléphone (Phase 7 §2) : même règle, calculée au même endroit
    du modèle.

    « Espace Responsable » vit sous une séparation, en bas et en petit : c'est un
    changement de contexte, pas une cinquième destination du quotidien. Il mène
    à la nav du mode pilotage (Phase 8), qui ramène ici par « Retour à mes
    pistes ». À aucun moment les deux jeux d'entrées ne coexistent à l'écran.

    Cette colonne ne s'affiche qu'au-dessus de 900px : en dessous, la barre du
    bas reste la seule navigation, inchangée.
--}}
@php
    $utilisateur = auth()->user();
    $carteVisible = $utilisateur?->mode_travail?->carteVisible() ?? true;

    $entrees = array_values(array_filter([
        ['cle' => 'journee', 'libelle' => 'Ma journée', 'url' => route('ma-journee'), 'icone' => 'journee'],
        ['cle' => 'contacts', 'libelle' => 'Contacts', 'url' => route('contacts.index'), 'icone' => 'contacts'],
        ['cle' => 'carte', 'libelle' => 'Carte', 'url' => route('carte'), 'icone' => 'carte', 'visible' => $carteVisible],
        ['cle' => 'profil', 'libelle' => 'Profil', 'url' => route('profil'), 'icone' => 'profil'],
    ], fn (array $entree) => $entree['visible'] ?? true));
@endphp

<x-nav-verticale {{ $attributes->merge(['class' => 'hidden bureau:flex']) }}>
    @foreach ($entrees as $entree)
        <x-nav-entree :href="$entree['url']" :actif="$actif === $entree['cle']">
            <x-nav-icon :name="$entree['icone']" />
            {{ $entree['libelle'] }}
        </x-nav-entree>
    @endforeach

    @if ($utilisateur?->estResponsable())
        <div class="mx-5 my-3.5 h-px bg-white/10" aria-hidden="true"></div>

        <a href="{{ route('responsable.tableau-de-bord') }}"
           class="flex min-h-tactile items-center px-5 text-[13px] text-white/55 hover:text-white">
            &rarr;&nbsp; Espace Responsable
        </a>
    @endif
</x-nav-verticale>
