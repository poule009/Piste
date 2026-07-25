<?php

use App\Services\NormalisationTelephone;

/*
|--------------------------------------------------------------------------
| Normalisation des numéros (§3.3). Fonction pure, testée en isolation.
| Sans elle, la détection de doublon ne trouverait presque rien.
|--------------------------------------------------------------------------
*/

beforeEach(function () {
    $this->normalisation = new NormalisationTelephone;
});

it('réduit trois écritures du même numéro à une forme identique', function () {
    $local = $this->normalisation->normaliser('77 123 45 67');
    $international = $this->normalisation->normaliser('+221771234567');
    $avec00 = $this->normalisation->normaliser('00221 77 123 45 67');

    expect($local)->toBe('771234567')
        ->and($international)->toBe('771234567')
        ->and($avec00)->toBe('771234567');
});

it('retire la ponctuation, les espaces et les parenthèses', function () {
    expect($this->normalisation->normaliser('(33) 825-40.12'))->toBe('338254012');
});

it('ne touche pas un numéro local commençant par un chiffre autre que l\'indicatif', function () {
    // 9 chiffres, forme locale : conservée telle quelle.
    expect($this->normalisation->normaliser('338254012'))->toBe('338254012');
});

it('retourne null quand il n\'y a aucun chiffre', function () {
    expect($this->normalisation->normaliser(null))->toBeNull()
        ->and($this->normalisation->normaliser('   '))->toBeNull()
        ->and($this->normalisation->normaliser('sans numéro'))->toBeNull();
});

it('compte les chiffres significatifs pour la règle de validation', function () {
    expect($this->normalisation->compteChiffres('12 34'))->toBe(4)
        ->and($this->normalisation->compteChiffres('+221 77 123 45 67'))->toBe(9)
        ->and($this->normalisation->compteChiffres(''))->toBe(0);
});
