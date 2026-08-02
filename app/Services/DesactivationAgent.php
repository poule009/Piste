<?php

namespace App\Services;

use App\Exceptions\DesactivationIncomplete;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * =====================================================================
 *  DÉSACTIVER UN AGENT — RÉASSIGNATION DANS LE MÊME GESTE (Phase 8 §2.3)
 * =====================================================================
 *
 * Le §2.3 pose une règle qui ne souffre aucune exception : AUCUN contact ne doit
 * rester sans propriétaire actif. Désactiver d'abord et réassigner ensuite, ce
 * serait ouvrir une fenêtre — même d'une seconde, même en cas d'erreur au milieu
 * — pendant laquelle des fiches n'appartiennent plus à personne qui puisse se
 * connecter. Elles ne s'afficheraient dans la liste de personne.
 *
 * D'où ce service : la réassignation et la désactivation sont UNE transaction,
 * et la seconde n'existe pas sans la première quand il reste des fiches.
 *
 * Deux formes de répartition, comme le §2.3 les autorise :
 *   - un destinataire unique pour tout le lot (le cas courant) ;
 *   - un destinataire par fiche (le responsable rééquilibre).
 * Les deux se ramènent au même tableau `contact_id => utilisateur_id`.
 *
 * CE QUI N'EST PAS TRANSFÉRÉ, délibérément (§2.3, §8) : les modèles d'email
 * personnels de l'agent. Ils sont liés à lui, pas aux contacts ; ils deviennent
 * simplement inaccessibles avec son compte. Aucune action n'est requise dessus,
 * et surtout aucune ne doit être ajoutée ici.
 * =====================================================================
 */
class DesactivationAgent
{
    public function __construct(
        private readonly Reassignation $reassignation,
    ) {}

    /**
     * Les fiches VIVANTES dont l'agent est propriétaire — celles qui exigent un
     * destinataire avant la désactivation.
     *
     * Les fiches supprimées sont volontairement hors du compte : elles n'ont pas
     * de travail en cours et restent restaurables plus tard, avec choix du
     * destinataire à ce moment-là (§2.5). Exiger de les replacer maintenant
     * ferait réapparaître, dans la liste d'un collègue, des fiches que quelqu'un
     * avait décidé de retirer.
     *
     * @return Collection<int, Contact>
     */
    public function contactsARepartir(User $agent): Collection
    {
        return Contact::query()
            ->where('utilisateur_id', $agent->id)
            ->orderBy('nom')
            ->get();
    }

    /**
     * Désactive l'agent, après avoir replacé toutes ses fiches actives.
     *
     * @param  array<int|string, int|string>  $destinataireParContact  contact_id => utilisateur_id
     *
     * @throws DesactivationIncomplete si une fiche active reste sans destinataire
     */
    public function desactiver(User $agent, array $destinataireParContact = []): void
    {
        $contacts = $this->contactsARepartir($agent);

        // Le cas simple du §2.3 : aucune fiche active, la désactivation se fait
        // directement, sans étape intermédiaire.
        if ($contacts->isEmpty()) {
            $this->marquerDesactive($agent);

            return;
        }

        $destinataires = $this->resoudreLesDestinataires($agent, $destinataireParContact);

        $nonCouverts = $contacts->reject(
            fn (Contact $contact): bool => isset($destinataires[$contact->id])
        );

        if ($nonCouverts->isNotEmpty()) {
            throw new DesactivationIncomplete($nonCouverts->values());
        }

        DB::transaction(function () use ($contacts, $destinataires, $agent): void {
            // Groupé par destinataire : un lot par personne plutôt qu'un appel
            // par fiche. Tous les contacts d'un lot partagent le même
            // destinataire — c'est ce sur quoi le groupement porte.
            $contacts
                ->groupBy(fn (Contact $contact): int => $destinataires[$contact->id]->id)
                ->each(function (Collection $lot) use ($destinataires): void {
                    $this->reassignation->unLot($lot, $destinataires[$lot->first()->id]);
                });

            $this->marquerDesactive($agent);
        });
    }

    /**
     * Change les identifiants reçus en utilisateurs VÉRIFIÉS : même entreprise
     * que l'agent, encore actifs, et jamais l'agent qu'on désactive.
     *
     * Ce dernier point n'est pas théorique : « réassigner à lui-même » satisferait
     * la condition de couverture et laisserait les fiches chez un compte fermé.
     *
     * @param  array<int|string, int|string>  $destinataireParContact
     * @return array<int, User> contact_id => destinataire
     */
    private function resoudreLesDestinataires(User $agent, array $destinataireParContact): array
    {
        $identifiants = collect($destinataireParContact)->map(fn ($id): int => (int) $id);

        $valides = User::query()
            ->deLEntreprise($agent->entreprise_id)
            ->actifs()
            ->whereKeyNot($agent->id)
            ->whereKey($identifiants->unique()->values())
            ->get()
            ->keyBy('id');

        return $identifiants
            ->filter(fn (int $userId): bool => $valides->has($userId))
            ->mapWithKeys(fn (int $userId, $contactId): array => [
                (int) $contactId => $valides[$userId],
            ])
            ->all();
    }

    /**
     * Ferme le compte. Idempotent : redésactiver un compte déjà fermé ne
     * réécrit pas sa date, qui dit depuis quand il l'est.
     */
    private function marquerDesactive(User $agent): void
    {
        if ($agent->estDesactive()) {
            return;
        }

        if ($agent->estResponsable()) {
            throw new RuntimeException(
                'Désactivation refusée : un responsable ne se désactive pas depuis cet écran.'
            );
        }

        $agent->desactive_le = now();
        $agent->save();
    }
}
