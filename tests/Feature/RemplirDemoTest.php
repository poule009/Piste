<?php

use App\Models\Contact;
use App\Models\Entreprise;
use App\Models\Tache;
use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\artisan;

/*
|--------------------------------------------------------------------------
| Remplissage d'un compte EXISTANT en données fictives.
|
| Cette commande est destinée à tourner sur un compte réel, en production : ce
| qu'elle ne doit JAMAIS faire compte davantage que ce qu'elle fait.
|--------------------------------------------------------------------------
*/

function compteReel(string $email = 'moi@exemple.sn'): User
{
    return User::factory()->for(Entreprise::factory())->create(['email' => $email]);
}

it('ne crée jamais de compte : une adresse inconnue est refusée', function () {
    $avant = User::count();

    artisan('piste:remplir-demo', ['email' => 'personne@nulle-part.sn'])
        ->expectsOutputToContain('Aucun compte ne porte l\'adresse')
        ->assertFailed();

    expect(User::count())->toBe($avant)
        ->and(Contact::count())->toBe(0);
});

it('remplit le compte visé, et lui seul', function () {
    $moi = compteReel();
    $collegue = User::factory()->for($moi->entreprise)->create(['email' => 'autre@exemple.sn']);

    artisan('piste:remplir-demo', ['email' => $moi->email])->assertSuccessful();

    expect(Contact::withoutGlobalScopes()->where('utilisateur_id', $moi->id)->count())->toBe(12)
        ->and(Contact::withoutGlobalScopes()->where('utilisateur_id', $collegue->id)->count())->toBe(0);
});

it('ne touche à aucun mot de passe existant', function () {
    $moi = compteReel();
    $empreinte = $moi->password;

    artisan('piste:remplir-demo', ['email' => $moi->email])->assertSuccessful();

    expect($moi->refresh()->password)->toBe($empreinte);
});

it('produit une journée montrant les trois groupes', function () {
    $moi = compteReel();

    artisan('piste:remplir-demo', ['email' => $moi->email])->assertSuccessful();

    $reponse = actingAs($moi)->get(route('ma-journee'))->assertOk();

    expect($reponse->viewData('retards'))->toHaveCount(2)
        ->and($reponse->viewData('rendezVous'))->toHaveCount(3)
        ->and($reponse->viewData('rappels'))->toHaveCount(1);

    // Le rendez-vous de 07:30 est passé dans la journée : il reste un rendez-vous
    // du jour et ne bascule pas en retard (§3.2).
    expect($reponse->viewData('rendezVous')->first()->heureCourte())->toBe('07:30');

    $reponse->assertSee('reportée 3×');
});

it('refuse un second remplissage plutôt que de dupliquer', function () {
    $moi = compteReel();

    artisan('piste:remplir-demo', ['email' => $moi->email])->assertSuccessful();

    artisan('piste:remplir-demo', ['email' => $moi->email])
        ->expectsOutputToContain('porte déjà')
        ->assertFailed();

    expect(Contact::withoutGlobalScopes()->where('utilisateur_id', $moi->id)->count())->toBe(12);
});

it('ne purge que les pharmacies de démonstration, jamais les vraies', function () {
    $moi = compteReel();

    // Une VRAIE pharmacie, saisie par l'utilisateur, avec sa relance.
    $vraie = Contact::factory()->for($moi, 'utilisateur')->create(['nom' => 'Pharmacie de mon quartier']);
    Tache::factory()->for($vraie, 'contact')->aujourdhui()->create([
        'utilisateur_id' => $moi->id,
        'libelle' => 'Vraie relance à ne pas perdre',
    ]);

    artisan('piste:remplir-demo', ['email' => $moi->email])->assertSuccessful();
    artisan('piste:remplir-demo', ['email' => $moi->email, '--purge' => true, '--force' => true])
        ->assertSuccessful();

    $restants = Contact::withoutGlobalScopes()->withTrashed()->where('utilisateur_id', $moi->id)->get();

    expect($restants)->toHaveCount(1)
        ->and($restants->first()->nom)->toBe('Pharmacie de mon quartier')
        // La relance de la vraie pharmacie a survécu à la purge.
        ->and(Tache::withoutGlobalScopes()->where('contact_id', $vraie->id)->count())->toBe(1);
});

it('ne laisse rien derrière si le remplissage échoue en cours de route', function () {
    $moi = compteReel();

    // Le libellé d'une relance est limité à 120 caractères en base : on force
    // l'échec au milieu du remplissage pour vérifier que la transaction annule
    // TOUT, plutôt que de laisser un compte à moitié rempli à démêler à la main.
    Tache::creating(fn (Tache $tache) => throw new RuntimeException('écriture interrompue'));

    try {
        artisan('piste:remplir-demo', ['email' => $moi->email])->run();
    } catch (RuntimeException) {
        // attendu
    }

    expect(Contact::withoutGlobalScopes()->where('utilisateur_id', $moi->id)->count())->toBe(0);
});
