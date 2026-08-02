<?php

namespace App\Http\Controllers;

use App\Enums\StatutContact;
use App\Models\Contact;
use App\Models\Tache;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Le tableau de bord de l'équipe — l'écran d'ouverture du mode pilotage
 * (Phase 8 §2.1).
 *
 * =====================================================================
 *  CE QUE CET ÉCRAN N'EST PAS
 * =====================================================================
 *
 * PAS UNE COURBE. Des chiffres à l'instant où l'écran s'ouvre, jamais une
 * évolution dans le temps (§2.1, §8). L'analyse de conversion viendra dans une
 * phase à part, une fois qu'il y aura des données réelles à observer ; y glisser
 * un graphique maintenant, ce serait dessiner une tendance sur trois semaines de
 * démarrage.
 *
 * PAS VISIBLE PAR UN AGENT. Le classement par activité n'existe QUE pour le
 * responsable qui consulte son propre tableau de bord (§2.1, §8). Un agent
 * connecté ne voit ni l'activité de ses collègues, ni sa propre position dans un
 * classement — pas même la sienne, pas même anonymisée. La route entière est
 * derrière le middleware `responsable` : c'est un 403, pas un écran allégé.
 *
 * Tout est filtré sur l'entreprise du responsable connecté : par le global scope
 * pour Contact, Tache et Interaction ; EXPLICITEMENT pour User, qui n'en a pas
 * (voir l'en-tête du modèle).
 */
class TableauDeBordController extends Controller
{
    public function index(Request $request): View
    {
        $utilisateur = $request->user();
        $this->authorize('viewAny', User::class);

        $jours = (int) config('piste.fenetre_activite_jours', 30);
        $depuis = Carbon::now()->subDays($jours);

        $pipeline = $this->pipelineGlobal();

        return view('responsable.tableau-de-bord', [
            'pipeline' => $pipeline,
            'totalContacts' => $pipeline->sum(),
            'signes' => $pipeline[StatutContact::Signe->value] ?? 0,
            'enEssai' => $pipeline[StatutContact::EnEssai->value] ?? 0,
            'retardsEquipe' => $this->retardsDeLEquipe(),
            'agents' => $this->agentsClassesParActivite($utilisateur->entreprise_id, $depuis),
            'fenetreJours' => $jours,
        ]);
    }

    /**
     * Le nombre de fiches par statut, TOUS agents confondus (§2.1).
     *
     * Une seule requête agrégée, pas une par statut. Les statuts absents de la
     * base sont ramenés à zéro : le pipeline montre toujours les six barres, dans
     * l'ordre de l'enum. Un statut qui disparaîtrait de l'écran parce que
     * personne ne l'a encore utilisé ferait croire qu'il n'existe pas.
     *
     * @return Collection<string, int>
     */
    private function pipelineGlobal(): Collection
    {
        $comptes = Contact::query()
            ->selectRaw('statut, count(*) as total')
            ->groupBy('statut')
            ->pluck('total', 'statut');

        return collect(StatutContact::cases())
            ->mapWithKeys(fn (StatutContact $statut): array => [
                $statut->value => (int) ($comptes[$statut->value] ?? 0),
            ]);
    }

    /**
     * Les relances en retard de toute l'équipe.
     *
     * Le retard est CALCULÉ, jamais stocké (règle de la Phase 5) : ouverte et
     * échéance dépassée. Aucun `assigneesA` ici — c'est précisément le chiffre
     * d'équipe, celui qu'un agent ne voit pas.
     */
    private function retardsDeLEquipe(): int
    {
        return Tache::query()
            ->ouvertes()
            ->where('echeance', '<', today())
            ->count();
    }

    /**
     * Le résumé par agent, trié du plus actif au moins actif (§2.1).
     *
     * Trois chiffres par personne : fiches actives, relances en retard, et
     * comptes-rendus écrits sur la fenêtre glissante. Le troisième est celui qui
     * ordonne le classement — il mesure ce que l'agent a FAIT, là où le nombre de
     * fiches mesure surtout ce qu'on lui a donné.
     *
     * Trois sous-requêtes `withCount`, aucune requête par ligne : une équipe de
     * quinze commerciaux tient en une requête.
     *
     * Les comptes DÉSACTIVÉS sont écartés : le tableau de bord montre l'équipe
     * qui travaille aujourd'hui. Leur historique reste intact et attribué à eux
     * (§2.3), simplement il ne s'affiche plus ici.
     *
     * @return Collection<int, User>
     */
    private function agentsClassesParActivite(int $entrepriseId, Carbon $depuis): Collection
    {
        return User::query()
            ->deLEntreprise($entrepriseId)
            ->actifs()
            ->withCount([
                'contactsPossedes as contacts_actifs_count',

                'tachesAssignees as retards_count' => fn (Builder $query) => $query
                    ->whereNull('fait_le')
                    ->where('echeance', '<', today()),

                // `created_at` et non `date_evenement` : on mesure l'activité de
                // SAISIE sur la période, pas les événements qu'elle raconte. Une
                // visite d'il y a deux mois, notée hier, est du travail d'hier.
                'interactionsEcrites as activite_count' => fn (Builder $query) => $query
                    ->where('created_at', '>=', $depuis),
            ])
            ->orderByDesc('activite_count')
            ->orderBy('name')
            ->get();
    }
}
