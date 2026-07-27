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
 * Les pharmacies portent des noms fixes, listés dans PHARMACIES : c'est ce qui
 * permet à --purge de retrouver exactement ce que --fill a posé, sans colonne
 * supplémentaire en base. Une pharmacie réelle qui porterait par hasard l'un de
 * ces noms serait emportée par la purge — d'où des noms peu banals, et l'aperçu
 * affiché avant toute suppression.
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
     * Les pharmacies posées par cette commande. Sert AUSSI de liste de purge :
     * un seul endroit à tenir à jour.
     *
     * @var array<string, string> nom => zone
     */
    private const PHARMACIES = [
        'Pharmacie Sahel' => 'Mermoz',
        'Pharmacie du Point E' => 'Point E',
        'Pharmacie des Almadies' => 'Almadies',
        'Pharmacie Fann Hock' => 'Fann',
        'Pharmacie de Ouakam' => 'Ouakam',
        'Pharmacie Liberté 6' => 'Liberté 6',
        'Pharmacie du Plateau' => 'Plateau',
        'Pharmacie Yoff Virage' => 'Yoff',
        'Pharmacie Sacré-Cœur 3' => 'Sacré-Cœur',
        'Pharmacie Cité Keur Gorgui' => 'Mermoz',
        'Pharmacie Grand Yoff' => 'Grand Yoff',
        'Pharmacie de Ngor' => 'Ngor',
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
        $titulaire = Interlocuteur::factory()->for($sahel, 'contact')->create([
            'nom' => 'Dr Aïssatou Ndour', 'poste' => 'Titulaire', 'telephone' => '77 512 33 21',
        ]);
        $echange = $this->visite($sahel, $utilisateur, 'Devis remis, elle compare avec son fournisseur actuel.', 12, $titulaire);
        Tache::factory()->for($sahel, 'contact')->enRetard()->reportee(3)->create([
            'utilisateur_id' => $utilisateur->id,
            'interaction_id' => $echange->id,
            'libelle' => 'Rappeler pour le devis',
        ]);

        // Second retard, plus récent.
        $fannHock = $this->pharmacie($utilisateur, 'Pharmacie Fann Hock', StatutContact::EnEssai);
        $essai = $this->visite($fannHock, $utilisateur, 'Plateforme installée, essai lancé.', 25, null, StatutContact::EnEssai);
        Tache::factory()->for($fannHock, 'contact')->create([
            'utilisateur_id' => $utilisateur->id,
            'interaction_id' => $essai->id,
            'libelle' => 'Fin d\'essai — faire le point',
            'echeance' => today()->subDay(),
        ]);

        // Rendez-vous du jour, classés par heure.
        $pointE = $this->pharmacie($utilisateur, 'Pharmacie du Point E', StatutContact::Interesse);
        $this->visite($pointE, $utilisateur, 'Très intéressée, veut voir le produit tourner.', 6);
        Tache::factory()->for($pointE, 'contact')->aujourdhui()->rendezVous('11:00')->create([
            'utilisateur_id' => $utilisateur->id,
            'libelle' => 'Démo sur place',
        ]);

        $almadies = $this->pharmacie($utilisateur, 'Pharmacie des Almadies', StatutContact::EnEssai);
        Tache::factory()->for($almadies, 'contact')->aujourdhui()->rendezVous('15:30')->create([
            'utilisateur_id' => $utilisateur->id,
            'libelle' => 'Signature du contrat',
        ]);

        // Rendez-vous dont l'heure est DÉJÀ PASSÉE : il reste un rendez-vous du
        // jour, il ne bascule pas en retard (Phase 5 §3.2).
        $ouakam = $this->pharmacie($utilisateur, 'Pharmacie de Ouakam', StatutContact::EnReflexion);
        Tache::factory()->for($ouakam, 'contact')->aujourdhui()->rendezVous('07:30')->create([
            'utilisateur_id' => $utilisateur->id,
            'libelle' => 'Passer avant l\'ouverture',
        ]);

        // Rappel du jour, sans heure.
        $plateau = $this->pharmacie($utilisateur, 'Pharmacie du Plateau', StatutContact::Interesse);
        Tache::factory()->for($plateau, 'contact')->aujourdhui()->create([
            'utilisateur_id' => $utilisateur->id,
            'libelle' => 'Déposer la documentation',
        ]);

        // --- HORS MA JOURNÉE : ce qui ne doit PAS y apparaître ---------------

        // Relance à venir : invisible sur Ma journée, visible sur la fiche.
        $keurGorgui = $this->pharmacie($utilisateur, 'Pharmacie Cité Keur Gorgui', StatutContact::Interesse);
        Tache::factory()->for($keurGorgui, 'contact')->aVenir()->create([
            'utilisateur_id' => $utilisateur->id,
            'libelle' => 'Repasser avec les échantillons',
        ]);

        // Relance déjà faite : sortie des listes.
        $ngor = $this->pharmacie($utilisateur, 'Pharmacie de Ngor', StatutContact::Signe);
        $this->visite($ngor, $utilisateur, 'Contrat signé sur place.', 20, null, StatutContact::Signe);
        Tache::factory()->for($ngor, 'contact')->faite()->create([
            'utilisateur_id' => $utilisateur->id,
            'libelle' => 'Faire signer le contrat',
            'echeance' => today()->subWeeks(3),
        ]);

        // --- DE QUOI REMPLIR LA LISTE DES CONTACTS --------------------------

        // Jamais travaillée : statut « nouveau », aucun historique.
        $this->pharmacie($utilisateur, 'Pharmacie Liberté 6', StatutContact::Nouveau);
        $this->pharmacie($utilisateur, 'Pharmacie Grand Yoff', StatutContact::Nouveau);

        $yoff = $this->pharmacie($utilisateur, 'Pharmacie Yoff Virage', StatutContact::EnReflexion);
        $this->visite($yoff, $utilisateur, 'Le titulaire était absent, repasser un matin.', 40);

        $sacreCoeur = $this->pharmacie($utilisateur, 'Pharmacie Sacré-Cœur 3', StatutContact::PasInteresse);
        $this->visite($sacreCoeur, $utilisateur, 'Déjà équipée chez un concurrent, pas de besoin.', 55, null, StatutContact::PasInteresse);
    }

    private function pharmacie(User $utilisateur, string $nom, StatutContact $statut): Contact
    {
        return Contact::factory()->for($utilisateur, 'utilisateur')->create([
            'nom' => $nom,
            'zone' => self::PHARMACIES[$nom],
            'statut' => $statut,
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

        $interaction = Interaction::factory()->for($contact, 'contact')
            ->type(TypeInteraction::Visite)
            ->create([
                'utilisateur_id' => $utilisateur->id,
                'interlocuteur_id' => $interlocuteur?->id,
                'note' => $note,
                'statut_resultant' => $statutResultant,
                'date_evenement' => $quand,
            ]);

        $interaction->forceFill(['created_at' => $quand])->saveQuietly();

        return $interaction;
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
        $this->line('  · '.$relances->filter->estRendezVous()->count().' rendez-vous du jour');
        $this->newLine();
        $this->line('Pour tout retirer : php artisan piste:remplir-demo '.$utilisateur->email.' --purge');
    }
}
