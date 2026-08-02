<?php

namespace App\Models;

use App\Models\Concerns\AppartientAEntreprise;
use App\Models\Concerns\ReprendEntrepriseDuContact;
use Database\Factories\TacheFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Une relance, toujours rattachée à un contact (voir brief §5.4).
 *
 * Le seul état est `fait_le` : vide = ouverte, rempli = faite. Pas de machine à
 * états. Le retard est CALCULÉ (échéance dépassée et tâche ouverte), jamais
 * stocké (§3.1) : voir les scopes ouvertes()/dues().
 *
 * Phase 5 — l'heure est FACULTATIVE et vit à part de la date (§3.2) :
 *   - sans heure  → un rappel, rattaché à la journée ;
 *   - avec heure  → un rendez-vous, affiché et trié par heure.
 * Le retard se calcule sur la DATE SEULE : une relance d'aujourd'hui dont
 * l'heure est déjà passée n'est PAS en retard, elle reste un rendez-vous du
 * jour. On ne bascule en retard qu'au changement de jour.
 *
 * SoftDeletes pour suivre la suppression réversible du contact ; la suppression
 * individuelle est définitive (forceDelete).
 *
 * @property-read Carbon $echeance
 * @property-read Carbon|null $fait_le
 * @property-read string|null $heure Format 'HH:MM:SS'
 * @property-read int $reports
 */
class Tache extends Model
{
    /** @use HasFactory<TacheFactory> */
    use AppartientAEntreprise;

    use HasFactory;
    use ReprendEntrepriseDuContact;
    use SoftDeletes;

    protected $table = 'taches';

    /**
     * utilisateur_id (à qui la relance incombe) est affecté explicitement en
     * code : par défaut le propriétaire du contact, ou l'agent choisi par le
     * responsable lors d'une réassignation validée — jamais par assignation de
     * masse.
     *
     * `reports` n'y figure pas non plus : c'est un compteur DÉRIVÉ du geste de
     * report (voir reporter()), qu'un champ caché de formulaire ne doit pas
     * pouvoir fixer.
     *
     * @var list<string>
     */
    protected $fillable = [
        'contact_id',
        'interaction_id',
        'libelle',
        'echeance',
        'heure',
        'fait_le',
    ];

    /**
     * Miroir du défaut de la colonne : une relance neuve n'a jamais été reportée.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'reports' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'echeance' => 'date',   // Sans heure — l'heure est une colonne à part
            'fait_le' => 'datetime',
            'reports' => 'integer',
        ];
    }

    /**
     * L'heure est stockée en TIME et manipulée comme une chaîne 'HH:MM:SS'.
     *
     * Volontairement PAS castée en datetime : un cast date accolerait une date
     * (celle du jour, ou 1970) à une heure qui n'en a pas, et le premier
     * `format('d/m')` dessus mentirait. Le mutateur normalise ce que le
     * formulaire envoie ('14:30', '14:30:00', un Carbon) vers une seule forme.
     */
    protected function heure(): Attribute
    {
        return Attribute::make(
            set: fn (mixed $valeur): ?string => blank($valeur)
                ? null
                : Carbon::parse($valeur)->format('H:i:s'),
        );
    }

    /**
     * Tâches ouvertes (non faites).
     */
    public function scopeOuvertes(Builder $query): Builder
    {
        return $query->whereNull('fait_le');
    }

    /**
     * Tâches dont l'échéance est atteinte — échues ou dues aujourd'hui.
     * Combinée à ouvertes(), c'est la requête de l'écran Ma journée (§5.7).
     *
     * Comparaison directe sur la colonne (et non whereDate) : `echeance` est
     * déjà de type DATE, appliquer DATE() dessus empêcherait MySQL d'utiliser
     * l'index — or cet écran est joué en permanence, sur connexion lente.
     */
    public function scopeDues(Builder $query): Builder
    {
        return $query->where('echeance', '<=', today());
    }

    /**
     * =================================================================
     *  LE FILTRE PAR UTILISATEUR — EXPLICITE, JAMAIS AUTOMATIQUE (§3.8)
     * =================================================================
     *
     * Ma journée n'affiche QUE les relances de l'utilisateur connecté, y compris
     * pour un responsable : les siennes, pas celles de son équipe (qui relèveront
     * de son tableau de bord, Phase 8). À appeler dans toute requête de cet
     * écran. L'oublier n'échoue pas — ça affiche le travail d'un collègue.
     */
    public function scopeAssigneesA(Builder $query, User $utilisateur): Builder
    {
        return $query->where($this->qualifyColumn('utilisateur_id'), $utilisateur->id);
    }

    /**
     * Portée de RÉSOLUTION par l'URL, distincte de la précédente : un agent
     * n'atteint que ses propres relances (404 sinon), un responsable atteint
     * celles de son entreprise (le global scope suffit alors). Miroir de
     * Contact::visiblePar, pour que « agir sur » et « voir dans Ma journée »
     * restent deux questions séparées.
     */
    public function scopeVisiblePar(Builder $query, User $utilisateur): Builder
    {
        if ($utilisateur->estResponsable()) {
            return $query;
        }

        return $this->scopeAssigneesA($query, $utilisateur);
    }

    /**
     * Les relances OUVERTES d'une fiche suivent son nouveau propriétaire
     * (Phase 8 §2.4). Retourne le nombre de relances déplacées.
     *
     * ⚠ Appelé par [[App\Services\Reassignation]], jamais directement : le
     * déplacement n'a de sens qu'en même temps que celui de la fiche.
     *
     * Les relances FAITES sont volontairement laissées en place. Elles ne sont
     * plus du travail à faire mais une trace de travail accompli : les déplacer
     * ferait apparaître, chez le nouveau venu, des relances qu'il n'a jamais
     * traitées — le même mensonge rétroactif que l'historique évite en figeant
     * son auteur.
     *
     * Une seule requête de masse, sans charger de modèle : une réassignation par
     * lot peut porter sur des dizaines de fiches.
     */
    public static function suivreLeProprietaire(Contact $contact, User $nouveauProprietaire): int
    {
        return static::query()
            ->where('contact_id', $contact->id)
            ->ouvertes()
            ->where('utilisateur_id', '!=', $nouveauProprietaire->id)
            ->update(['utilisateur_id' => $nouveauProprietaire->id]);
    }

    public function estOuverte(): bool
    {
        return $this->fait_le === null;
    }

    /**
     * En retard : ouverte ET échéance dépassée (calculé, jamais stocké).
     */
    public function estEnRetard(): bool
    {
        return $this->estOuverte() && $this->echeance->isBefore(today());
    }

    /**
     * Un rendez-vous porte une heure ; un rappel n'en porte pas (§3.2).
     */
    public function estRendezVous(): bool
    {
        return $this->heure !== null;
    }

    /**
     * Ancienneté du retard, en jours pleins. Zéro si la relance n'est pas en
     * retard.
     */
    public function joursDeRetard(): int
    {
        if (! $this->estEnRetard()) {
            return 0;
        }

        return (int) abs($this->echeance->diffInDays(today()));
    }

    /**
     * Heure affichable, sans les secondes (« 11:00 »). Null pour un rappel.
     */
    public function heureCourte(): ?string
    {
        return $this->heure === null ? null : substr($this->heure, 0, 5);
    }

    /**
     * Marque la relance faite — IDEMPOTENT (§7).
     *
     * Un double tap, un retour arrière ou un renvoi de formulaire ne doivent ni
     * lever d'erreur ni écraser la date de réalisation d'origine. Retourne true
     * seulement si ce geste-ci a réellement clos la relance.
     */
    public function marquerFaite(): bool
    {
        if (! $this->estOuverte()) {
            return false;
        }

        $this->fait_le = now();
        $this->save();

        return true;
    }

    /**
     * Déplace l'échéance et incrémente le compteur de reports (§3.5).
     *
     * L'heure existante est CONSERVÉE sauf si l'utilisateur en fixe une nouvelle :
     * reporter un rendez-vous de 11h à demain, c'est un rendez-vous à 11h demain.
     * Aucune ligne d'historique n'est écrite ici — reporter est un réglage de
     * date, pas un événement de la relation avec la pharmacie.
     */
    public function reporter(Carbon $echeance, ?string $heure = null): void
    {
        $this->echeance = $echeance->copy()->startOfDay();

        if (filled($heure)) {
            $this->heure = $heure;
        }

        $this->reports = $this->reports + 1;
        $this->save();
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    /**
     * À qui la relance incombe.
     */
    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * L'interaction d'origine, si elle existe encore (nullable, §3.9).
     */
    public function interaction(): BelongsTo
    {
        return $this->belongsTo(Interaction::class);
    }
}
