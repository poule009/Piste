<?php

use App\Enums\StatutContact;
use App\Models\Contact;
use App\Models\Entreprise;
use App\Models\Interaction;
use App\Models\Tache;
use App\Models\User;

use function Pest\Laravel\actingAs;

/*
|--------------------------------------------------------------------------
| Tableau de bord de l'équipe — Phase 8 §2.1
|
| Le point de vigilance de cet écran n'est pas ce qu'il montre, c'est à QUI.
| Le classement par activité est réservé au responsable ; un agent ne doit
| jamais voir l'activité d'un collègue, ni sa propre position dans un
| classement. Les tests d'accès viennent donc en premier.
|--------------------------------------------------------------------------
*/

function equipeDeTest(): array
{
    $entreprise = Entreprise::factory()->create([
        'nom_cible_singulier' => 'pharmacie',
        'nom_cible_pluriel' => 'pharmacies',
    ]);

    $chef = User::factory()->for($entreprise)->responsable()->create(['name' => 'Le Chef']);
    $awa = User::factory()->for($entreprise)->create(['name' => 'Awa Sarr']);
    $koli = User::factory()->for($entreprise)->create(['name' => 'Kóli Diagne']);

    return [$entreprise, $chef, $awa, $koli];
}

it('affiche le pipeline global de toute l’équipe, tous agents confondus', function () {
    [, $chef, $awa, $koli] = equipeDeTest();

    Contact::factory()->count(3)->for($awa, 'utilisateur')->statut(StatutContact::Signe)->create();
    Contact::factory()->count(2)->for($koli, 'utilisateur')->statut(StatutContact::EnEssai)->create();
    Contact::factory()->for($chef, 'utilisateur')->statut(StatutContact::Signe)->create();

    $reponse = actingAs($chef)->get(route('responsable.tableau-de-bord'));

    $reponse->assertOk()
        ->assertSee('Pipeline global')
        // 4 signés : les trois d'Awa plus celui du chef, qui prospecte aussi.
        ->assertSee('Signés')
        ->assertSee('En essai');

    expect($reponse->viewData('pipeline')[StatutContact::Signe->value])->toBe(4)
        ->and($reponse->viewData('pipeline')[StatutContact::EnEssai->value])->toBe(2)
        ->and($reponse->viewData('totalContacts'))->toBe(6);
});

it('classe les agents du plus actif au moins actif sur la fenêtre glissante', function () {
    [, $chef, $awa, $koli] = equipeDeTest();

    $contactAwa = Contact::factory()->for($awa, 'utilisateur')->create();
    $contactKoli = Contact::factory()->for($koli, 'utilisateur')->create();

    // Kóli a écrit trois comptes-rendus récents, Awa un seul.
    Interaction::factory()->count(3)->for($contactKoli, 'contact')->create(['utilisateur_id' => $koli->id]);
    Interaction::factory()->for($contactAwa, 'contact')->create(['utilisateur_id' => $awa->id]);

    // Et une saisie ANCIENNE d'Awa, hors fenêtre : elle ne doit pas compter.
    Interaction::factory()->for($contactAwa, 'contact')->create([
        'utilisateur_id' => $awa->id,
        'created_at' => now()->subDays(60),
    ]);

    $agents = actingAs($chef)->get(route('responsable.tableau-de-bord'))->viewData('agents');

    expect($agents->first()->name)->toBe('Kóli Diagne')
        ->and($agents->firstWhere('name', 'Kóli Diagne')->activite_count)->toBe(3)
        ->and($agents->firstWhere('name', 'Awa Sarr')->activite_count)->toBe(1);
});

it('compte les retards par agent et pour l’équipe entière', function () {
    [, $chef, $awa, $koli] = equipeDeTest();

    $contactAwa = Contact::factory()->for($awa, 'utilisateur')->create();
    $contactKoli = Contact::factory()->for($koli, 'utilisateur')->create();

    Tache::factory()->count(2)->for($contactAwa, 'contact')->enRetard()->create();
    Tache::factory()->for($contactKoli, 'contact')->enRetard()->create();
    // Une relance à venir n'est pas un retard, une faite non plus.
    Tache::factory()->for($contactKoli, 'contact')->aVenir()->create();
    Tache::factory()->for($contactKoli, 'contact')->enRetard()->faite()->create();

    $reponse = actingAs($chef)->get(route('responsable.tableau-de-bord'));

    expect($reponse->viewData('retardsEquipe'))->toBe(3)
        ->and($reponse->viewData('agents')->firstWhere('name', 'Awa Sarr')->retards_count)->toBe(2);
});

/*
|--------------------------------------------------------------------------
| L'INTERDIT du §2.1 : le classement ne sort jamais du tableau de bord
|--------------------------------------------------------------------------
*/

it('refuse le tableau de bord à un agent — 403, pas un écran allégé', function () {
    [, , $awa] = equipeDeTest();

    actingAs($awa)->get(route('responsable.tableau-de-bord'))->assertForbidden();
});

it('ne montre à un agent ni l’activité de ses collègues ni sa propre position', function () {
    [, $chef, $awa, $koli] = equipeDeTest();

    $contactKoli = Contact::factory()->for($koli, 'utilisateur')->create(['nom' => 'Pharmacie de Kóli']);
    Interaction::factory()->count(5)->for($contactKoli, 'contact')->create(['utilisateur_id' => $koli->id]);
    Contact::factory()->for($awa, 'utilisateur')->create(['nom' => 'Pharmacie d’Awa']);

    // Les écrans quotidiens de l'agent : aucun ne doit porter trace du classement.
    foreach ([route('ma-journee'), route('contacts.index'), route('profil')] as $url) {
        $reponse = actingAs($awa)->get($url);

        $reponse->assertOk()
            ->assertDontSee('Kóli Diagne')
            ->assertDontSee('Pharmacie de Kóli')
            ->assertDontSee('classés par activité')
            ->assertDontSee('Espace Responsable');
    }

    // Et le responsable, lui, y a bien accès : sans quoi le test précédent
    // passerait aussi sur un écran cassé.
    actingAs($chef)->get(route('profil'))->assertSee('Espace Responsable');
});

it('n’expose aucune donnée d’une autre entreprise dans les chiffres', function () {
    [, $chef] = equipeDeTest();

    $ailleurs = Entreprise::factory()->create();
    $etranger = User::factory()->for($ailleurs)->create();
    Contact::factory()->count(7)->for($etranger, 'utilisateur')->create();
    Tache::factory()->for(Contact::factory()->for($etranger, 'utilisateur'), 'contact')->enRetard()->create();

    $reponse = actingAs($chef)->get(route('responsable.tableau-de-bord'));

    expect($reponse->viewData('totalContacts'))->toBe(0)
        ->and($reponse->viewData('retardsEquipe'))->toBe(0)
        ->and($reponse->viewData('agents')->pluck('name'))->not->toContain($etranger->name);
});
