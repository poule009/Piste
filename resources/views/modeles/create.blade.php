@extends('layouts.invite')

@section('title', 'Nouveau modèle')

@section('content')
    <x-entete titre="Nouveau modèle" :retour="route('modeles.index')" petit />

    <div class="flex-1 px-[18px] py-6">
        @include('modeles._form', [
            'action' => route('modeles.store'),
            'modele' => null,
            'variables' => $variables,
            'libelleBouton' => 'Enregistrer le modèle',
        ])
    </div>
@endsection
