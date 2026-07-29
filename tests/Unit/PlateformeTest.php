<?php

use App\Enums\Plateforme;

/*
|--------------------------------------------------------------------------
| Détection de plateforme (Phase 10 §3.3) — elle ne sert qu'à choisir les
| instructions d'installation. Aucune décision de sécurité n'en dépend, d'où
| une détection assumée comme grossière ; ces tests fixent seulement les cas
| qui, mal traités, afficheraient à l'utilisateur la marche à suivre de
| l'autre téléphone.
|--------------------------------------------------------------------------
*/

it('reconnaît les iPhone, iPad et iPod', function (string $agent) {
    expect(Plateforme::depuisAgentUtilisateur($agent))->toBe(Plateforme::Ios);
})->with([
    'Mozilla/5.0 (iPhone; CPU iPhone OS 17_5 like Mac OS X) AppleWebKit/605.1.15 Version/17.5 Mobile Safari/604.1',
    'Mozilla/5.0 (iPad; CPU OS 16_6 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148 Safari/604.1',
    'Mozilla/5.0 (iPod touch; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/605.1.15',
]);

it('reconnaît Android, y compris quand il se déclare « like Mac OS X »', function (string $agent) {
    expect(Plateforme::depuisAgentUtilisateur($agent))->toBe(Plateforme::Android);
})->with([
    'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 Chrome/126.0 Mobile Safari/537.36',
    // Piège réel : cet agent contient « like Mac OS X ». Tester iOS en premier
    // classerait ce téléphone Android en iPhone, et lui montrerait les
    // instructions de Safari.
    'Mozilla/5.0 (Linux; U; Android 13; fr-fr; SM-A536B Build/TP1A) AppleWebKit/537.36 like Mac OS X',
]);

it('reste indéterminé sur un ordinateur ou un agent inconnu', function (?string $agent) {
    expect(Plateforme::depuisAgentUtilisateur($agent))->toBe(Plateforme::Indeterminee);
})->with([
    'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/126.0 Safari/537.36',
    // Un vrai Mac de bureau : « macintosh » ne suffit pas à conclure iOS, et
    // l'indétermination affiche les deux marches à suivre — le bon résultat.
    'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 Version/17.0 Safari/605.1.15',
    'un agent que personne n\'a jamais vu',
    '',
    null,
]);
