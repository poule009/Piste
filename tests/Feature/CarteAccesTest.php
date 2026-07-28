<?php

use App\Enums\ModeTravail;
use App\Models\Contact;
use App\Models\Entreprise;
use App\Models\User;

use function Pest\Laravel\actingAs;

/*
|--------------------------------------------------------------------------
| Qui peut ouvrir la carte (§2, §7).
|
| Deux règles, indépendantes l'une de l'autre :
|   - le MODE DE TRAVAIL décide si l'écran existe pour cet utilisateur ;
|   - le RÔLE décide de ce qu'il y voit.
|
| La seconde est vérifiée en cassant le code : retirer Contact::visiblePar des
| requêtes de la carte fait échouer les tests d'isolation plus bas. C'est leur
| raison d'être.
|--------------------------------------------------------------------------
*/

/**
 * @return array{0: User, 1: Contact}
 */
function agentCarte(ModeTravail $mode = ModeTravail::Terrain): array
{
    $agent = User::factory()->for(Entreprise::factory())->create(['mode_travail' => $mode]);

    return [$agent, Contact::factory()->for($agent, 'utilisateur')->create()];
}

it('ouvre la carte pour un commercial de terrain', function () {
    [$agent] = agentCarte(ModeTravail::Terrain);

    actingAs($agent)->get(route('carte'))->assertOk();
});

it('charge Leaflet sur la carte, et sur elle seule', function () {
    [$agent] = agentCarte(ModeTravail::Terrain);

    // L'entrée Vite de la carte est poussée par la vue (@push) et rendue par le
    // @stack du layout. Sans ce test, un @stack oublié donnerait une carte
    // parfaitement muette, sans la moindre erreur côté serveur.
    actingAs($agent)->get(route('carte'))->assertOk()->assertSee('/build/assets/carte-', false);

    // Et Leaflet ne pèse que là : les autres écrans ne le chargent pas.
    actingAs($agent)->get(route('contacts.index'))->assertOk()->assertDontSee('/build/assets/carte-', false);
    actingAs($agent)->get(route('carte.proximite'))->assertOk()->assertDontSee('/build/assets/carte-', false);
});

it('ouvre la carte pour un commercial en mode mixte', function () {
    [$agent] = agentCarte(ModeTravail::Mixte);

    actingAs($agent)->get(route('carte'))->assertOk();
});

it('ferme toutes les routes de la carte au mode téléphone', function () {
    [$agent] = agentCarte(ModeTravail::Telephone);

    // 404 et non 403 : la carte n'est pas un droit qui manque, c'est un écran qui
    // n'appartient pas à sa version du produit. Masquer l'onglet ne suffit pas —
    // l'URL se tape.
    actingAs($agent)->get(route('carte'))->assertNotFound();
    actingAs($agent)->get(route('carte.donnees'))->assertNotFound();
    actingAs($agent)->get(route('carte.proximite'))->assertNotFound();
    actingAs($agent)->get(route('carte.sans-position'))->assertNotFound();
});

it('masque l\'onglet Carte au mode téléphone et l\'affiche aux autres', function () {
    [$telephone] = agentCarte(ModeTravail::Telephone);
    [$terrain] = agentCarte(ModeTravail::Terrain);

    // L'onglet et le middleware doivent trancher pareil : un onglet visible qui
    // mène à un 404 serait pire que pas d'onglet du tout.
    actingAs($telephone)->get(route('profil'))->assertOk()->assertDontSee(route('carte'));
    actingAs($terrain)->get(route('profil'))->assertOk()->assertSee(route('carte'));
});

it('exige d\'être connecté pour atteindre la carte', function () {
    $this->get(route('carte'))->assertRedirect(route('connexion'));
    $this->get(route('carte.donnees'))->assertRedirect(route('connexion'));
    $this->get(route('carte.proximite'))->assertRedirect(route('connexion'));
    $this->get(route('carte.sans-position'))->assertRedirect(route('connexion'));
});

/*
|--------------------------------------------------------------------------
| Isolation par rôle — mêmes règles que la liste de contacts (§4.9).
|--------------------------------------------------------------------------
*/

it('ne montre à un agent que ses propres pharmacies', function () {
    $entreprise = Entreprise::factory()->create();

    $moi = User::factory()->for($entreprise)->create(['mode_travail' => ModeTravail::Terrain]);
    $collegue = User::factory()->for($entreprise)->create();

    Contact::factory()->for($moi, 'utilisateur')->create(['nom' => 'Pharmacie Sahel']);
    Contact::factory()->for($collegue, 'utilisateur')->create(['nom' => 'Pharmacie du Collègue']);

    $reponse = actingAs($moi)->getJson(route('carte.donnees'))->assertOk();

    expect(collect($reponse->json('marqueurs'))->pluck('nom')->all())
        ->toBe(['Pharmacie Sahel']);
});

it('montre au responsable toutes les pharmacies de son entreprise', function () {
    $entreprise = Entreprise::factory()->create();

    $responsable = User::factory()->for($entreprise)
        ->create(['role' => 'responsable', 'mode_travail' => ModeTravail::Mixte]);
    $agent = User::factory()->for($entreprise)->create();

    Contact::factory()->for($responsable, 'utilisateur')->create(['nom' => 'Pharmacie A']);
    Contact::factory()->for($agent, 'utilisateur')->create(['nom' => 'Pharmacie B']);

    $reponse = actingAs($responsable)->getJson(route('carte.donnees'))->assertOk();

    expect(collect($reponse->json('marqueurs'))->pluck('nom')->all())
        ->toBe(['Pharmacie A', 'Pharmacie B']);
});

it('ne laisse rien passer d\'une autre entreprise', function () {
    $moi = User::factory()->for(Entreprise::factory())
        ->create(['role' => 'responsable', 'mode_travail' => ModeTravail::Terrain]);

    $ailleurs = User::factory()->for(Entreprise::factory())->create();
    Contact::factory()->for($ailleurs, 'utilisateur')->create(['nom' => 'Pharmacie Étrangère']);

    actingAs($moi)->getJson(route('carte.donnees'))
        ->assertOk()
        ->assertJsonCount(0, 'marqueurs');
});

it('isole aussi la liste par proximité et celle sans position', function () {
    $entreprise = Entreprise::factory()->create();

    $moi = User::factory()->for($entreprise)->create(['mode_travail' => ModeTravail::Terrain]);
    $collegue = User::factory()->for($entreprise)->create();

    Contact::factory()->for($collegue, 'utilisateur')->create(['nom' => 'Pharmacie du Collègue']);
    Contact::factory()->for($collegue, 'utilisateur')->sansCoordonnees()
        ->create(['nom' => 'Pharmacie Perdue du Collègue']);

    // L'isolation ne s'arrête pas à l'écran principal : chaque requête de la
    // phase passe par visiblePar, ou aucune ne le fait.
    actingAs($moi)->get(route('carte.proximite'))->assertOk()->assertDontSee('Pharmacie du Collègue');
    actingAs($moi)->get(route('carte.sans-position'))->assertOk()->assertDontSee('Pharmacie Perdue du Collègue');
});
