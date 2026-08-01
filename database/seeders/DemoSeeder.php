<?php

namespace Database\Seeders;

use App\Enums\ModeTravail;
use App\Enums\RoleUtilisateur;
use App\Enums\StatutContact;
use App\Enums\TypeInteraction;
use App\Models\Contact;
use App\Models\EmailEnvoye;
use App\Models\Entreprise;
use App\Models\Interaction;
use App\Models\Interlocuteur;
use App\Models\ModeleEmail;
use App\Models\Tache;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Jeu de démonstration complet (voir brief §8).
 *
 * Deux entreprises étanches, afin que l'isolation multi-tenant soit vérifiable à
 * l'œil et pas seulement par un test. Tous les cas limites de la §8 sont présents
 * en base après exécution — chacun est balisé par un commentaire.
 *
 * Aucun utilisateur n'est connecté pendant le seed : entreprise_id est donc
 * repris des parents par les modèles (contact ← propriétaire, enfants ← contact).
 * Les dates d'événement sont échelonnées et DISTINCTES des dates de création,
 * pour que le tri du fil soit réellement testé.
 *
 * Mot de passe commun (démo uniquement) : « password ».
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->creerBimoTech();
        $this->creerTerangaDistribution();
        $this->vieillirLaSaisieDesLignesHistoriques();
    }

    /**
     * Aligne la date de SAISIE (created_at) des interactions anciennes sur leur
     * date d'événement (Phase 4, §3.10). Un compte-rendu se saisit sur place, le
     * jour de l'échange : une visite d'il y a trois mois a donc été saisie il y a
     * trois mois, et se trouve figée (délai de 48 h dépassé). Sans ce recalage,
     * toutes les lignes du seed porteraient created_at = maintenant et seraient
     * indûment « modifiables ». Les lignes de moins de 48 h restent modifiables.
     *
     * withoutGlobalScopes : aucun utilisateur n'est authentifié pendant le seed,
     * le scope entreprise filtrerait sur une valeur nulle.
     */
    private function vieillirLaSaisieDesLignesHistoriques(): void
    {
        Interaction::withoutGlobalScopes()
            ->where('date_evenement', '<', now()->subHours(48))
            ->update(['created_at' => DB::raw('date_evenement')]);
    }

    /**
     * Entreprise 1 — BIMO-tech : un responsable qui prospecte, un agent terrain,
     * une commerciale exclusivement téléphone, et une quinzaine de pharmacies de
     * Dakar couvrant tous les cas de la §8.
     */
    private function creerBimoTech(): void
    {
        $entreprise = Entreprise::factory()->create([
            'nom' => 'BIMO-tech',
            'email' => 'contact@bimo-tech.sn',
            // Explicite, même si c'est le défaut de la factory : le vocabulaire
            // est ce que la démo doit montrer en premier (Phase 11).
            'nom_cible_singulier' => 'pharmacie',
            'nom_cible_pluriel' => 'pharmacies',
        ]);

        $resp = $this->creerUtilisateur($entreprise, 'Malick Sow', 'malick@bimo-tech.sn', RoleUtilisateur::Responsable, ModeTravail::Mixte);
        $terrain = $this->creerUtilisateur($entreprise, 'Kóli Diagne', 'koli@bimo-tech.sn', RoleUtilisateur::Agent, ModeTravail::Terrain);
        $tel = $this->creerUtilisateur($entreprise, 'Awa Fall', 'awa@bimo-tech.sn', RoleUtilisateur::Agent, ModeTravail::Telephone);

        // Chaque commercial rédige ses modèles d'email personnels (§5.5).
        ModeleEmail::factory()->for($resp, 'utilisateur')->create(['nom' => 'Présentation BIMO']);
        ModeleEmail::factory()->for($tel, 'utilisateur')->create(['nom' => 'Suite à notre appel']);
        // Un modèle d'entreprise, imposé à tous (utilisateur_id nul).
        ModeleEmail::factory()->dEntreprise($entreprise)->create([
            'nom' => 'Signature officielle',
            'sujet' => 'BIMO-tech — {{etablissement}}',
        ]);

        // === CAS RICHE : six mois d'historique + 3 interlocuteurs + email + relance en retard ===
        $mermoz = Contact::factory()->for($resp, 'utilisateur')->create([
            'nom' => 'Pharmacie Mermoz',      // Nom réutilisé par Teranga (test d'étanchéité, §8)
            'statut' => StatutContact::Interesse,
            'zone' => 'Mermoz',
            'adresse' => 'Route de Ouakam, en face du terrain, Mermoz',
            'telephone' => '33 825 44 12',
            'latitude' => 14.716500,
            'longitude' => -17.472300,
        ]);

        // Trois interlocuteurs de postes différents (§8).
        $titulaire = Interlocuteur::factory()->for($mermoz, 'contact')->create(['nom' => 'Dr Aïssatou Ndour', 'poste' => 'Titulaire', 'telephone' => '77 512 33 21']);
        Interlocuteur::factory()->for($mermoz, 'contact')->create(['nom' => 'Moussa Sarr', 'poste' => 'Pharmacien adjoint']);
        Interlocuteur::factory()->for($mermoz, 'contact')->create(['nom' => 'Bineta Gueye', 'poste' => 'Préparatrice']);

        // Six mois d'historique mêlant visite, appel, email et changement de
        // statut isolé. date_evenement échelonnée dans le passé, ≠ created_at.
        Interaction::factory()->for($mermoz, 'contact')->create([
            'utilisateur_id' => $resp->id, 'type' => TypeInteraction::Visite,
            'interlocuteur_id' => $titulaire->id,
            'note' => 'Premier contact, présentation de la gamme.',
            'statut_resultant' => StatutContact::EnReflexion,   // Visite AVEC changement : une seule ligne (§3.4)
            'date_evenement' => now()->subMonths(6),
        ]);
        Interaction::factory()->for($mermoz, 'contact')->create([
            'utilisateur_id' => $resp->id, 'type' => TypeInteraction::Appel,
            'interlocuteur_id' => $titulaire->id,
            'note' => 'Relance téléphonique, demande une doc.',
            'date_evenement' => now()->subMonths(4),
        ]);
        $interEmail = Interaction::factory()->for($mermoz, 'contact')->create([
            'utilisateur_id' => $resp->id, 'type' => TypeInteraction::Email,
            'interlocuteur_id' => $titulaire->id,
            'note' => 'Envoi de la proposition commerciale.',
            'date_evenement' => now()->subMonths(3),
        ]);
        Interaction::factory()->for($mermoz, 'contact')->create([
            'utilisateur_id' => $resp->id, 'type' => TypeInteraction::ChangementStatut,
            'note' => '',                                       // Ligne système : note vide
            'statut_resultant' => StatutContact::Interesse,     // Changement de statut SEUL (§3.4)
            'date_evenement' => now()->subMonths(1),
        ]);

        // Email ENVOYÉ (§8), rattaché à la ligne email du journal.
        EmailEnvoye::factory()->for($mermoz, 'contact')->envoye()->create([
            'utilisateur_id' => $resp->id,
            'interaction_id' => $interEmail->id,
            'interlocuteur_id' => $titulaire->id,
            'destinataire_email' => 'titulaire@pharmacie-mermoz.sn',
            'sujet' => 'Proposition pour Pharmacie Mermoz',
            'corps' => "Bonjour Dr Ndour,\n\nComme convenu, voici notre proposition.\n\nMalick Sow, BIMO-tech.",
        ]);

        // Relance EN RETARD (§8), déclenchée par une interaction. Déjà reportée
        // trois fois (Phase 5 §3.3) : la carte affiche « reportée 3× ».
        Tache::factory()->for($mermoz, 'contact')->enRetard()->reportee(3)->create([
            'utilisateur_id' => $resp->id,
            'interaction_id' => $interEmail->id,
            'libelle' => 'Relancer sur la proposition',
        ]);

        // === Contact SIGNÉ, avec une relance DÉJÀ FAITE (doit sortir des listes, §8) ===
        $pointE = Contact::factory()->for($terrain, 'utilisateur')->create([
            'nom' => 'Pharmacie du Point E', 'statut' => StatutContact::Signe, 'zone' => 'Point E',
        ]);
        Interaction::factory()->for($pointE, 'contact')->type(TypeInteraction::Visite)->create([
            'utilisateur_id' => $terrain->id, 'statut_resultant' => StatutContact::Signe,
            'note' => 'Contrat signé sur place.', 'date_evenement' => now()->subWeeks(2),
        ]);
        Tache::factory()->for($pointE, 'contact')->faite()->create([
            'utilisateur_id' => $terrain->id, 'libelle' => 'Faire signer le contrat',
            'echeance' => today()->subWeeks(2),
        ]);

        // === Contact SANS COORDONNÉES, créé au téléphone (§8) : appel sans interlocuteur + relance DUE AUJOURD'HUI ===
        $ouakam = Contact::factory()->for($tel, 'utilisateur')->sansCoordonnees()->create([
            'nom' => 'Pharmacie de Ouakam', 'statut' => StatutContact::EnReflexion, 'zone' => 'Ouakam',
            'adresse' => 'Cité Avion, près du marché, Ouakam', // Retrouvable sans GPS
        ]);
        Interaction::factory()->for($ouakam, 'contact')->sansInterlocuteur()->type(TypeInteraction::Appel)->create([
            'utilisateur_id' => $tel->id,
            'note' => 'Titulaire absente, rappeler la semaine prochaine.', // L'appel où la personne était absente (§8)
            'date_evenement' => now()->subDays(6),
        ]);
        Tache::factory()->for($ouakam, 'contact')->aujourdhui()->create([
            'utilisateur_id' => $tel->id, 'libelle' => 'Rappeler la titulaire',
        ]);

        // === Contact JAMAIS TRAVAILLÉ (§8) : aucune interaction, statut Nouveau ===
        Contact::factory()->for($terrain, 'utilisateur')->create([
            'nom' => 'Pharmacie Liberté 6', 'statut' => StatutContact::Nouveau, 'zone' => 'Liberté 6',
        ]);

        // === Contact PAS INTÉRESSÉ : email en ÉCHEC avec sa raison (§8) ===
        $sacreCoeur = Contact::factory()->for($tel, 'utilisateur')->create([
            'nom' => 'Pharmacie Sacré-Cœur', 'statut' => StatutContact::PasInteresse, 'zone' => 'Sacré-Cœur',
        ]);
        $interEmailEchoue = Interaction::factory()->for($sacreCoeur, 'contact')->type(TypeInteraction::Email)->create([
            'utilisateur_id' => $tel->id, 'note' => 'Tentative de relance par email.',
            'date_evenement' => now()->subDays(20),
        ]);
        EmailEnvoye::factory()->for($sacreCoeur, 'contact')->echoue('Adresse email inexistante (550)')->create([
            'utilisateur_id' => $tel->id, 'interaction_id' => $interEmailEchoue->id,
            'destinataire_email' => 'contact@sacrecoeur-pharma.sn', 'sujet' => 'Notre proposition',
            'corps' => 'Bonjour, suite à notre échange...',
        ]);

        // === Contact INTÉRESSÉ avec une relance À VENIR (§8) ===
        $almadies = Contact::factory()->for($resp, 'utilisateur')->create([
            'nom' => 'Pharmacie des Almadies', 'statut' => StatutContact::Interesse, 'zone' => 'Almadies',
        ]);
        Interaction::factory()->for($almadies, 'contact')->type(TypeInteraction::Visite)->create([
            'utilisateur_id' => $resp->id, 'note' => 'Très intéressée, à recontacter.',
            'date_evenement' => now()->subDays(3),
        ]);
        Tache::factory()->for($almadies, 'contact')->aVenir()->create([
            'utilisateur_id' => $resp->id, 'libelle' => 'Repasser avec les échantillons',
        ]);

        // === Contact EN ESSAI (Phase 4, §3.2) : produit installé, relance « Fin d'essai » à venir ===
        $ngor = Contact::factory()->for($terrain, 'utilisateur')->create([
            'nom' => 'Pharmacie de Ngor', 'statut' => StatutContact::EnEssai, 'zone' => 'Ngor',
        ]);
        $essai = Interaction::factory()->for($ngor, 'contact')->type(TypeInteraction::Visite)->create([
            'utilisateur_id' => $terrain->id,
            'note' => 'Plateforme installée sur place, période d\'essai lancée.',
            'statut_resultant' => StatutContact::EnEssai,          // Visite AVEC passage en essai : une seule ligne (§3.4)
            'date_evenement' => now()->subDays(4),
        ]);
        // La fin d'essai est une relance ORDINAIRE, à une date : aucun compteur de
        // jours n'est stocké (§3.3).
        Tache::factory()->for($ngor, 'contact')->create([
            'utilisateur_id' => $terrain->id,
            'interaction_id' => $essai->id,
            'libelle' => 'Fin d\'essai — faire le point',
            'echeance' => today()->addWeeks(3),
        ]);

        // === DOUBLON VOLONTAIRE entre deux agents de la même entreprise (§8, prépare la Phase 3) ===
        Contact::factory()->for($terrain, 'utilisateur')->create([
            'nom' => 'Pharmacie de Fann', 'statut' => StatutContact::Nouveau, 'zone' => 'Fann',
        ]);
        Contact::factory()->for($tel, 'utilisateur')->create([
            'nom' => 'Pharmacie de Fann', 'statut' => StatutContact::EnReflexion, 'zone' => 'Fann',
        ]);

        // === Contact SUPPRIMÉ de façon réversible (§8) : doit sortir des listes ET des comptages ===
        $grandDakar = Contact::factory()->for($tel, 'utilisateur')->create([
            'nom' => 'Pharmacie Grand Dakar', 'statut' => StatutContact::EnReflexion, 'zone' => 'Grand Dakar',
        ]);
        Interaction::factory()->for($grandDakar, 'contact')->type(TypeInteraction::Appel)->create([
            'utilisateur_id' => $tel->id, 'note' => 'Officine fermée pour travaux.',
            'date_evenement' => now()->subDays(10),
        ]);
        $grandDakar->delete(); // Soft delete : masque aussi son interaction en cascade

        // === Quelques pharmacies supplémentaires pour atteindre une quinzaine ===
        Contact::factory()->for($terrain, 'utilisateur')->create(['nom' => 'Pharmacie Fann Résidence', 'statut' => StatutContact::Nouveau, 'zone' => 'Fann']);
        $plateau = Contact::factory()->for($resp, 'utilisateur')->create(['nom' => 'Pharmacie du Plateau', 'statut' => StatutContact::EnReflexion, 'zone' => 'Plateau']);
        Contact::factory()->for($tel, 'utilisateur')->create(['nom' => 'Pharmacie de la Corniche', 'statut' => StatutContact::Nouveau, 'zone' => 'Fann']);
        Contact::factory()->for($terrain, 'utilisateur')->create(['nom' => 'Pharmacie Yoff', 'statut' => StatutContact::Interesse, 'zone' => 'Yoff']);
        $keurGorgui = Contact::factory()->for($resp, 'utilisateur')->create(['nom' => 'Pharmacie Cité Keur Gorgui', 'statut' => StatutContact::Signe, 'zone' => 'Mermoz']);

        // === MA JOURNÉE DU RESPONSABLE (Phase 5) ===
        // Sans ces lignes, aucun jeu de démonstration ne peuplerait le groupe
        // « Rendez-vous » : jusqu'ici aucune relance ne portait d'heure. Malick
        // ouvre donc une journée qui montre les TROIS groupes de l'écran.
        //
        // Rendez-vous = échéance du jour AVEC heure, classés par heure croissante.
        Tache::factory()->for($plateau, 'contact')->aujourdhui()->rendezVous('11:00')->create([
            'utilisateur_id' => $resp->id,
            'libelle' => 'Démo sur place',
        ]);
        Tache::factory()->for($keurGorgui, 'contact')->aujourdhui()->rendezVous('15:30')->create([
            'utilisateur_id' => $resp->id,
            'libelle' => 'Signature du contrat',
        ]);

        // Rappel = échéance du jour SANS heure, rattaché à la journée.
        $sahel = Contact::factory()->for($resp, 'utilisateur')->create([
            'nom' => 'Pharmacie Sahel', 'statut' => StatutContact::Interesse, 'zone' => 'Mermoz',
        ]);
        Tache::factory()->for($sahel, 'contact')->aujourdhui()->create([
            'utilisateur_id' => $resp->id,
            'libelle' => 'Déposer la documentation',
        ]);

        // Rendez-vous du jour dont l'HEURE EST DÉJÀ PASSÉE : il reste dans les
        // rendez-vous, il ne bascule pas en retard (§3.2). Cas limite invisible
        // autrement, et le plus facile à casser par mégarde.
        Tache::factory()->for($ouakam, 'contact')->aujourdhui()->rendezVous('07:30')->create([
            'utilisateur_id' => $tel->id,
            'libelle' => 'Passer avant l\'ouverture',
        ]);
    }

    /**
     * Entreprise 2 — Teranga Distribution : deux utilisateurs, quelques contacts,
     * dont une pharmacie du MÊME NOM qu'une pharmacie de BIMO-tech, pour vérifier
     * que les deux entreprises ne se voient pas (§8).
     */
    private function creerTerangaDistribution(): void
    {
        $entreprise = Entreprise::factory()->create([
            'nom' => 'Teranga Distribution',
            'email' => 'contact@teranga.sn',
        ]);

        $resp = $this->creerUtilisateur($entreprise, 'Fatou Ndiaye', 'fatou@teranga.sn', RoleUtilisateur::Responsable, ModeTravail::Mixte);
        $agent = $this->creerUtilisateur($entreprise, 'Ibrahima Ba', 'ibrahima@teranga.sn', RoleUtilisateur::Agent, ModeTravail::Terrain);

        // MÊME NOM qu'une pharmacie de BIMO-tech : les deux entreprises ne doivent
        // jamais se croiser.
        $mermoz = Contact::factory()->for($resp, 'utilisateur')->create([
            'nom' => 'Pharmacie Mermoz', 'statut' => StatutContact::Interesse, 'zone' => 'Mermoz',
        ]);
        Interaction::factory()->for($mermoz, 'contact')->type(TypeInteraction::Visite)->create([
            'utilisateur_id' => $resp->id, 'note' => 'Prospection Teranga.', 'date_evenement' => now()->subDays(5),
        ]);

        Contact::factory()->for($agent, 'utilisateur')->create([
            'nom' => 'Pharmacie Keur Massar', 'statut' => StatutContact::Nouveau, 'zone' => 'Keur Massar',
        ]);
        Contact::factory()->for($agent, 'utilisateur')->create([
            'nom' => 'Pharmacie Rufisque Centre', 'statut' => StatutContact::EnReflexion, 'zone' => 'Rufisque',
        ]);
    }

    private function creerUtilisateur(Entreprise $entreprise, string $nom, string $email, RoleUtilisateur $role, ModeTravail $mode): User
    {
        $factory = User::factory()->for($entreprise);

        if ($role->estResponsable()) {
            $factory = $factory->responsable();
        }

        return $factory->create([
            'name' => $nom,
            'email' => $email,
            'mode_travail' => $mode,
            'password' => Hash::make('password'),
        ]);
    }
}
