<?php

use App\Enums\StatutContact;
use App\Models\Contact;
use App\Models\Entreprise;
use App\Models\Interaction;
use App\Models\Tache;
use App\Models\User;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\actingAs;

function agentSeul(): User
{
    return User::factory()->for(Entreprise::factory())->create();
}

/*
|--------------------------------------------------------------------------
| Liste : filtre, tri, recherche, badge, états vides (§8, §9).
|--------------------------------------------------------------------------
*/

it('filtre la liste par statut', function () {
    $u = agentSeul();
    Contact::factory()->for($u, 'utilisateur')->statut(StatutContact::Signe)->create(['nom' => 'Pharmacie Signee']);
    Contact::factory()->for($u, 'utilisateur')->statut(StatutContact::Nouveau)->create(['nom' => 'Pharmacie Neuve']);

    actingAs($u)->get(route('contacts.index', ['statut' => 'signe']))
        ->assertOk()
        ->assertSee('Pharmacie Signee')
        ->assertDontSee('Pharmacie Neuve');
});

it('accepte les trois ordres de tri et ignore une valeur inattendue', function () {
    $u = agentSeul();
    Contact::factory()->for($u, 'utilisateur')->create();

    foreach (['recents', 'anciens', 'nom', 'valeur-bidon'] as $tri) {
        actingAs($u)->get(route('contacts.index', ['tri' => $tri]))->assertOk();
    }
});

it('trie réellement par activité la plus récente, et par nom en A → Z', function () {
    $u = agentSeul();
    $ancien = Contact::factory()->for($u, 'utilisateur')->create(['nom' => 'Zeta Ancien', 'telephone' => null]);
    $recent = Contact::factory()->for($u, 'utilisateur')->create(['nom' => 'Alpha Recent', 'telephone' => null]);

    Interaction::factory()->for($ancien, 'contact')->create(['utilisateur_id' => $u->id, 'date_evenement' => now()->subMonths(2)]);
    Interaction::factory()->for($recent, 'contact')->create(['utilisateur_id' => $u->id, 'date_evenement' => now()->subDay()]);

    // Récents d'abord : le contact à l'activité la plus récente apparaît avant.
    $htmlRecents = actingAs($u)->get(route('contacts.index'))->getContent();
    expect(strpos($htmlRecents, 'Alpha Recent'))->toBeLessThan(strpos($htmlRecents, 'Zeta Ancien'));

    // Nom A → Z : Alpha avant Zeta indépendamment de l'activité.
    $htmlNom = actingAs($u)->get(route('contacts.index', ['tri' => 'nom']))->getContent();
    expect(strpos($htmlNom, 'Alpha Recent'))->toBeLessThan(strpos($htmlNom, 'Zeta Ancien'));

    // Anciens d'abord : l'ordre s'inverse par rapport à « récents ».
    $htmlAnciens = actingAs($u)->get(route('contacts.index', ['tri' => 'anciens']))->getContent();
    expect(strpos($htmlAnciens, 'Zeta Ancien'))->toBeLessThan(strpos($htmlAnciens, 'Alpha Recent'));
});

it('ne fait aucune requête N+1 sur la liste (compte stable quel que soit le nombre de contacts)', function () {
    $mesurer = function (int $nombre): int {
        $u = User::factory()->for(Entreprise::factory())->create();
        Contact::factory()->count($nombre)->for($u, 'utilisateur')->create()
            ->each(function (Contact $contact) use ($u) {
                Interaction::factory()->for($contact, 'contact')->create(['utilisateur_id' => $u->id]);
                Tache::factory()->for($contact, 'contact')->aujourdhui()->create(['utilisateur_id' => $u->id]);
            });

        DB::flushQueryLog();
        DB::enableQueryLog();
        actingAs($u)->get(route('contacts.index'))->assertOk();

        return count(DB::getQueryLog());
    };

    // Le nombre de requêtes ne doit pas croître avec le nombre de contacts.
    expect($mesurer(3))->toBe($mesurer(12));
});

it('trouve un contact par un numéro saisi sous une autre forme', function () {
    $u = agentSeul();
    Contact::factory()->for($u, 'utilisateur')->create([
        'nom' => 'Pharmacie Recherchable',
        'telephone' => '33 825 40 12',
    ]);

    actingAs($u)->get(route('contacts.index', ['q' => '+221 33 825 4012']))
        ->assertOk()
        ->assertSee('Pharmacie Recherchable');
});

it('trouve un contact par sa zone', function () {
    $u = agentSeul();
    Contact::factory()->for($u, 'utilisateur')->create(['nom' => 'Pharmacie Zonee', 'zone' => 'Ngor']);

    actingAs($u)->get(route('contacts.index', ['q' => 'Ngor']))
        ->assertOk()
        ->assertSee('Pharmacie Zonee');
});

it('un seul badge par carte : la relance en retard prime sur le statut', function () {
    $u = agentSeul();
    $contact = Contact::factory()->for($u, 'utilisateur')
        ->statut(StatutContact::Interesse)
        ->create(['nom' => 'Pharmacie Prioritaire', 'telephone' => null]);

    Tache::factory()->for($contact, 'contact')->enRetard()->create(['utilisateur_id' => $u->id]);

    // La priorité vit dans Contact::badge() (un seul point testable) : malgré le
    // statut Intéressé, c'est la relance en retard qui gagne.
    $contact->load('tacheOuverteUrgente');
    expect($contact->badge()['texte'])->toBe('3j')
        ->and($contact->badge()['style'])->toBe('plein')
        ->and($contact->badge()['ton'])->toBe('rouge');

    // Et l'écran affiche bien ce badge de relance.
    actingAs($u)->get(route('contacts.index'))->assertOk()->assertSee('3j');
});

/*
|--------------------------------------------------------------------------
| Trois états vides distincts (§8).
|--------------------------------------------------------------------------
*/

it('affiche un état vide nommant la cible quand l\'agent n\'a aucun contact', function () {
    actingAs(agentSeul())->get(route('contacts.index'))
        ->assertOk()
        ->assertSee('Aucun contact')
        // Le mot de l'entreprise, au pluriel : « vos » ne s'accorde pas en genre.
        ->assertSee('pharmacies');
});

it('affiche l\'état vide de recherche en rappelant le terme cherché', function () {
    $u = agentSeul();
    Contact::factory()->for($u, 'utilisateur')->create();

    actingAs($u)->get(route('contacts.index', ['q' => 'zzz-introuvable']))
        ->assertOk()
        ->assertSee('Aucun résultat')
        ->assertSee('zzz-introuvable');
});

it('affiche l\'état vide de filtre en rappelant le filtre actif et le total', function () {
    $u = agentSeul();
    Contact::factory()->count(3)->for($u, 'utilisateur')->statut(StatutContact::Nouveau)->create();

    actingAs($u)->get(route('contacts.index', ['statut' => 'signe']))
        ->assertOk()
        ->assertSee('Aucun contact signé')
        ->assertSee('Vous avez 3');
});

it('charge la liste par blocs de vingt', function () {
    $u = agentSeul();
    Contact::factory()->count(25)->for($u, 'utilisateur')->create();

    // La première page contient une sentinelle de défilement (il reste des pages).
    actingAs($u)->get(route('contacts.index'))
        ->assertOk()
        ->assertSee('data-sentinelle', false);
});
