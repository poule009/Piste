<?php

namespace App\Console\Commands;

use App\Enums\StatutContact;
use App\Enums\TypeInteraction;
use App\Models\Contact;
use App\Models\Interaction;
use App\Models\Interlocuteur;
use App\Models\Tache;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Console\ConfirmableTrait;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Remplit un compte EXISTANT de pharmacies fictives, pour voir l'application
 * telle qu'elle sera une fois utilisée.
 *
 * ======================================================================
 *  POURQUOI CETTE COMMANDE PLUTÔT QUE LE DemoSeeder
 * ======================================================================
 *
 * [[Database\Seeders\DemoSeeder]] est un jeu de démonstration LOCAL : il crée
 * deux entreprises et cinq comptes connectables dont le mot de passe est
 * « password ». Le lancer sur un serveur public ouvrirait cinq portes, dont deux
 * comptes responsables. Cette commande, elle :
 *
 *   - ne crée AUCUN utilisateur et ne touche à AUCUN mot de passe ;
 *   - rattache tout à un compte qui existe déjà, désigné par son adresse ;
 *   - ne vide ni ne recrée aucune table (jamais de migrate:fresh) ;
 *   - sait faire marche arrière (--purge), parce que ces données atterrissent
 *     dans un vrai compte et devront en repartir.
 *
 * ======================================================================
 *  AUCUNE FACTORY ICI — ET C'EST VOLONTAIRE
 * ======================================================================
 *
 * Les factories reposent sur `fake()`, fourni par fakerphp/faker, qui est en
 * require-dev : absent en production, où Composer installe sans les dépendances
 * de développement. Une commande destinée à tourner sur le serveur ne peut donc
 * RIEN emprunter à database/factories — elle tomberait sur « Call to undefined
 * function fake() ». Tout est écrit ici en dur, ce qui a d'ailleurs un mérite
 * propre : le jeu de démonstration est identique d'une exécution à l'autre.
 *
 * Les pharmacies portent des noms fixes, listés dans PHARMACIES : c'est ce qui
 * permet à --purge de retrouver exactement ce que le remplissage a posé, sans
 * colonne supplémentaire en base. Une pharmacie réelle qui porterait par hasard
 * l'un de ces noms serait emportée par la purge — d'où des noms peu banals, et
 * l'aperçu affiché avant toute suppression.
 */
class RemplirDemo extends Command
{
    use ConfirmableTrait;

    protected $signature = 'piste:remplir-demo
                            {email : Adresse du compte existant à remplir}
                            {--purge : Retire les données de démonstration au lieu de les créer}
                            {--force : Passe la confirmation en production}';

    protected $description = 'Remplit un compte existant de pharmacies fictives (ou les retire avec --purge)';

    /**
     * Les douze pharmacies posées par cette commande, avec leurs coordonnées.
     * Sert AUSSI de liste de purge : un seul endroit à tenir à jour.
     *
     * @var array<string, array{zone: string, adresse: string, telephone: string, latitude: float|null, longitude: float|null}>
     */
    private const PHARMACIES = [
        'Pharmacie Sahel' => [
            'zone' => 'Mermoz', 'adresse' => 'Route de Ouakam, face au terrain, Mermoz',
            'telephone' => '33 825 44 12', 'latitude' => 14.716500, 'longitude' => -17.472300,
        ],
        'Pharmacie du Point E' => [
            'zone' => 'Point E', 'adresse' => 'Avenue Cheikh Anta Diop, Point E',
            'telephone' => '33 824 17 03', 'latitude' => 14.693200, 'longitude' => -17.462100,
        ],
        'Pharmacie des Almadies' => [
            'zone' => 'Almadies', 'adresse' => 'Route des Almadies, près du rond-point',
            'telephone' => '33 820 55 41', 'latitude' => 14.744800, 'longitude' => -17.516900,
        ],
        'Pharmacie Fann Hock' => [
            'zone' => 'Fann', 'adresse' => 'Rue de Fann Hock, Dakar',
            'telephone' => '33 821 62 30', 'latitude' => 14.671900, 'longitude' => -17.451200,
        ],
        'Pharmacie de Ouakam' => [
            'zone' => 'Ouakam', 'adresse' => 'Cité Avion, près du marché, Ouakam',
            'telephone' => '33 860 12 88', 'latitude' => null, 'longitude' => null,
        ],
        'Pharmacie Liberté 6' => [
            'zone' => 'Liberté 6', 'adresse' => 'Liberté 6 extension, en face de l\'école',
            'telephone' => '33 827 90 14', 'latitude' => 14.723400, 'longitude' => -17.451800,
        ],
        'Pharmacie du Plateau' => [
            'zone' => 'Plateau', 'adresse' => 'Rue Carnot, Plateau',
            'telephone' => '33 822 31 07', 'latitude' => 14.667100, 'longitude' => -17.430500,
        ],
        'Pharmacie Yoff Virage' => [
            'zone' => 'Yoff', 'adresse' => 'Route du Virage, Yoff',
            'telephone' => '33 868 24 55', 'latitude' => 14.752300, 'longitude' => -17.478600,
        ],
        'Pharmacie Sacré-Cœur 3' => [
            'zone' => 'Sacré-Cœur', 'adresse' => 'Sacré-Cœur 3, VDN',
            'telephone' => '33 825 77 60', 'latitude' => 14.712800, 'longitude' => -17.462900,
        ],
        'Pharmacie Cité Keur Gorgui' => [
            'zone' => 'Mermoz', 'adresse' => 'Cité Keur Gorgui, près de la mosquée',
            'telephone' => '33 869 41 22', 'latitude' => 14.709600, 'longitude' => -17.469400,
        ],
        'Pharmacie Grand Yoff' => [
            'zone' => 'Grand Yoff', 'adresse' => 'Avenue Cheikh Ahmadou Bamba, Grand Yoff',
            'telephone' => '33 827 05 39', 'latitude' => 14.738200, 'longitude' => -17.451100,
        ],
        'Pharmacie de Ngor' => [
            'zone' => 'Ngor', 'adresse' => 'Village de Ngor, près de la plage',
            'telephone' => '33 820 08 76', 'latitude' => 14.751000, 'longitude' => -17.512400,
        ],
    ];

    public function handle(): int
    {
        $utilisateur = User::where('email', $this->argument('email'))->first();

        if ($utilisateur === null) {
            $this->error("Aucun compte ne porte l'adresse « {$this->argument('email')} ».");
            $this->line('Cette commande ne crée jamais de compte : connectez-vous d\'abord à l\'application pour créer le vôtre.');

            return self::FAILURE;
        }

        // Demande confirmation en production (ConfirmableTrait), sauf --force.
        // Un lanceur de commandes sans terminal interactif (Laravel Cloud, Forge)
        // ne peut pas répondre : --force y est donc indispensable.
        if (! $this->confirmToProceed()) {
            return self::FAILURE;
        }

        return $this->option('purge')
            ? $this->purger($utilisateur)
            : $this->remplir($utilisateur);
    }

    /**
     * Retire les pharmacies de démonstration du compte, et avec elles (cascade en
     * base) leurs interlocuteurs, leur historique et leurs relances.
     */
    private function purger(User $utilisateur): int
    {
        $pharmacies = Contact::withTrashed()
            ->where('utilisateur_id', $utilisateur->id)
            ->whereIn('nom', array_keys(self::PHARMACIES))
            ->get();

        if ($pharmacies->isEmpty()) {
            $this->info('Rien à retirer : ce compte ne porte aucune pharmacie de démonstration.');

            return self::SUCCESS;
        }

        // On nomme ce qui va disparaître AVANT de le supprimer : la purge est
        // définitive (forceDelete), et un nom qui coïnciderait avec une vraie
        // pharmacie doit pouvoir être repéré ici.
        $this->warn("{$pharmacies->count()} pharmacie(s) vont être supprimées définitivement, avec leur historique :");
        $pharmacies->each(fn (Contact $p) => $this->line("  · {$p->nom}"));

        if (! $this->option('force') && ! $this->confirm('Confirmer la suppression ?', false)) {
            $this->info('Rien n\'a été supprimé.');

            return self::SUCCESS;
        }

        $pharmacies->each->forceDelete();

        $this->info("{$pharmacies->count()} pharmacie(s) de démonstration retirées.");

        return self::SUCCESS;
    }

    private function remplir(User $utilisateur): int
    {
        $dejaLa = Contact::where('utilisateur_id', $utilisateur->id)
            ->whereIn('nom', array_keys(self::PHARMACIES))
            ->count();

        if ($dejaLa > 0) {
            $this->error("Ce compte porte déjà {$dejaLa} pharmacie(s) de démonstration.");
            $this->line('Lancez d\'abord la commande avec --purge pour repartir d\'une base propre.');

            return self::FAILURE;
        }

        // Tout ou rien : un remplissage à moitié écrit serait pire que pas de
        // remplissage du tout, puisqu'il faudrait le démêler à la main.
        DB::transaction(function () use ($utilisateur) {
            $this->poserLesPharmacies($utilisateur);
        });

        $this->afficherLeResultat($utilisateur);

        return self::SUCCESS;
    }

    private function poserLesPharmacies(User $utilisateur): void
    {
        // --- MA JOURNÉE : les trois groupes de l'écran d'accueil -------------

        // En retard, déjà reportée trois fois → la carte affiche « reportée 3× ».
        $sahel = $this->pharmacie($utilisateur, 'Pharmacie Sahel', StatutContact::Interesse);
        $titulaire = $this->interlocuteur($sahel, 'Dr Aïssatou Ndour', 'Titulaire', '77 512 33 21');
        $echange = $this->visite($sahel, $utilisateur, 'Devis remis, elle compare avec son fournisseur actuel.', 12, $titulaire);
        $this->relance($sahel, $utilisateur, 'Rappeler pour le devis', today()->subDays(3), reports: 3, interaction: $echange);

        // Second retard, plus récent : la fin d'essai est une relance ordinaire.
        $fannHock = $this->pharmacie($utilisateur, 'Pharmacie Fann Hock', StatutContact::EnEssai);
        $essai = $this->visite($fannHock, $utilisateur, 'Plateforme installée, essai lancé.', 25, null, StatutContact::EnEssai);
        $this->relance($fannHock, $utilisateur, 'Fin d\'essai — faire le point', today()->subDay(), interaction: $essai);

        // Rendez-vous du jour, classés par heure.
        $pointE = $this->pharmacie($utilisateur, 'Pharmacie du Point E', StatutContact::Interesse);
        $this->interlocuteur($pointE, 'Moussa Sarr', 'Pharmacien adjoint', '77 640 18 52');
        $this->visite($pointE, $utilisateur, 'Très intéressée, veut voir le produit tourner.', 6);
        $this->relance($pointE, $utilisateur, 'Démo sur place', today(), heure: '11:00');

        $almadies = $this->pharmacie($utilisateur, 'Pharmacie des Almadies', StatutContact::EnEssai);
        $this->relance($almadies, $utilisateur, 'Signature du contrat', today(), heure: '15:30');

        // Rendez-vous dont l'heure est DÉJÀ PASSÉE : il reste un rendez-vous du
        // jour, il ne bascule pas en retard (Phase 5 §3.2).
        $ouakam = $this->pharmacie($utilisateur, 'Pharmacie de Ouakam', StatutContact::EnReflexion);
        $this->visite($ouakam, $utilisateur, 'Titulaire absente, repasser tôt le matin.', 9);
        $this->relance($ouakam, $utilisateur, 'Passer avant l\'ouverture', today(), heure: '07:30');

        // Rappel du jour, sans heure.
        $plateau = $this->pharmacie($utilisateur, 'Pharmacie du Plateau', StatutContact::Interesse);
        $this->relance($plateau, $utilisateur, 'Déposer la documentation', today());

        // --- HORS MA JOURNÉE : ce qui ne doit PAS y apparaître ---------------

        // Relance à venir : invisible sur Ma journée, visible sur la fiche.
        $keurGorgui = $this->pharmacie($utilisateur, 'Pharmacie Cité Keur Gorgui', StatutContact::Interesse);
        $this->relance($keurGorgui, $utilisateur, 'Repasser avec les échantillons', today()->addWeek());

        // Relance déjà faite : sortie des listes.
        $ngor = $this->pharmacie($utilisateur, 'Pharmacie de Ngor', StatutContact::Signe);
        $this->visite($ngor, $utilisateur, 'Contrat signé sur place.', 20, null, StatutContact::Signe);
        $this->relance($ngor, $utilisateur, 'Faire signer le contrat', today()->subWeeks(3), faite: true);

        // --- DE QUOI REMPLIR LA LISTE DES CONTACTS --------------------------

        // Jamais travaillées : statut « nouveau », aucun historique.
        $this->pharmacie($utilisateur, 'Pharmacie Liberté 6', StatutContact::Nouveau);
        $this->pharmacie($utilisateur, 'Pharmacie Grand Yoff', StatutContact::Nouveau);

        $yoff = $this->pharmacie($utilisateur, 'Pharmacie Yoff Virage', StatutContact::EnReflexion);
        $this->visite($yoff, $utilisateur, 'Le titulaire était absent, repasser un matin.', 40);

        $sacreCoeur = $this->pharmacie($utilisateur, 'Pharmacie Sacré-Cœur 3', StatutContact::PasInteresse);
        $this->visite($sacreCoeur, $utilisateur, 'Déjà équipée chez un concurrent, pas de besoin.', 55, null, StatutContact::PasInteresse);
    }

    /**
     * entreprise_id est repris du propriétaire par le modèle ; utilisateur_id est
     * affecté en code, jamais par assignation de masse.
     */
    private function pharmacie(User $utilisateur, string $nom, StatutContact $statut): Contact
    {
        $fiche = self::PHARMACIES[$nom];

        $contact = new Contact([
            'nom' => $nom,
            'statut' => $statut,
            'zone' => $fiche['zone'],
            'adresse' => $fiche['adresse'],
            'telephone' => $fiche['telephone'],
            'latitude' => $fiche['latitude'],
            'longitude' => $fiche['longitude'],
        ]);
        $contact->utilisateur_id = $utilisateur->id;
        $contact->save();

        return $contact;
    }

    private function interlocuteur(Contact $contact, string $nom, string $poste, string $telephone): Interlocuteur
    {
        return $contact->interlocuteurs()->create([
            'nom' => $nom,
            'poste' => $poste,
            'telephone' => $telephone,
        ]);
    }

    /**
     * Une ligne d'historique datée dans le passé. `created_at` est aligné sur la
     * date d'événement : une visite d'il y a un mois a été saisie il y a un mois,
     * elle est donc figée (délai de 48 h dépassé) comme elle le serait en vrai.
     */
    private function visite(
        Contact $contact,
        User $utilisateur,
        string $note,
        int $ilYAJours,
        ?Interlocuteur $interlocuteur = null,
        ?StatutContact $statutResultant = null,
    ): Interaction {
        $quand = now()->subDays($ilYAJours);

        $interaction = $contact->interactions()->make([
            'interlocuteur_id' => $interlocuteur?->id,
            'type' => TypeInteraction::Visite,
            'note' => $note,
            'statut_resultant' => $statutResultant,
            'date_evenement' => $quand,
        ]);
        $interaction->utilisateur_id = $utilisateur->id;
        $interaction->save();

        $interaction->forceFill(['created_at' => $quand])->saveQuietly();

        return $interaction;
    }

    /**
     * `utilisateur_id` (à qui la relance incombe) et `reports` sont hors
     * $fillable : affectés explicitement, comme partout ailleurs dans le code.
     */
    private function relance(
        Contact $contact,
        User $utilisateur,
        string $libelle,
        Carbon $echeance,
        ?string $heure = null,
        int $reports = 0,
        bool $faite = false,
        ?Interaction $interaction = null,
    ): Tache {
        $relance = $contact->taches()->make([
            'interaction_id' => $interaction?->id,
            'libelle' => $libelle,
            'echeance' => $echeance,
            'heure' => $heure,
            'fait_le' => $faite ? $echeance->copy()->setTime(16, 0) : null,
        ]);
        $relance->utilisateur_id = $utilisateur->id;
        $relance->reports = $reports;
        $relance->save();

        return $relance;
    }

    private function afficherLeResultat(User $utilisateur): void
    {
        // Requête console : aucun utilisateur connecté, le scope entreprise est
        // donc inerte — inutile de le retirer, et le retirer ferait remonter les
        // lignes supprimées.
        $relances = Tache::query()->ouvertes()->dues()
            ->where('utilisateur_id', $utilisateur->id)->get();

        $this->info('Compte rempli : '.$utilisateur->name.' ('.$utilisateur->email.')');
        $this->line('  · '.count(self::PHARMACIES).' pharmacies');
        $this->line('  · '.$relances->filter->estEnRetard()->count().' relance(s) en retard');
        $this->line('  · '.$relances->reject->estEnRetard()->filter->estRendezVous()->count().' rendez-vous du jour');
        $this->newLine();
        $this->line('Pour tout retirer : php artisan piste:remplir-demo '.$utilisateur->email.' --purge --force');
    }
}
