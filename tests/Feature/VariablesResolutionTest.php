<?php

use App\Models\Contact;
use App\Models\Entreprise;
use App\Models\Interlocuteur;
use App\Models\User;
use App\Services\PreparationEmail;

/*
|--------------------------------------------------------------------------
| Résolution des variables et construction du mailto: (§3.3, §3.6).
|
| Le point de vérité unique de la préparation. Trois variables, pas davantage ;
| ce qui n'a pas de valeur reste VISIBLE ; le lien est encodé pour de vrai.
|--------------------------------------------------------------------------
*/

beforeEach(function () {
    $this->service = app(PreparationEmail::class);
});

/**
 * @return array{0: Contact, 1: Interlocuteur, 2: User}
 */
function jeuDeVariables(string $nomInterlocuteur = 'Fatou Ndiaye'): array
{
    $agent = User::factory()->for(Entreprise::factory())->create(['name' => 'Kóli Diagne']);
    $contact = Contact::factory()->for($agent, 'utilisateur')->create(['nom' => 'Pharmacie Sahel']);
    $interlocuteur = Interlocuteur::factory()->for($contact)->create(['nom' => $nomInterlocuteur]);

    return [$contact, $interlocuteur, $agent];
}

it('résout les trois variables dans le sujet comme dans le corps', function () {
    [$contact, $interlocuteur, $agent] = jeuDeVariables();

    $valeurs = $this->service->valeurs($contact, $interlocuteur, $agent);

    expect($this->service->resoudre('Suite à notre rencontre — {etablissement}', $valeurs))
        ->toBe('Suite à notre rencontre — Pharmacie Sahel')
        ->and($this->service->resoudre("Bonjour {interlocuteur},\n\nÀ bientôt,\n{moi}", $valeurs))
        ->toBe("Bonjour Fatou Ndiaye,\n\nÀ bientôt,\nKóli Diagne");
});

it('laisse une variable INCONNUE telle quelle', function () {
    [$contact, $interlocuteur, $agent] = jeuDeVariables();

    $valeurs = $this->service->valeurs($contact, $interlocuteur, $agent);

    // {devis} n'est pas une variable du produit : c'est du texte que
    // l'utilisateur assume, pas un morceau à manger en silence.
    expect($this->service->resoudre('Le {devis} pour {etablissement}', $valeurs))
        ->toBe('Le {devis} pour Pharmacie Sahel');
});

it('laisse VISIBLE une variable connue mais sans valeur, sans bloquer', function () {
    [$contact, , $agent] = jeuDeVariables();

    // Cas rare : on écrit à une adresse sans que la personne porte un nom.
    $valeurs = $this->service->valeurs($contact, null, $agent);

    $resolu = $this->service->resoudre('Bonjour {interlocuteur}, pour {etablissement}', $valeurs);

    expect($resolu)->toBe('Bonjour {interlocuteur}, pour Pharmacie Sahel')
        // Surtout PAS « Bonjour , » : le blanc silencieux partirait tel quel.
        ->and($resolu)->not->toContain('Bonjour ,')
        ->and($this->service->variablesNonResolues($resolu)->all())->toBe(['{interlocuteur}']);
});

it('ne signale comme blanc que les variables du produit', function () {
    // {devis} reste dans le texte mais n'est pas un blanc à combler : une aide
    // qui crie à tout bout de champ finit ignorée le jour où elle a raison.
    expect($this->service->variablesNonResolues('Le {devis} pour {etablissement}')->all())
        ->toBe(['{etablissement}']);
});

it('ne re-remplace pas une valeur qui contiendrait elle-même une variable', function () {
    [$contact, $interlocuteur, $agent] = jeuDeVariables();
    $contact->update(['nom' => 'Pharmacie {moi}']);

    $valeurs = $this->service->valeurs($contact, $interlocuteur, $agent);

    // Un seul passage : le {moi} venu du NOM du contact n'est pas rerésolu.
    expect($this->service->resoudre('Pour {etablissement}', $valeurs))
        ->toBe('Pour Pharmacie {moi}');
});

it('encode le mailto : accents, sauts de ligne et espaces', function () {
    $lien = $this->service->mailto(
        'fatou@sahel.sn',
        'Suite à notre rencontre',
        "Bonjour Fatou,\n\nÀ bientôt.",
    );

    expect($lien)->toStartWith('mailto:fatou@sahel.sn?')
        // Espaces en %20 et non en « + » : mailto suit la RFC 6068, pas la règle
        // des formulaires HTML.
        ->and($lien)->toContain('subject=Suite%20%C3%A0%20notre%20rencontre')
        ->and($lien)->not->toContain('+')
        // Sauts de ligne préservés dans le corps.
        ->and($lien)->toContain('%0A%0A')
        ->and($lien)->toContain('%C3%80%20bient%C3%B4t.');
});

it('ne bloque pas sur un corps très long', function () {
    $long = str_repeat('Bonjour, voici les informations promises. ', 200);

    $lien = $this->service->mailto('fatou@sahel.sn', 'Sujet', $long);

    // Certains environnements tronquent : un lien tronqué reste réparable dans
    // l'app mail, un envoi bloqué ne l'est pas (§7).
    expect($lien)->toStartWith('mailto:fatou@sahel.sn?')
        ->and(strlen($lien))->toBeGreaterThan(8000);
});

it('n\'expose que trois variables', function () {
    expect(PreparationEmail::VARIABLES)->toBe(['interlocuteur', 'etablissement', 'moi']);
});
