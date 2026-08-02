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
    <a href="{{ $entree['url'] }}"
       @if ($actif === $entree['cle']) aria-current="page" @endif
       class="flex min-h-tactile items-center gap-3 py-2.5 text-[15px] font-medium
              {{ $actif === $entree['cle']
                  ? 'border-l-[3px] border-amber bg-white/8 pl-[17px] pr-5 text-white'
                  : 'pl-5 pr-5 text-white/70 hover:text-white' }}">
        {{ $entree['libelle'] }}
    </a>
@endforeach
