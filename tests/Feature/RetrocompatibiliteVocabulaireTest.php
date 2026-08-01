<?php

use App\Models\Contact;
use App\Models\Entreprise;
use App\Models\Interlocuteur;
use App\Models\ModeleEmail;
use App\Models\User;
use App\Services\PreparationEmail;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
|--------------------------------------------------------------------------
| LA RÉTROCOMPATIBILITÉ (Phase 11 §2.2, §2.5, §6)
|
| Cette phase rend configurable ce qui était écrit en dur. Elle arrive donc
| sur une base qui tourne déjà — l'entreprise de Kóli et ses modèles d'email
| écrits en Phase 6. Rien de ce qui existait ne doit se retrouver cassé ou
| vide au déploiement.
|
| Deux migrations sont ici sous surveillance :
|   · celle du schéma, qui remplit le vocabulaire des entreprises existantes ;
|   · celle des données, qui réécrit {pharmacie} en {etablissement}.
|
| Elles ont DÉJÀ tourné quand ces tests s'exécutent (la base de test est
| migrée). On rejoue donc leur situation de départ à la main — colonnes vidées,
| modèles réécrits à l'ancienne — pour vérifier ce qu'elles produisent, plutôt
| que de constater l'état final sans savoir d'où il vient.
|--------------------------------------------------------------------------
*/

/**
 * Rejoue la migration de vocabulaire sur les entreprises actuellement en base,
 * exactement comme la migration l'écrit.
 */
function rejouerLaMigrationDeVocabulaire(): void
{
    DB::table('entreprises')->update([
        'nom_cible_singulier' => 'pharmacie',
        'nom_cible_pluriel' => 'pharmacies',
    ]);
}

it('donne un vocabulaire aux entreprises qui existaient avant la phase', function () {
    // L'état d'avant : les colonnes existent mais ne sont pas remplies.
    $entreprise = Entreprise::factory()->sansVocabulaire()->create();

    rejouerLaMigrationDeVocabulaire();

    expect($entreprise->fresh()->cible())->toBe('pharmacie')
        ->and($entreprise->fresh()->cible(pluriel: true))->toBe('pharmacies');
});

it('n\'oublie aucune entreprise, y compris archivée', function () {
    // SoftDeletes : une entreprise archivée peut être restaurée, elle doit donc
    // porter un vocabulaire comme les autres. La migration passe par DB::table
    // précisément pour qu'aucun global scope ne l'en écarte.
    $active = Entreprise::factory()->sansVocabulaire()->create();
    $archivee = Entreprise::factory()->sansVocabulaire()->create();
    $archivee->delete();

    rejouerLaMigrationDeVocabulaire();

    expect(DB::table('entreprises')->whereNull('nom_cible_singulier')->count())->toBe(0)
        ->and(DB::table('entreprises')->whereNull('nom_cible_pluriel')->count())->toBe(0);

    expect($active->fresh()->cible())->toBe('pharmacie');
    expect(Entreprise::withTrashed()->find($archivee->id)->cible())->toBe('pharmacie');
});

it('ne laisse aucune entreprise avec un vocabulaire vide après migration', function () {
    Entreprise::factory()->count(3)->sansVocabulaire()->create();

    rejouerLaMigrationDeVocabulaire();

    Entreprise::withTrashed()->get()->each(function (Entreprise $entreprise): void {
        expect($entreprise->nom_cible_singulier)->not->toBeEmpty()
            ->and($entreprise->nom_cible_pluriel)->not->toBeEmpty();
    });
});

/*
|--------------------------------------------------------------------------
| La variable d'email (§2.5)
|--------------------------------------------------------------------------
*/

it('résout {etablissement} avec le nom du contact', function () {
    $service = new PreparationEmail;

    $contact = Contact::factory()->create(['nom' => 'Clinique du Point E']);
    $interlocuteur = Interlocuteur::factory()->for($contact)->create(['nom' => 'Fatou Ndiaye']);
    $moi = User::factory()->create(['name' => 'Kóli Diagne']);

    $valeurs = $service->valeurs($contact, $interlocuteur, $moi);

    expect($service->resoudre('Proposition pour {etablissement}', $valeurs))
        ->toBe('Proposition pour Clinique du Point E');
});

it('ne connaît plus {pharmacie} : la variable a disparu du produit', function () {
    expect(PreparationEmail::VARIABLES)
        ->toBe(['interlocuteur', 'etablissement', 'moi'])
        ->not->toContain('pharmacie');
});

it('réécrit les modèles d\'email existants vers {etablissement}', function () {
    $utilisateur = User::factory()->create();

    // L'état d'avant : un modèle écrit en Phase 6, avec l'ancienne variable
    // dans le sujet ET dans le corps.
    $modele = ModeleEmail::factory()->for($utilisateur, 'utilisateur')->create();
    DB::table('modeles_email')->where('id', $modele->id)->update([
        'sujet' => 'Proposition pour {pharmacie}',
        'corps' => "Bonjour {interlocuteur},\n\nnotre offre pour {pharmacie}.\n\n{moi}",
    ]);

    rejouerLaMigrationDesModeles();

    $reecrit = $modele->fresh();

    expect($reecrit->sujet)->toBe('Proposition pour {etablissement}')
        ->and($reecrit->corps)->toContain('{etablissement}')
        ->and($reecrit->corps)->not->toContain('{pharmacie}')
        // Le reste du texte est intact : la migration remplace, elle ne réécrit pas.
        ->and($reecrit->corps)->toContain('{interlocuteur}')
        ->and($reecrit->corps)->toContain('{moi}');
});

it('ne laisse aucun {pharmacie} en base, toutes entreprises confondues', function () {
    // Deux entreprises, deux modèles : la migration ne s'arrête pas à la
    // première (§6). Un modèle appartenant à une entreprise qu'on ne regarde
    // pas resterait cassé sans que personne ne le voie.
    $ici = User::factory()->create();
    $ailleurs = User::factory()->for(Entreprise::factory())->create();

    foreach ([$ici, $ailleurs] as $proprietaire) {
        $modele = ModeleEmail::factory()->for($proprietaire, 'utilisateur')->create();
        DB::table('modeles_email')->where('id', $modele->id)->update([
            'sujet' => 'Pour {pharmacie}',
            'corps' => 'Bonjour, à propos de {pharmacie}.',
        ]);
    }

    rejouerLaMigrationDesModeles();

    $restants = DB::table('modeles_email')
        ->where('sujet', 'like', '%{pharmacie}%')
        ->orWhere('corps', 'like', '%{pharmacie}%')
        ->count();

    expect($restants)->toBe(0);
});

it('laisse intact un modèle qui ne contenait pas la variable', function () {
    $utilisateur = User::factory()->create();

    $modele = ModeleEmail::factory()->for($utilisateur, 'utilisateur')->create();
    DB::table('modeles_email')->where('id', $modele->id)->update([
        'sujet' => 'Merci de votre accueil',
        'corps' => "Bonjour {interlocuteur},\n\nà bientôt.\n\n{moi}",
    ]);

    rejouerLaMigrationDesModeles();

    expect($modele->fresh()->sujet)->toBe('Merci de votre accueil')
        ->and($modele->fresh()->corps)->toBe("Bonjour {interlocuteur},\n\nà bientôt.\n\n{moi}");
});

/*
|--------------------------------------------------------------------------
| Les écrans de la Phase 6 après renommage
|--------------------------------------------------------------------------
*/

it('propose {etablissement} et non {pharmacie} à l\'édition d\'un modèle', function () {
    $utilisateur = User::factory()->create();

    actingAs($utilisateur)->get(route('modeles.create'))
        ->assertOk()
        ->assertSee('{etablissement}')
        ->assertDontSee('{pharmacie}');
});

/**
 * Rejoue la migration de données des modèles d'email, avec le même SQL.
 */
function rejouerLaMigrationDesModeles(): void
{
    DB::table('modeles_email')->update([
        'sujet' => DB::raw("replace(sujet, '{pharmacie}', '{etablissement}')"),
        'corps' => DB::raw("replace(corps, '{pharmacie}', '{etablissement}')"),
    ]);
}
