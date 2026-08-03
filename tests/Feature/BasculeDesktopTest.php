<?php

use App\Enums\ModeTravail;
use App\Models\Contact;
use App\Models\Entreprise;
use App\Models\Tache;
use App\Models\User;

use function Pest\Laravel\actingAs;

/*
|--------------------------------------------------------------------------
| Phase 12 — la bascule desktop des écrans de l'agent.
|
| CE QUE CES TESTS PEUVENT VÉRIFIER, ET CE QU'ILS NE PEUVENT PAS.
|
| La bascule elle-même est du CSS : c'est le navigateur qui décide, à 900px, ce
| qui s'affiche. Un test HTTP n'a pas de largeur de fenêtre — il ne peut donc pas
| constater qu'un élément est visible ou masqué.
|
| Ce qu'il PEUT constater, et qui est l'essentiel de la garantie :
|
|   - que le balisage MOBILE est toujours servi, intact, sur chaque écran : c'est
|     la promesse « rien ne change en dessous du seuil » (§6). Une régression y
|     supprimerait un élément du HTML, pas seulement de l'affichage ;
|   - que le balisage DESKTOP est bien là, avec les classes du seuil, prêt à
|     prendre le relais ;
|   - que les deux ne coexistent JAMAIS visibles : chacun porte la classe qui
|     l'efface de l'autre côté du seuil ;
|   - que le maître-détail, lui, n'est pas que du CSS — le fragment de fiche et
|     la sélection par URL sont du serveur, et se testent pour de bon.
|
| Ce qui reste hors de portée d'un test de rendu (positions calculées, bascule au
| redimensionnement en direct) tient à la mécanique CSS elle-même : une seule
| feuille, aucun état stocké, aucune décision côté serveur — voir §2.1.
|--------------------------------------------------------------------------
*/

/**
 * @return array{0: User, 1: Contact}
 */
function agentAvecFiche(array $attributs = []): array
{
    $agent = User::factory()->for(Entreprise::factory())->create($attributs);

    return [$agent, Contact::factory()->for($agent, 'utilisateur')->create(['nom' => 'Pharmacie Sahel', 'zone' => 'Mermoz'])];
}

/*
|--------------------------------------------------------------------------
| 1. Sous le seuil : le mobile est intact
|--------------------------------------------------------------------------
*/

it('sert toujours le balisage mobile de chaque écran de l\'agent', function (string $route) {
    [$agent] = agentAvecFiche();

    actingAs($agent)->get(route($route))
        ->assertOk()
        // La barre du bas, avec ses quatre entrées : la navigation du téléphone.
        ->assertSee('aria-label="Navigation principale"', escape: false)
        ->assertSee('Ma journée')
        ->assertSee('Contacts');
})->with(['ma-journee', 'contacts.index', 'carte', 'profil']);

it('garde le tiroir filtre & tri de la liste, et son bouton pleine largeur', function () {
    [$agent] = agentAvecFiche();

    actingAs($agent)->get(route('contacts.index'))
        ->assertOk()
        // Le tiroir montant de la Phase 3, avec ses cibles tactiles de 48px.
        ->assertSee('Afficher')
        ->assertSee('Récents d\'abord')
        ->assertSee('min-h-tactile', escape: false);
});

it('ne masque le mobile QUE par une classe de seuil, jamais en le retirant', function () {
    [$agent] = agentAvecFiche();

    $html = actingAs($agent)->get(route('contacts.index'))->assertOk()->getContent();

    // La barre du bas et l'en-tête navy sont servis, et s'effacent au-dessus du
    // seuil : c'est bien une bascule, pas une suppression conditionnelle.
    expect($html)->toContain('bureau:hidden');
});

/*
|--------------------------------------------------------------------------
| 2. Au-dessus du seuil : la nav verticale
|--------------------------------------------------------------------------
*/

it('pose la nav verticale sur les quatre écrans de l\'agent', function (string $route) {
    [$agent] = agentAvecFiche();

    actingAs($agent)->get(route($route))
        ->assertOk()
        // La colonne de la Phase 8, réutilisée : mêmes 230px, même fond navy.
        ->assertSee('w-[230px]', escape: false)
        ->assertSee('bureau:flex', escape: false);
})->with(['ma-journee', 'contacts.index', 'carte', 'profil']);

it('donne à l\'agent ses quatre entrées, et rien de plus', function () {
    [$agent] = agentAvecFiche();

    $reponse = actingAs($agent)->get(route('ma-journee'))->assertOk();

    $reponse->assertSeeInOrder(['Ma journée', 'Contacts', 'Carte', 'Profil'], escape: false);

    // Le pilotage n'est pas le sien : ni le lien, ni les écrans (§2.2).
    $reponse->assertDontSee('Espace Responsable');
});

it('masque l\'entrée Carte au commercial exclusivement téléphone, comme la barre du bas', function () {
    [$agent] = agentAvecFiche(['mode_travail' => ModeTravail::Telephone]);

    actingAs($agent)->get(route('ma-journee'))
        ->assertOk()
        ->assertDontSee(route('carte'));
});

it('donne au responsable un lien séparé vers le pilotage, jamais mêlé à ses entrées', function () {
    $responsable = User::factory()->for(Entreprise::factory())->responsable()->create();

    $reponse = actingAs($responsable)->get(route('ma-journee'))->assertOk();

    // Le lien existe, APRÈS les quatre entrées de l'agent et après la séparation.
    $reponse->assertSeeInOrder(['Profil', 'Espace Responsable'], escape: false);

    // Et les entrées du pilotage ne sont nulle part : les deux nav ne se
    // mélangent jamais dans un même écran (§2.2).
    $reponse->assertDontSee('Tableau de bord');
    $reponse->assertDontSee('Tous les contacts');
});

it('ne mêle pas davantage les entrées de l\'agent à la nav du pilotage', function () {
    $responsable = User::factory()->for(Entreprise::factory())->responsable()->create();

    actingAs($responsable)->get(route('responsable.tableau-de-bord'))
        ->assertOk()
        ->assertSee('Tableau de bord')
        ->assertSee('Retour à mes pistes')
        ->assertDontSee('Ma journée');
});

/*
|--------------------------------------------------------------------------
| 3. Ma journée — bandeau de retards, puis deux colonnes
|--------------------------------------------------------------------------
*/

it('met les retards en bandeau pleine largeur au-dessus des deux colonnes', function () {
    [$agent, $contact] = agentAvecFiche();

    Tache::factory()->for($contact)->enRetard()->create(['libelle' => 'Rappeler pour le devis']);
    Tache::factory()->for($contact)->aujourdhui()->rendezVous('15:30')->create(['libelle' => 'Signature']);

    $html = actingAs($agent)->get(route('ma-journee'))->assertOk()->getContent();

    expect($html)
        ->toContain('bureau:grid-cols-2')       // les deux colonnes
        ->toContain('bureau:col-span-2')        // le bandeau, qui les enjambe
        ->toContain('bureau:bg-rouge-doux');    // et son fond
});

it('n\'affiche aucun bandeau de retards quand il n\'y en a pas', function () {
    [$agent, $contact] = agentAvecFiche();

    Tache::factory()->for($contact)->aujourdhui()->create(['libelle' => 'Déposer la documentation']);

    $html = actingAs($agent)->get(route('ma-journee'))->assertOk()->getContent();

    // Un groupe vide ne rend rien du tout — ni titre, ni bandeau, ni « 0 ».
    expect($html)->not->toContain('bureau:bg-rouge-doux');
    expect($html)->not->toContain('En retard');
});

it('n\'ajoute aucun contenu à Ma journée par rapport à la version mobile', function () {
    [$agent, $contact] = agentAvecFiche();

    Tache::factory()->for($contact)->aujourdhui()->create(['libelle' => 'Déposer la documentation']);

    actingAs($agent)->get(route('ma-journee'))
        ->assertOk()
        // Les deux mêmes gestes par carte, et eux seuls.
        ->assertSee('Fait')
        ->assertSee('Reporter')
        ->assertSee('Déposer la documentation');
});

/*
|--------------------------------------------------------------------------
| 4. Contacts — le maître-détail
|--------------------------------------------------------------------------
*/

it('rend la liste en colonne et un panneau de détail à côté', function () {
    [$agent] = agentAvecFiche();

    $html = actingAs($agent)->get(route('contacts.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('bureau:w-[340px]')     // la colonne de gauche
        ->toContain('data-detail-contact')  // le conteneur stable du détail
        ->toContain('data-contact=');       // les cartes, marquées pour le JS
});

it('invite à choisir une fiche tant qu\'aucune n\'est sélectionnée', function () {
    [$agent] = agentAvecFiche();

    actingAs($agent)->get(route('contacts.index'))
        ->assertOk()
        ->assertSee('Choisissez une fiche');
});

it('rend la fiche choisie dans le panneau quand l\'adresse la désigne', function () {
    [$agent, $contact] = agentAvecFiche();

    actingAs($agent)->get(route('contacts.index', ['selection' => $contact->id]))
        ->assertOk()
        // La liste est toujours là, ET la fiche est ouverte à côté.
        ->assertSee('Rechercher un nom, une zone, un numéro')
        ->assertSee('Pharmacie Sahel')
        ->assertSee('Historique')
        ->assertSee('Interlocuteurs')
        ->assertDontSee('Choisissez une fiche');
});

it('renvoie le détail seul en fragment, sans le gabarit d\'écran', function () {
    [$agent, $contact] = agentAvecFiche();

    $reponse = actingAs($agent)->get(route('contacts.show', $contact).'?fragment=detail')->assertOk();

    $reponse->assertViewIs('contacts._detail')->assertSee('Pharmacie Sahel');

    // Un fragment, pas une page : ni <html>, ni barre du bas, ni nav verticale.
    expect($reponse->getContent())
        ->not->toContain('<!DOCTYPE')
        ->not->toContain('aria-label="Navigation principale"');
});

it('retombe sur l\'état vide plutôt que de confirmer l\'existence d\'une fiche hors périmètre', function () {
    [$agent] = agentAvecFiche();
    [, $ailleurs] = agentAvecFiche(); // un autre agent, une autre entreprise

    actingAs($agent)->get(route('contacts.index', ['selection' => $ailleurs->id]))
        ->assertOk()                       // la LISTE, elle, est valide
        ->assertSee('Choisissez une fiche');
});

it('ignore une sélection qui n\'est pas un identifiant', function () {
    [$agent] = agentAvecFiche();

    actingAs($agent)->get(route('contacts.index', ['selection' => 'nouveau']))
        ->assertOk()
        ->assertSee('Choisissez une fiche');
});

it('garde le fragment de détail hors de portée d\'un autre agent', function () {
    [$agent] = agentAvecFiche();
    [, $ailleurs] = agentAvecFiche();

    actingAs($agent)->get(route('contacts.show', $ailleurs).'?fragment=detail')
        ->assertNotFound();
});

it('ouvre le filtre en menu ancré sur grand écran, en tiroir sur téléphone', function () {
    [$agent] = agentAvecFiche();

    $html = actingAs($agent)->get(route('contacts.index'))->assertOk()->getContent();

    // Le menu ancré : présent, et invisible sous le seuil.
    expect($html)->toContain('bureau:inline-block');

    // Les mêmes options des deux côtés — le partiel est rendu deux fois.
    expect(substr_count($html, 'Nom A → Z'))->toBe(2);
});

it('garde le bouton « + » flottant, décalé là où la barre du bas a disparu', function () {
    [$agent] = agentAvecFiche();

    $html = actingAs($agent)->get(route('contacts.index'))->assertOk()->getContent();

    expect($html)->toContain('bg-amber')->toContain('bureau:bottom-8');
});

/*
|--------------------------------------------------------------------------
| 5. Les formulaires en modale
|--------------------------------------------------------------------------
*/

it('porte le compte-rendu et la relance en modale dans le panneau de détail', function () {
    [$agent, $contact] = agentAvecFiche();

    $html = actingAs($agent)->get(route('contacts.show', $contact).'?fragment=detail')
        ->assertOk()->getContent();

    expect($html)
        ->toContain('aria-modal="true"')
        ->toContain(route('comptes-rendus.store', $contact))
        ->toContain(route('relances.store', $contact));
});

it('sert dans la modale EXACTEMENT le formulaire des écrans pleins', function () {
    [$agent, $contact] = agentAvecFiche();

    $modale = actingAs($agent)->get(route('contacts.show', $contact).'?fragment=detail')
        ->assertOk()->getContent();
    $pleinEcran = actingAs($agent)->get(route('comptes-rendus.create', $contact))
        ->assertOk()->getContent();

    // Les mêmes champs, les mêmes noms : seul le contenant change (§4).
    foreach (['name="note"', 'name="statut"', 'name="date_evenement"', 'name="relance_date"'] as $champ) {
        expect($modale)->toContain($champ);
        expect($pleinEcran)->toContain($champ);
    }
});

it('n\'alourdit pas la fiche pleine page des formulaires de la modale', function () {
    [$agent, $contact] = agentAvecFiche();

    // La fiche du téléphone n'ouvre pas de modale : elle ne paie donc ni les
    // formulaires, ni la requête d'interlocuteurs par vue récente.
    actingAs($agent)->get(route('contacts.show', $contact))
        ->assertOk()
        ->assertDontSee('aria-modal="true"', escape: false);
});

/*
|--------------------------------------------------------------------------
| 6. Carte — liste permanente, plus de carte-info
|--------------------------------------------------------------------------
*/

it('affiche la liste par proximité en permanence à droite', function () {
    [$agent, $contact] = agentAvecFiche();
    $contact->update(['latitude' => 14.71, 'longitude' => -17.46]);

    $html = actingAs($agent)->get(route('carte'))->assertOk()->getContent();

    expect($html)
        ->toContain('aria-label="Autour de vous"')
        ->toContain('w-[300px]');
});

it('efface la carte-info flottante et le bouton « Liste » au-dessus du seuil', function () {
    [$agent, $contact] = agentAvecFiche();
    $contact->update(['latitude' => 14.71, 'longitude' => -17.46]);

    $html = actingAs($agent)->get(route('carte'))->assertOk()->getContent();

    // La carte-info reste servie — elle est celle du téléphone — mais porte la
    // classe qui l'efface au seuil, comme la ligne de contrôle et son « Liste ».
    expect($html)
        ->toContain('aria-label="Contact choisi"')
        ->toContain('bureau:hidden');

    expect(substr_count($html, 'bureau:hidden'))->toBeGreaterThanOrEqual(3);
});

it('laisse la carte hors de portée du commercial exclusivement téléphone, en desktop comme ailleurs', function () {
    [$agent] = agentAvecFiche(['mode_travail' => ModeTravail::Telephone]);

    // 404 et non 403, comme en Phase 7 : pour lui, cet écran n'existe pas.
    actingAs($agent)->get(route('carte'))->assertNotFound();
});

/*
|--------------------------------------------------------------------------
| 7. Profil — centré, rien d'autre
|--------------------------------------------------------------------------
*/

it('centre le profil sans toucher à un seul de ses champs', function () {
    [$agent] = agentAvecFiche();

    $reponse = actingAs($agent)->get(route('profil'))->assertOk();

    expect($reponse->getContent())->toContain('bureau:max-w-[520px]');

    $reponse
        ->assertSee('Votre nom')
        ->assertSee('Comment travaillez-vous ?', escape: false)
        ->assertSee('Changer mon mot de passe')
        ->assertSee('Se déconnecter');
});

/*
|--------------------------------------------------------------------------
| 8. L'onboarding reste strictement mobile (§2.8)
|--------------------------------------------------------------------------
*/

it('ne donne aucune disposition desktop à la présentation', function () {
    $nouveau = User::factory()->for(Entreprise::factory())->create(['onboarding_vu' => false]);

    $html = actingAs($nouveau)->get(route('onboarding.index'))->assertOk()->getContent();

    // Ni nav verticale, ni redisposition : le gabarit téléphone, centré.
    expect($html)
        ->not->toContain('w-[230px]')
        ->not->toContain('bureau:grid');
});
