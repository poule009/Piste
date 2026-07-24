<?php

use App\Enums\TypeInteraction;
use App\Models\Contact;
use App\Models\Entreprise;
use App\Models\Interaction;
use App\Models\Tache;
use App\Models\User;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\actingAs;

/*
|--------------------------------------------------------------------------
| Relations métier et requêtes de liste (§6, §9).
|
| Les quatre requêtes jouées en permanence doivent s'écrire simplement et ne
| provoquer aucun N+1.
|--------------------------------------------------------------------------
*/

it('remonte les relances ouvertes d\'un agent, échues ou dues aujourd\'hui', function () {
    $entreprise = Entreprise::factory()->create();
    $agent = User::factory()->for($entreprise)->create();
    actingAs($agent);

    $contact = Contact::factory()->for($agent, 'utilisateur')->create();

    $enRetard = Tache::factory()->for($contact, 'contact')->enRetard()->create(['utilisateur_id' => $agent->id]);
    $aujourdhui = Tache::factory()->for($contact, 'contact')->aujourdhui()->create(['utilisateur_id' => $agent->id]);
    Tache::factory()->for($contact, 'contact')->aVenir()->create(['utilisateur_id' => $agent->id]);   // exclue : pas encore due
    Tache::factory()->for($contact, 'contact')->faite()->create(['utilisateur_id' => $agent->id, 'echeance' => today()->subDay()]); // exclue : faite

    $relances = Tache::whereBelongsTo($agent, 'utilisateur')
        ->ouvertes()
        ->dues()
        ->pluck('id');

    expect($relances->all())->toEqualCanonicalizing([$enRetard->id, $aujourdhui->id]);
});

it('renvoie l\'historique d\'un contact trié par date d\'événement, pas par date de saisie', function () {
    $entreprise = Entreprise::factory()->create();
    $agent = User::factory()->for($entreprise)->create();
    actingAs($agent);

    $contact = Contact::factory()->for($agent, 'utilisateur')->create();

    // Ordre de saisie (id croissant) VOLONTAIREMENT différent de l'ordre des
    // événements, pour prouver que le tri porte bien sur date_evenement.
    $recent = Interaction::factory()->for($contact, 'contact')->create(['utilisateur_id' => $agent->id, 'date_evenement' => now()->subDay()]);
    $ancien = Interaction::factory()->for($contact, 'contact')->create(['utilisateur_id' => $agent->id, 'date_evenement' => now()->subMonths(6)]);
    $milieu = Interaction::factory()->for($contact, 'contact')->create(['utilisateur_id' => $agent->id, 'date_evenement' => now()->subMonth()]);

    $fil = $contact->interactions()->orderByDesc('date_evenement')->pluck('id');

    expect($fil->all())->toBe([$recent->id, $milieu->id, $ancien->id]);
});

it('trouve les contacts n\'ayant jamais fait l\'objet d\'une interaction', function () {
    $entreprise = Entreprise::factory()->create();
    $agent = User::factory()->for($entreprise)->create();
    actingAs($agent);

    $jamaisTravaille = Contact::factory()->for($agent, 'utilisateur')->create();
    $travaille = Contact::factory()->for($agent, 'utilisateur')->create();
    Interaction::factory()->for($travaille, 'contact')->create(['utilisateur_id' => $agent->id]);

    $sansInteraction = Contact::doesntHave('interactions')->pluck('id');

    expect($sansInteraction->all())->toBe([$jamaisTravaille->id]);
});

it('trouve les contacts d\'une entreprise portant un nom donné, au-delà du périmètre d\'un agent', function () {
    $entreprise = Entreprise::factory()->create();
    $agentA = User::factory()->for($entreprise)->create();
    $agentB = User::factory()->for($entreprise)->create();

    // Doublon volontaire : deux agents, même nom, même entreprise.
    Contact::factory()->for($agentA, 'utilisateur')->create(['nom' => 'Pharmacie du Marché']);
    Contact::factory()->for($agentB, 'utilisateur')->create(['nom' => 'Pharmacie du Marché']);
    Contact::factory()->for($agentA, 'utilisateur')->create(['nom' => 'Pharmacie Autre']);

    // Connecté en tant qu'agent A : la détection de doublon interroge TOUTE
    // l'entreprise (le filtre par agent n'est pas appliqué ici), §3.8.
    actingAs($agentA);

    $doublons = Contact::where('nom', 'Pharmacie du Marché')->get();

    expect($doublons)->toHaveCount(2);
});

it('expose la dernière interaction et la tâche ouverte la plus urgente d\'un contact', function () {
    $entreprise = Entreprise::factory()->create();
    $agent = User::factory()->for($entreprise)->create();
    actingAs($agent);

    $contact = Contact::factory()->for($agent, 'utilisateur')->create();

    Interaction::factory()->for($contact, 'contact')->create(['utilisateur_id' => $agent->id, 'type' => TypeInteraction::Appel, 'date_evenement' => now()->subMonths(2)]);
    $derniere = Interaction::factory()->for($contact, 'contact')->create(['utilisateur_id' => $agent->id, 'type' => TypeInteraction::Visite, 'date_evenement' => now()->subDays(2)]);

    Tache::factory()->for($contact, 'contact')->create(['utilisateur_id' => $agent->id, 'echeance' => today()->addWeeks(2)]);
    $urgente = Tache::factory()->for($contact, 'contact')->create(['utilisateur_id' => $agent->id, 'echeance' => today()->addDay()]);
    Tache::factory()->for($contact, 'contact')->faite()->create(['utilisateur_id' => $agent->id, 'echeance' => today()]); // faite : ignorée

    $contact->refresh();

    expect($contact->derniereInteraction->id)->toBe($derniere->id)
        ->and($contact->tacheOuverteUrgente->id)->toBe($urgente->id)
        ->and($contact->aDesCoordonnees())->toBeTrue();
});

it('signale l\'absence de coordonnées sans provoquer d\'erreur', function () {
    $entreprise = Entreprise::factory()->create();
    $agent = User::factory()->for($entreprise)->create();

    $contact = Contact::factory()->for($agent, 'utilisateur')->sansCoordonnees()->create();

    expect($contact->aDesCoordonnees())->toBeFalse()
        ->and($contact->latitude)->toBeNull();
});

it('charge la dernière interaction et la tâche urgente de plusieurs contacts sans N+1', function () {
    $entreprise = Entreprise::factory()->create();
    $agent = User::factory()->for($entreprise)->create();
    actingAs($agent);

    // Plusieurs contacts, chacun avec interactions et tâches.
    $contacts = Contact::factory()->count(5)->for($agent, 'utilisateur')->create();
    foreach ($contacts as $contact) {
        Interaction::factory()->count(3)->for($contact, 'contact')->create(['utilisateur_id' => $agent->id]);
        Tache::factory()->count(2)->for($contact, 'contact')->create(['utilisateur_id' => $agent->id]);
    }

    DB::flushQueryLog();
    DB::enableQueryLog();

    $charges = Contact::with(['derniereInteraction', 'tacheOuverteUrgente'])->get();
    $charges->each(function (Contact $contact) {
        // Accès aux relations : ne doit déclencher AUCUNE requête supplémentaire.
        $contact->derniereInteraction?->id;
        $contact->tacheOuverteUrgente?->id;
    });

    // 1 requête (contacts) + 1 (derniereInteraction) + 1 (tacheOuverteUrgente).
    expect(DB::getQueryLog())->toHaveCount(3);

    DB::disableQueryLog();
});
