<?php

use App\Enums\StatutContact;
use App\Models\Contact;
use App\Models\Entreprise;
use App\Models\Tache;
use App\Models\User;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\actingAs;

/*
|--------------------------------------------------------------------------
| Ma journée — l'écran d'accueil (§3.1, §3.2, §8, §10).
|
| Trois groupes dans un ordre fixe, les groupes vides omis, rien d'autre que des
| relances dues. Le retard se calcule sur la DATE seule.
|--------------------------------------------------------------------------
*/

/**
 * @return array{0: User, 1: Contact}
 */
function agentEtPharmacie(string $nom = 'Pharmacie Sahel', ?string $zone = 'Mermoz'): array
{
    $agent = User::factory()->for(Entreprise::factory())->create();

    return [$agent, Contact::factory()->for($agent, 'utilisateur')->create(['nom' => $nom, 'zone' => $zone])];
}

it('est l\'écran d\'accueil après connexion', function () {
    [$agent] = agentEtPharmacie();

    actingAs($agent)->get('/')
        ->assertOk()
        ->assertViewIs('ma-journee.index')
        ->assertSee('Ma journée');
});

it('affiche les retards, les rendez-vous du jour puis les rappels, dans cet ordre', function () {
    [$agent, $contact] = agentEtPharmacie();

    Tache::factory()->for($contact)->enRetard()->create(['libelle' => 'Rappeler pour le devis']);
    Tache::factory()->for($contact)->aujourdhui()->rendezVous('15:30')->create(['libelle' => 'Signature du contrat']);
    Tache::factory()->for($contact)->aujourdhui()->create(['libelle' => 'Déposer la documentation']);

    $reponse = actingAs($agent)->get(route('ma-journee'))->assertOk();

    $reponse->assertSeeInOrder([
        'En retard',
        'Rappeler pour le devis',
        'Rendez-vous',
        'Signature du contrat',
        'À faire aujourd\'hui',
        'Déposer la documentation',
    ], escape: false);
});

it('classe les rendez-vous du jour par heure croissante', function () {
    [$agent, $contact] = agentEtPharmacie();

    Tache::factory()->for($contact)->aujourdhui()->rendezVous('15:30')->create(['libelle' => 'Signature du contrat']);
    Tache::factory()->for($contact)->aujourdhui()->rendezVous('11:00')->create(['libelle' => 'Démo sur place']);

    actingAs($agent)->get(route('ma-journee'))
        ->assertOk()
        ->assertSeeInOrder(['11:00', 'Démo sur place', '15:30', 'Signature du contrat'], escape: false);
});

it('n\'affiche pas les relances à venir', function () {
    [$agent, $contact] = agentEtPharmacie();

    Tache::factory()->for($contact)->aVenir()->create(['libelle' => 'Relance de la semaine prochaine']);

    actingAs($agent)->get(route('ma-journee'))
        ->assertOk()
        ->assertDontSee('Relance de la semaine prochaine')
        ->assertSee('Rien à rattraper');
});

it('n\'affiche pas les relances déjà faites', function () {
    [$agent, $contact] = agentEtPharmacie();

    Tache::factory()->for($contact)->aujourdhui()->faite()->create(['libelle' => 'Déjà traitée']);

    actingAs($agent)->get(route('ma-journee'))
        ->assertOk()
        ->assertDontSee('Déjà traitée')
        ->assertSee('Rien à rattraper');
});

it('n\'affiche pas le titre d\'un groupe vide', function () {
    [$agent, $contact] = agentEtPharmacie();

    // Un seul rappel du jour : ni retard, ni rendez-vous.
    Tache::factory()->for($contact)->aujourdhui()->create(['libelle' => 'Déposer la documentation']);

    actingAs($agent)->get(route('ma-journee'))
        ->assertOk()
        ->assertSee('À faire aujourd\'hui')
        ->assertDontSee('En retard')
        ->assertDontSee('Rendez-vous');
});

it('affiche l\'ancienneté du retard en jours', function () {
    [$agent, $contact] = agentEtPharmacie();

    Tache::factory()->for($contact)->create([
        'libelle' => 'Rappeler pour le devis',
        'echeance' => today()->subDays(3),
    ]);

    actingAs($agent)->get(route('ma-journee'))
        ->assertOk()
        ->assertSee('3 jours');
});

it('ne bascule pas en retard un rendez-vous du jour dont l\'heure est passée', function () {
    [$agent, $contact] = agentEtPharmacie();

    // Rendez-vous d'aujourd'hui à 00:01 : l'heure est derrière nous, la DATE non.
    Tache::factory()->for($contact)->aujourdhui()->rendezVous('00:01')
        ->create(['libelle' => 'Rendez-vous du matin']);

    $reponse = actingAs($agent)->get(route('ma-journee'))->assertOk();

    $reponse->assertSee('Rendez-vous')
        ->assertSee('Rendez-vous du matin')
        ->assertDontSee('En retard');

    expect($reponse->viewData('retards'))->toHaveCount(0)
        ->and($reponse->viewData('rendezVous'))->toHaveCount(1);
});

it('affiche le compteur de reports dès qu\'il dépasse zéro, et pas avant', function () {
    [$agent, $contact] = agentEtPharmacie();

    $relance = Tache::factory()->for($contact)->aujourdhui()->create(['libelle' => 'Rappeler pour le devis']);

    expect($relance->reports)->toBe(0);

    actingAs($agent)->get(route('ma-journee'))
        ->assertOk()
        ->assertDontSee('reportée 3×');

    $relance->forceFill(['reports' => 3])->save();

    actingAs($agent)->get(route('ma-journee'))
        ->assertOk()
        ->assertSee('reportée 3×');
});

it('affiche la relance « Fin d\'essai » créée par un compte-rendu', function () {
    [$agent, $contact] = agentEtPharmacie();

    actingAs($agent)->post(route('comptes-rendus.store', $contact), [
        'type' => 'visite',
        'note' => 'Essai lancé.',
        'statut' => StatutContact::EnEssai->value,
        'duree_essai' => '1_mois',
        'date_evenement' => now()->toDateString(),
    ])->assertRedirect();

    // Elle est datée dans un mois : le jour venu, elle apparaît dans Ma journée
    // comme n'importe quelle autre relance.
    $this->travelTo(today()->addMonth());

    actingAs($agent)->get(route('ma-journee'))
        ->assertOk()
        ->assertSee('Fin d\'essai — faire le point');
});

it('affiche un état vide accueillant quand il n\'y a aucune relance', function () {
    [$agent] = agentEtPharmacie();

    actingAs($agent)->get(route('ma-journee'))
        ->assertOk()
        ->assertSee('Rien à rattraper')
        ->assertSee('Aucune relance aujourd\'hui', escape: false);
});

it('ne fait aucune requête N+1 sur Ma journée (compte stable quel que soit le nombre de relances)', function () {
    $mesurer = function (int $nombre): int {
        $agent = User::factory()->for(Entreprise::factory())->create();
        Contact::factory()->count($nombre)->for($agent, 'utilisateur')->create()
            ->each(fn (Contact $contact) => Tache::factory()->for($contact)->aujourdhui()->create());

        DB::flushQueryLog();
        DB::enableQueryLog();
        actingAs($agent)->get(route('ma-journee'))->assertOk();

        return count(DB::getQueryLog());
    };

    // Le compte ne doit pas CROÎTRE avec le nombre de cartes. Une borne fixe
    // laisserait passer le N+1 qu'elle est censée attraper : avec cinq
    // pharmacies, 1 + 5 tient encore sous « une poignée de requêtes ».
    expect($mesurer(3))->toBe($mesurer(12));
});
