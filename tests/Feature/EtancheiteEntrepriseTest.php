<?php

use App\Models\Entreprise;
use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
|--------------------------------------------------------------------------
| Étanchéité multi-entreprises
|
| Ces tests échouent si le filtre d'entreprise (scopeDeLEntreprise) est retiré
| des requêtes sur User : c'est leur raison d'être.
|--------------------------------------------------------------------------
*/

function deuxEntreprises(): array
{
    $a = Entreprise::factory()->create(['nom' => 'Entreprise A']);
    $b = Entreprise::factory()->create(['nom' => 'Entreprise B']);

    $respA = User::factory()->for($a)->responsable()->create(['name' => 'Chef A', 'email' => 'chefa@a.sn']);
    $agentA = User::factory()->for($a)->create(['name' => 'Agent A', 'email' => 'agenta@a.sn']);

    $respB = User::factory()->for($b)->responsable()->create(['name' => 'Chef B', 'email' => 'chefb@b.sn']);
    $agentB = User::factory()->for($b)->create(['name' => 'Agent B', 'email' => 'agentb@b.sn']);

    return compact('a', 'b', 'respA', 'agentA', 'respB', 'agentB');
}

it("ne montre aucun utilisateur d'une autre entreprise dans la liste d'équipe", function () {
    ['respA' => $respA, 'agentB' => $agentB] = deuxEntreprises();

    $reponse = actingAs($respA)->get(route('equipe.index'));

    $reponse->assertOk();
    $reponse->assertSee('Agent A');
    $reponse->assertDontSee('Agent B');
    $reponse->assertDontSee('agentb@b.sn');
});

it("renvoie 404 (pas 403) quand on force l'identifiant d'un utilisateur d'une autre entreprise", function () {
    ['respA' => $respA, 'agentB' => $agentB] = deuxEntreprises();

    actingAs($respA)
        ->post(route('equipe.reinitialiser', $agentB))
        ->assertNotFound(); // 404 : un 403 confirmerait l'existence
});

it('permet au responsable de réinitialiser un membre de SA propre entreprise', function () {
    ['respA' => $respA, 'agentA' => $agentA] = deuxEntreprises();

    actingAs($respA)
        ->post(route('equipe.reinitialiser', $agentA))
        ->assertRedirect(route('equipe.mot-de-passe-provisoire'));
});

it('renvoie 403 quand un agent accède à une route responsable', function () {
    ['agentA' => $agentA] = deuxEntreprises();

    actingAs($agentA)->get(route('equipe.index'))->assertForbidden();
});

it('redirige le visiteur non authentifié vers la connexion', function () {
    get(route('equipe.index'))->assertRedirect(route('connexion'));
    get(route('profil'))->assertRedirect(route('connexion'));
    get(route('ma-journee'))->assertRedirect(route('connexion'));
});
