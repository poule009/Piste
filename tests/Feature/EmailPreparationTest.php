<?php

use App\Models\Contact;
use App\Models\Entreprise;
use App\Models\Interlocuteur;
use App\Models\ModeleEmail;
use App\Models\User;

use function Pest\Laravel\actingAs;

/*
|--------------------------------------------------------------------------
| La préparation d'un email, de la fiche au mailto: (§3.5, §3.6, §7).
|
| Piste n'envoie rien : il prépare un destinataire, un sujet, un corps, et rend
| un lien. Le bouton n'est jamais muet — chaque cas mène quelque part.
|--------------------------------------------------------------------------
*/

/**
 * @return array{0: User, 1: Contact}
 */
function agentEtFiche(): array
{
    $agent = User::factory()->for(Entreprise::factory())->create(['name' => 'Kóli Diagne']);

    return [$agent, Contact::factory()->for($agent, 'utilisateur')->create(['nom' => 'Pharmacie Sahel'])];
}

it('affiche le bouton « Email » sur la fiche, à côté de « Compte-rendu »', function () {
    [$agent, $contact] = agentEtFiche();

    actingAs($agent)->get(route('contacts.show', $contact))
        ->assertOk()
        ->assertSeeInOrder(['Compte-rendu', 'Email'], escape: false)
        ->assertSee(route('emails.choix', $contact), escape: false);
});

it('présélectionne le seul interlocuteur qui a une adresse', function () {
    [$agent, $contact] = agentEtFiche();

    Interlocuteur::factory()->for($contact)->create(['nom' => 'Fatou Ndiaye', 'email' => 'fatou@sahel.sn']);
    // Sans adresse : n'entre pas dans le choix.
    Interlocuteur::factory()->for($contact)->create(['nom' => 'Moussa Fall', 'email' => null]);

    $reponse = actingAs($agent)->get(route('emails.choix', $contact))->assertOk();

    expect($reponse->viewData('destinataire')->nom)->toBe('Fatou Ndiaye');

    // On saute l'étape « à qui » et on propose directement les modèles.
    $reponse->assertSee('Envoyer un email')
        ->assertSee('fatou@sahel.sn')
        ->assertDontSee('À qui écrivez-vous ?', escape: false);
});

it('demande le destinataire d\'abord quand plusieurs personnes ont une adresse', function () {
    [$agent, $contact] = agentEtFiche();

    Interlocuteur::factory()->for($contact)->create(['nom' => 'Fatou Ndiaye', 'email' => 'fatou@sahel.sn']);
    Interlocuteur::factory()->for($contact)->create(['nom' => 'Moussa Fall', 'email' => 'moussa@sahel.sn']);

    $reponse = actingAs($agent)->get(route('emails.choix', $contact))->assertOk();

    expect($reponse->viewData('destinataire'))->toBeNull()
        ->and($reponse->viewData('destinataires'))->toHaveCount(2);

    $reponse->assertSee('À qui écrivez-vous ?', escape: false)
        ->assertSee('Fatou Ndiaye')
        ->assertSee('Moussa Fall')
        ->assertDontSee('Écrire sans modèle', escape: false);
});

it('propose les modèles une fois le destinataire choisi', function () {
    [$agent, $contact] = agentEtFiche();

    $fatou = Interlocuteur::factory()->for($contact)->create(['nom' => 'Fatou Ndiaye', 'email' => 'fatou@sahel.sn']);
    Interlocuteur::factory()->for($contact)->create(['nom' => 'Moussa Fall', 'email' => 'moussa@sahel.sn']);

    ModeleEmail::factory()->for($agent, 'utilisateur')->create(['nom' => 'Suivi après visite']);

    actingAs($agent)->get(route('emails.choix', ['contact' => $contact, 'interlocuteur' => $fatou]))
        ->assertOk()
        ->assertSee('Suivi après visite')
        ->assertSee('Écrire sans modèle', escape: false);
});

it('propose toujours d\'écrire sans modèle, même sans aucun modèle', function () {
    [$agent, $contact] = agentEtFiche();

    Interlocuteur::factory()->for($contact)->create(['nom' => 'Fatou Ndiaye', 'email' => 'fatou@sahel.sn']);

    actingAs($agent)->get(route('emails.choix', $contact))
        ->assertOk()
        ->assertSee('Écrire sans modèle', escape: false);
});

it('emmène ajouter une adresse quand personne n\'en a une', function () {
    [$agent, $contact] = agentEtFiche();

    $moussa = Interlocuteur::factory()->for($contact)->create(['nom' => 'Moussa Fall', 'email' => null]);

    // Le bouton n'est ni muet ni grisé : il mène à l'étape qui manque (§3.5).
    actingAs($agent)->get(route('emails.choix', $contact))
        ->assertRedirect(route('emails.adresse', ['contact' => $contact, 'interlocuteur' => $moussa]));

    actingAs($agent)->get(route('emails.adresse', ['contact' => $contact, 'interlocuteur' => $moussa]))
        ->assertOk()
        ->assertSee('Aucune adresse email')
        ->assertSee('Email de Moussa Fall');
});

it('enregistre l\'adresse sur la fiche puis revient au flux d\'envoi', function () {
    [$agent, $contact] = agentEtFiche();

    $moussa = Interlocuteur::factory()->for($contact)->create(['nom' => 'Moussa Fall', 'email' => null]);

    actingAs($agent)->patch(route('interlocuteurs.email', $moussa), ['email' => 'Moussa@Sahel.SN'])
        ->assertRedirect(route('emails.choix', ['contact' => $contact, 'interlocuteur' => $moussa]));

    // Enregistrée POUR DE BON, et normalisée en minuscules par le modèle.
    expect($moussa->refresh()->email)->toBe('moussa@sahel.sn');

    // Le détour ne se reproduit pas.
    actingAs($agent)->get(route('emails.choix', $contact))->assertOk();
});

it('refuse une adresse mal formée sans rien enregistrer', function () {
    [$agent, $contact] = agentEtFiche();

    $moussa = Interlocuteur::factory()->for($contact)->create(['nom' => 'Moussa Fall', 'email' => null]);

    actingAs($agent)->patch(route('interlocuteurs.email', $moussa), ['email' => 'pas-une-adresse'])
        ->assertSessionHasErrors('email');

    expect($moussa->refresh()->email)->toBeNull();
});

it('emmène créer un interlocuteur quand la pharmacie n\'en a aucun', function () {
    [$agent, $contact] = agentEtFiche();

    actingAs($agent)->get(route('emails.choix', $contact))
        ->assertRedirect(route('interlocuteurs.create', $contact));

    actingAs($agent)->get(route('interlocuteurs.create', $contact))
        ->assertOk()
        ->assertSee('Personne à qui écrire');
});

it('remplit le modèle et construit le mailto encodé', function () {
    [$agent, $contact] = agentEtFiche();

    $fatou = Interlocuteur::factory()->for($contact)->create(['nom' => 'Fatou Ndiaye', 'email' => 'fatou@sahel.sn']);

    $modele = ModeleEmail::factory()->for($agent, 'utilisateur')->create([
        'nom' => 'Suivi après visite',
        'sujet' => 'Suite à notre rencontre — {pharmacie}',
        'corps' => "Bonjour {interlocuteur},\n\nÀ bientôt,\n{moi}",
    ]);

    $reponse = actingAs($agent)->get(route('emails.ecrire', [
        'contact' => $contact, 'interlocuteur' => $fatou, 'modele' => $modele,
    ]))->assertOk();

    // Le texte est résolu…
    expect($reponse->viewData('sujet'))->toBe('Suite à notre rencontre — Pharmacie Sahel')
        ->and($reponse->viewData('corps'))->toBe("Bonjour Fatou Ndiaye,\n\nÀ bientôt,\nKóli Diagne")
        ->and($reponse->viewData('trous'))->toHaveCount(0);

    // … et le lien construit côté serveur porte ce texte-là, encodé.
    $mailto = $reponse->viewData('mailto');

    expect($mailto)->toStartWith('mailto:fatou@sahel.sn?')
        ->and($mailto)->toContain('Pharmacie%20Sahel')
        ->and($mailto)->toContain('%0A%0A')
        ->and($mailto)->toContain('K%C3%B3li%20Diagne');

    $reponse->assertSee('Ouvrir dans mon app mail')
        ->assertSee('Fatou Ndiaye');
});

it('ouvre un écran vide pour « écrire sans modèle »', function () {
    [$agent, $contact] = agentEtFiche();

    $fatou = Interlocuteur::factory()->for($contact)->create(['nom' => 'Fatou Ndiaye', 'email' => 'fatou@sahel.sn']);

    $reponse = actingAs($agent)->get(route('emails.ecrire', [
        'contact' => $contact, 'interlocuteur' => $fatou,
    ]))->assertOk();

    expect($reponse->viewData('sujet'))->toBe('')
        ->and($reponse->viewData('corps'))->toBe('')
        ->and($reponse->viewData('modele'))->toBeNull();

    $reponse->assertSee('Ouvrir dans mon app mail');
});

it('signale une variable sans valeur sans jamais bloquer l\'envoi', function () {
    [$agent, $contact] = agentEtFiche();

    // Interlocuteur sans nom : cas rare, mais la variable ne doit pas disparaître.
    $anonyme = Interlocuteur::factory()->for($contact)->create(['nom' => '', 'email' => 'contact@sahel.sn']);

    $modele = ModeleEmail::factory()->for($agent, 'utilisateur')->create([
        'sujet' => 'Bonjour', 'corps' => 'Bonjour {interlocuteur},',
    ]);

    $reponse = actingAs($agent)->get(route('emails.ecrire', [
        'contact' => $contact, 'interlocuteur' => $anonyme, 'modele' => $modele,
    ]))->assertOk();

    expect($reponse->viewData('corps'))->toBe('Bonjour {interlocuteur},')
        ->and($reponse->viewData('trous')->all())->toBe(['{interlocuteur}'])
        // Le lien est TOUT DE MÊME construit : signaler n'est pas bloquer.
        ->and($reponse->viewData('mailto'))->toStartWith('mailto:contact@sahel.sn?');

    $reponse->assertSee('Un blanc à compléter')
        ->assertSee('Ouvrir dans mon app mail');
});

it('ne prépare rien depuis la fiche d\'un collègue (404)', function () {
    [$agent] = agentEtFiche();

    $collegue = User::factory()->for($agent->entreprise)->create();
    $sienne = Contact::factory()->for($collegue, 'utilisateur')->create();
    Interlocuteur::factory()->for($sienne)->create(['email' => 'x@y.sn']);

    actingAs($agent)->get(route('emails.choix', $sienne))->assertNotFound();
    actingAs($agent)->get(route('emails.ecrire', $sienne))->assertNotFound();
    actingAs($agent)->post(route('emails.consigner', $sienne))->assertNotFound();
});

it('ignore un interlocuteur d\'une autre pharmacie glissé dans l\'URL', function () {
    [$agent, $contact] = agentEtFiche();

    Interlocuteur::factory()->for($contact)->create(['nom' => 'Fatou Ndiaye', 'email' => 'fatou@sahel.sn']);

    // Une personne d'une AUTRE pharmacie du même agent.
    $ailleurs = Interlocuteur::factory()
        ->for(Contact::factory()->for($agent, 'utilisateur')->create())
        ->create(['nom' => 'Awa Sow', 'email' => 'awa@ailleurs.sn']);

    $reponse = actingAs($agent)->get(route('emails.ecrire', [
        'contact' => $contact, 'interlocuteur' => $ailleurs,
    ]))->assertOk();

    // On retombe sur une personne de CE contact, jamais sur celle d'à côté.
    expect($reponse->viewData('destinataire')->email)->toBe('fatou@sahel.sn');
    $reponse->assertDontSee('awa@ailleurs.sn');
});

it('exige d\'être connecté pour tout le flux', function () {
    [, $contact] = agentEtFiche();

    $this->get(route('emails.choix', $contact))->assertRedirect(route('connexion'));
    $this->get(route('emails.ecrire', $contact))->assertRedirect(route('connexion'));
    $this->post(route('emails.consigner', $contact))->assertRedirect(route('connexion'));
});
