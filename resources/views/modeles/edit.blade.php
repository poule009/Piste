@extends('layouts.invite')

@section('title', 'Modifier le modèle')

@section('content')
    <x-entete titre="Modifier le modèle" :retour="route('modeles.index')" petit />

    <div class="flex-1 px-[18px] py-6">
        @include('modeles._form', [
            'action' => route('modeles.update', $modele),
            'modele' => $modele,
            'variables' => $variables,
            'libelleBouton' => 'Enregistrer',
        ])
    </div>
@endsection
