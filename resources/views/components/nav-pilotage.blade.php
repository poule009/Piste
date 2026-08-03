@props(['actif' => 'tableau'])

{{--
    Les entrées de la nav verticale du MODE PILOTAGE (Phase 8 §0.1).

    ⚠ CE QUI N'A RIEN À FAIRE ICI, et ce n'est pas un oubli : « Ma journée »,
    « Carte », et la liste personnelle de contacts du responsable. Ce sont les
    écrans du mode terrain, ils vivent dans la barre du bas et nulle part
    ailleurs. Les deux navigations ne se mélangent jamais — un responsable qui
    pilote son équipe et un commercial qui prospecte ne font pas le même geste,
    même quand c'est la même personne dans la même heure.

    « Tous les contacts » est la vue GLOBALE de l'équipe, avec sa sélection
    multiple. Elle n'est pas la liste de prospection du responsable : voir
    l'en-tête de [[App\Http\Controllers\ReassignationController]].

    Rendu deux fois par le layout — colonne fixe sur grand écran, menu déroulant
    sur téléphone — d'où ce composant plutôt qu'un balisage recopié.

    L'habillage d'une entrée vit depuis la Phase 12 dans [[nav-entree]], partagé
    avec la nav des écrans de l'agent : ce fichier ne décide plus que de la
    LISTE des destinations du pilotage.
--}}
@php
    $entrees = [
        ['cle' => 'tableau', 'libelle' => 'Tableau de bord', 'url' => route('responsable.tableau-de-bord')],
        ['cle' => 'agents', 'libelle' => 'Agents', 'url' => route('responsable.agents.index')],
        ['cle' => 'contacts', 'libelle' => 'Tous les contacts', 'url' => route('responsable.contacts')],
        ['cle' => 'supprimes', 'libelle' => 'Contacts supprimés', 'url' => route('responsable.contacts-supprimes')],
        ['cle' => 'doublons', 'libelle' => 'Doublons', 'url' => route('responsable.doublons')],
    ];
@endphp

@foreach ($entrees as $entree)
    <x-nav-entree :href="$entree['url']" :actif="$actif === $entree['cle']">
        {{ $entree['libelle'] }}
    </x-nav-entree>
@endforeach
