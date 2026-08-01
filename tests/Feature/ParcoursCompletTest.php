<?php

use App\Enums\ModeTravail;
use App\Enums\StatutContact;
use App\Enums\TypeInteraction;
use App\Models\Contact;
use App\Models\ModeleEmail;
use App\Models\Tache;
use App\Models\User;
use Illuminate\Support\Carbon;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertAuthenticated;
use function Pest\Laravel\post;

/*
|--------------------------------------------------------------------------
| PARCOURS DE BOUT EN BOUT (Phase 10 §5.1)
|
| UN test, une seule histoire, jouée d'un bout à l'autre comme un commercial
| la vivrait : il se connecte, ajoute une pharmacie avec son compte-rendu,
| retrouve la relance sur Ma journée le jour dit, la traite, puis prépare un
| email de suivi depuis un de ses modèles.
|
| CE QU'IL APPORTE, que les tests des phases précédentes n'apportent pas :
| ils vérifient chacun un maillon ; celui-ci vérifie que la CHAÎNE tient. Un
| compte-rendu qui n'engendre pas la bonne relance, une relance qui n'arrive
| pas sur le bon écran, un modèle d'email qui ne résout pas ses variables —
| chacun de ces trous passerait inaperçu d'un test de maillon, et casserait
| la journée de l'utilisateur.
|
| Il ne remplace donc AUCUN test existant ; il en est la couture.
|
| Requêtes HTTP réelles, pas de navigateur : le parcours est du HTML rendu par
| le serveur, formulaire après formulaire. Ce que ce test ne couvre pas — le
| comportement d'Alpine dans le navigateur — est traité écran par écran là où
| il se joue.
|--------------------------------------------------------------------------
*/

it('déroule une journée entière, de la connexion à l\'email de suivi', function () {
    /*
    |----------------------------------------------------------------------
    | 1. Le commercial se connecte
    |----------------------------------------------------------------------
    */
    $commercial = User::factory()->create([
        'email' => 'awa@laboratoire.test',
        'password' => 'mot-de-passe-du-jour',
    ]);

    // Un modèle d'email personnel, préparé un soir de la semaine précédente.
    $modele = ModeleEmail::factory()->for($commercial, 'utilisateur')->create([
        'nom' => 'Suite de visite',
        'sujet' => 'Notre échange, {etablissement}',
        'corps' => "Bonjour {interlocuteur},\n\nMerci pour votre accueil.\n\n{moi}",
    ]);

    post(route('connexion.store'), [
        'email' => 'awa@laboratoire.test',
        'password' => 'mot-de-passe-du-jour',
    ])->assertRedirect(route('ma-journee'));

    assertAuthenticated();

    // Journée vide au départ : c'est le point de comparaison de l'étape 3.
    actingAs($commercial)->get(route('ma-journee'))
        ->assertOk()
        ->assertDontSee('Pharmacie du Marché');

    /*
    |----------------------------------------------------------------------
    | 2. Devant la pharmacie : il l'ajoute AVEC son compte-rendu
    |
    | Le geste réel de la Phase 4 : une seule soumission crée la fiche, écrit
    | l'échange, fait bouger le statut et programme la relance.
    |----------------------------------------------------------------------
    */
    $dansTroisJours = Carbon::today()->addDays(3);

    actingAs($commercial)->get(route('contacts.create'))->assertOk();

    actingAs($commercial)
        ->from(route('contacts.create'))
        ->post(route('contacts.store'), [
            'nom' => 'Pharmacie du Marché',
            'zone' => 'Mermoz',
            'telephone' => '77 123 45 67',

            'avec_compte_rendu' => 1,
            'type' => TypeInteraction::Visite->value,
            'note' => 'Titulaire intéressé, veut voir le produit de plus près.',
            'date_evenement' => Carbon::today()->toDateString(),
            'statut' => StatutContact::Interesse->value,

            // La personne rencontrée, créée au passage — c'est elle qui recevra
            // l'email à l'étape 5.
            'nouvel_interlocuteur' => [
                'nom' => 'Dr Fall',
                'poste' => 'Titulaire',
                'email' => 'dr.fall@pharmacie.test',
            ],

            'relance_date' => $dansTroisJours->toDateString(),
            'relance_motif' => 'Repasser avec l\'échantillon',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $contact = Contact::query()->where('nom', 'Pharmacie du Marché')->sole();

    // Tout s'est écrit ensemble : la fiche, l'échange, le statut, la personne.
    expect($contact->utilisateur_id)->toBe($commercial->id)
        ->and($contact->statut)->toBe(StatutContact::Interesse)
        ->and($contact->interactions()->count())->toBe(1)
        ->and($contact->interlocuteurs()->count())->toBe(1);

    actingAs($commercial)->get(route('contacts.show', $contact))
        ->assertOk()
        ->assertSee('Pharmacie du Marché')
        ->assertSee('Dr Fall');

    /*
    |----------------------------------------------------------------------
    | 3. Trois jours plus tard : la relance remonte sur Ma journée
    |----------------------------------------------------------------------
    */
    $relance = Tache::query()->where('contact_id', $contact->id)->sole();

    expect($relance->utilisateur_id)->toBe($commercial->id)
        ->and($relance->echeance->toDateString())->toBe($dansTroisJours->toDateString())
        ->and($relance->fait_le)->toBeNull();

    // On avance jusqu'au jour dit — c'est le seul saut du parcours, et il est
    // indispensable : sans lui, la relance ne serait pas encore due.
    Carbon::setTestNow($dansTroisJours->copy()->setTime(8, 30));

    actingAs($commercial)->get(route('ma-journee'))
        ->assertOk()
        ->assertSee('Pharmacie du Marché')
        ->assertSee('Repasser avec l\'échantillon');

    /*
    |----------------------------------------------------------------------
    | 4. Il traite la relance
    |----------------------------------------------------------------------
    */
    actingAs($commercial)
        ->from(route('ma-journee'))
        ->post(route('taches.faite', $relance))
        ->assertRedirect(route('ma-journee'));

    expect($relance->fresh()->fait_le)->not->toBeNull();

    // Et l'écran est de nouveau vide : une relance traitée en sort.
    actingAs($commercial)->get(route('ma-journee'))
        ->assertOk()
        ->assertDontSee('Repasser avec l\'échantillon');

    /*
    |----------------------------------------------------------------------
    | 5. Il prépare l'email de suivi depuis son modèle
    |
    | Piste n'envoie rien (Phase 6 §2) : le bout de la chaîne est un lien
    | `mailto:` prêt à ouvrir, variables résolues.
    |----------------------------------------------------------------------
    */
    $interlocuteur = $contact->interlocuteurs()->sole();

    actingAs($commercial)->get(route('emails.choix', $contact))
        ->assertOk()
        ->assertSee('Suite de visite');

    $ecran = actingAs($commercial)->get(route('emails.ecrire', [
        'contact' => $contact,
        'modele' => $modele->id,
        'interlocuteur' => $interlocuteur->id,
    ]))->assertOk();

    // Les variables du modèle ont pris les valeurs de CETTE pharmacie et de CE
    // commercial : c'est la jointure que seul un parcours complet vérifie.
    $ecran->assertSee('Notre échange, Pharmacie du Marché')
        ->assertSee('Bonjour Dr Fall')
        // Le lien prêt à ouvrir : l'adresse en clair après « mailto: », le sujet
        // et le corps encodés en paramètres.
        ->assertSee('mailto:dr.fall@pharmacie.test?', escape: false)
        ->assertDontSee('{etablissement}')
        ->assertDontSee('{interlocuteur}')
        ->assertDontSee('{moi}');

    /*
    |----------------------------------------------------------------------
    | 6. De retour du client mail, il consigne l'envoi
    |----------------------------------------------------------------------
    */
    actingAs($commercial)
        ->from(route('emails.ecrire', $contact))
        ->post(route('emails.consigner', $contact), ['interlocuteur' => $interlocuteur->id])
        ->assertRedirect(route('relances.create', $contact));

    expect($contact->interactions()->count())->toBe(2);

    $trace = $contact->interactions()->latest('id')->first();

    expect($trace->type)->toBe(TypeInteraction::Email)
        ->and($trace->note)->toContain('Dr Fall')
        ->and($trace->utilisateur_id)->toBe($commercial->id);

    // L'historique de la pharmacie raconte maintenant la journée en entier.
    actingAs($commercial)->get(route('contacts.historique', $contact))
        ->assertOk()
        ->assertSee('Titulaire intéressé, veut voir le produit de plus près.')
        ->assertSee('Email envoyé à Dr Fall');

    Carbon::setTestNow();
});

it('déroule le même parcours pour un commercial exclusivement au téléphone', function () {
    // Même chaîne, autre canal : le type d'interaction est FORCÉ à « appel » par
    // le serveur (Phase 4 §3.4), quoi que le formulaire envoie. Ce second
    // passage vérifie que ce forçage ne casse aucun maillon en aval.
    $commercial = User::factory()->mode(ModeTravail::Telephone)->create();

    actingAs($commercial)
        ->from(route('contacts.create'))
        ->post(route('contacts.store'), [
            'nom' => 'Pharmacie Téléphonique',
            'avec_compte_rendu' => 1,
            'type' => TypeInteraction::Visite->value,   // ignoré côté serveur
            'note' => 'Premier appel, à rappeler la semaine prochaine.',
            'date_evenement' => Carbon::today()->toDateString(),
            'statut' => StatutContact::EnReflexion->value,
            'relance_date' => Carbon::today()->addDay()->toDateString(),
            'relance_motif' => 'Rappeler le titulaire',
        ])
        ->assertSessionHasNoErrors();

    $contact = Contact::query()->where('nom', 'Pharmacie Téléphonique')->sole();

    expect($contact->interactions()->sole()->type)->toBe(TypeInteraction::Appel);

    Carbon::setTestNow(Carbon::tomorrow()->setTime(9, 0));

    actingAs($commercial)->get(route('ma-journee'))
        ->assertOk()
        ->assertSee('Rappeler le titulaire');

    Carbon::setTestNow();
});
