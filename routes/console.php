<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Planificateur
|--------------------------------------------------------------------------
|
| Relevé quotidien des relances (Phase 5 §3.7). Passe avant l'heure d'ouverture
| du premier commercial, pour que Ma journée soit juste dès la première
| consultation. Lecture seule et sans notification : voir la commande.
|
| withoutOverlapping() par principe (une exécution longue ne doit pas croiser la
| suivante), onOneServer() pour qu'un déploiement multi-instances ne la joue pas
| en double.
|
*/
Schedule::command('piste:releve-relances')
    ->dailyAt('04:00')
    ->withoutOverlapping()
    ->onOneServer();
