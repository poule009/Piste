@extends('layouts.erreur')

{{-- Filet de sécurité : normalement une 419 est convertie en redirection vers
     la connexion (voir bootstrap/app.php). Cette vue ne s'affiche qu'en dernier
     recours. --}}
@section('title', 'Session expirée')
@section('code', '419')
@section('titre', 'Votre session a expiré')
@section('message', 'Par sécurité, reconnectez-vous puis renvoyez le formulaire.')
@section('lien-libelle', 'Se reconnecter')
