<?php

use App\Models\Contact;
use App\Models\EmailEnvoye;
use App\Models\Entreprise;
use App\Models\Interaction;
use App\Models\Interlocuteur;
use App\Models\ModeleEmail;
use App\Models\Tache;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| Règles de suppression et d'intégrité (§3.9, §7, §9).
|--------------------------------------------------------------------------
*/

it('masque les interlocuteurs, interactions et tâches à la suppression réversible du contact, et les restaure avec lui', function () {
    $user = User::factory()->create();
    $contact = Contact::factory()->for($user, 'utilisateur')->create();

    Interlocuteur::factory()->for($contact, 'contact')->create();
    Interaction::factory()->for($contact, 'contact')->create(['utilisateur_id' => $user->id]);
    Tache::factory()->for($contact, 'contact')->create(['utilisateur_id' => $user->id]);

    $contact->delete();

    // Sortis des listes et des comptages...
    expect(Interlocuteur::count())->toBe(0)
        ->and(Interaction::count())->toBe(0)
        ->and(Tache::count())->toBe(0)
        // ...mais toujours en base (masqués, pas détruits).
        ->and(Interlocuteur::withTrashed()->count())->toBe(1)
        ->and(Interaction::withTrashed()->count())->toBe(1)
        ->and(Tache::withTrashed()->count())->toBe(1);

    $contact->restore();

    expect(Interlocuteur::count())->toBe(1)
        ->and(Interaction::count())->toBe(1)
        ->and(Tache::count())->toBe(1);
});

it('exclut un contact supprimé de façon réversible de tout comptage', function () {
    $user = User::factory()->create();
    Contact::factory()->for($user, 'utilisateur')->create();
    $supprime = Contact::factory()->for($user, 'utilisateur')->create();

    $supprime->delete();

    expect(Contact::count())->toBe(1)
        ->and(Contact::withTrashed()->count())->toBe(2);
});

it('laisse survivre la tâche déclenchée par une interaction supprimée, sans lien d\'origine', function () {
    $user = User::factory()->create();
    $contact = Contact::factory()->for($user, 'utilisateur')->create();
    $interaction = Interaction::factory()->for($contact, 'contact')->create(['utilisateur_id' => $user->id]);
    $tache = Tache::factory()->for($contact, 'contact')->create([
        'utilisateur_id' => $user->id,
        'interaction_id' => $interaction->id,
    ]);

    // Suppression DÉFINITIVE de l'interaction (forceDelete).
    $interaction->forceDelete();

    $tache->refresh();

    expect($tache->exists)->toBeTrue()
        ->and($tache->interaction_id)->toBeNull();
});

it('laisse survivre les interactions qui mentionnaient un interlocuteur supprimé, sans référence', function () {
    $user = User::factory()->create();
    $contact = Contact::factory()->for($user, 'utilisateur')->create();
    $interlocuteur = Interlocuteur::factory()->for($contact, 'contact')->create();
    $interaction = Interaction::factory()->for($contact, 'contact')->create([
        'utilisateur_id' => $user->id,
        'interlocuteur_id' => $interlocuteur->id,
    ]);

    $interlocuteur->forceDelete();

    $interaction->refresh();

    expect($interaction->exists)->toBeTrue()
        ->and($interaction->interlocuteur_id)->toBeNull();
});

it('laisse survivre les emails déjà envoyés à la suppression de leur modèle', function () {
    $user = User::factory()->create();
    $contact = Contact::factory()->for($user, 'utilisateur')->create();
    $interaction = Interaction::factory()->for($contact, 'contact')->create(['utilisateur_id' => $user->id]);
    $modele = ModeleEmail::factory()->for($user, 'utilisateur')->create();

    $email = EmailEnvoye::factory()->for($contact, 'contact')->create([
        'utilisateur_id' => $user->id,
        'interaction_id' => $interaction->id,
        'modele_email_id' => $modele->id,
    ]);

    // Suppression définitive du modèle (pas de SoftDeletes).
    $modele->delete();

    $email->refresh();

    expect($email->exists)->toBeTrue()
        ->and($email->modele_email_id)->toBeNull()
        // Le texte parti fait foi : il reste intact.
        ->and($email->sujet)->not->toBeEmpty();
});

it('refuse en base la suppression d\'un utilisateur rattaché à des contacts', function () {
    $user = User::factory()->create();
    Contact::factory()->for($user, 'utilisateur')->create();

    expect(fn () => $user->delete())->toThrow(QueryException::class);
});

it('rend impossible en base le rattachement d\'une interaction à un contact d\'une autre entreprise', function () {
    $a = Entreprise::factory()->create();
    $b = Entreprise::factory()->create();

    $userA = User::factory()->for($a)->create();
    $userB = User::factory()->for($b)->create();
    $contactB = Contact::factory()->for($userB, 'utilisateur')->create();

    // Insertion brute pour court-circuiter la reprise d'entreprise_id des modèles
    // et éprouver la contrainte de BASE : (entreprise A, contact de B) n'existe
    // pas dans contacts(entreprise_id, id) → la FK composite doit rejeter.
    expect(fn () => DB::table('interactions')->insert([
        'entreprise_id' => $a->id,
        'contact_id' => $contactB->id,
        'utilisateur_id' => $userA->id,
        'type' => 'note',
        'date_evenement' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});
