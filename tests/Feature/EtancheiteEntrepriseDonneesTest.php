<?php

use App\Models\Contact;
use App\Models\EmailEnvoye;
use App\Models\Entreprise;
use App\Models\Interaction;
use App\Models\Interlocuteur;
use App\Models\ModeleEmail;
use App\Models\Tache;
use App\Models\User;

use function Pest\Laravel\actingAs;

/*
|--------------------------------------------------------------------------
| Étanchéité multi-entreprises sur les six tables métier.
|
| Ces tests échouent si le trait AppartientAEntreprise est retiré d'un modèle :
| sans lui, le global scope ne filtre plus, et les données de l'entreprise B
| deviennent visibles. C'est précisément leur raison d'être (§9).
|--------------------------------------------------------------------------
*/

/**
 * Crée un jeu complet (un enregistrement par table métier) pour une entreprise.
 */
function jeuComplet(Entreprise $entreprise): array
{
    $user = User::factory()->for($entreprise)->create();

    $contact = Contact::factory()->for($user, 'utilisateur')->create();
    $interlocuteur = Interlocuteur::factory()->for($contact, 'contact')->create();
    $interaction = Interaction::factory()->for($contact, 'contact')->create(['utilisateur_id' => $user->id]);
    Tache::factory()->for($contact, 'contact')->create(['utilisateur_id' => $user->id]);
    ModeleEmail::factory()->for($user, 'utilisateur')->create();
    EmailEnvoye::factory()->for($contact, 'contact')->create([
        'utilisateur_id' => $user->id,
        'interaction_id' => $interaction->id,
    ]);

    return compact('user', 'contact');
}

/**
 * Chaque modèle métier, requêté par un utilisateur de l'entreprise A, ne doit
 * renvoyer QUE des enregistrements de l'entreprise A.
 */
it('cloisonne chaque table métier sur l\'entreprise de l\'utilisateur connecté', function (string $modele) {
    $a = Entreprise::factory()->create(['nom' => 'Entreprise A']);
    $b = Entreprise::factory()->create(['nom' => 'Entreprise B']);

    ['user' => $userA] = jeuComplet($a);
    jeuComplet($b);

    actingAs($userA);

    $entreprisesVues = $modele::pluck('entreprise_id')->unique()->values();

    // Non vide (l'entreprise A a bien des données) ET strictement limité à A.
    // Sans le trait, l'entreprise B apparaîtrait et le tableau aurait 2 valeurs.
    expect($entreprisesVues->all())->toBe([$a->id]);
})->with([
    'contacts' => Contact::class,
    'interlocuteurs' => Interlocuteur::class,
    'interactions' => Interaction::class,
    'taches' => Tache::class,
    'modeles_email' => ModeleEmail::class,
    'emails_envoyes' => EmailEnvoye::class,
]);

it('ne laisse pas un utilisateur de A charger un contact de B via find()', function () {
    $a = Entreprise::factory()->create();
    $b = Entreprise::factory()->create();

    ['user' => $userA] = jeuComplet($a);
    ['contact' => $contactB] = jeuComplet($b);

    actingAs($userA);

    expect(Contact::find($contactB->id))->toBeNull();
});
