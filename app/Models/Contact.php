<?php

namespace App\Models;

use App\Enums\StatutContact;
use App\Models\Concerns\AppartientAEntreprise;
use App\Services\NormalisationTelephone;
use Database\Factories\ContactFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Une pharmacie : l'unité de base du produit.
 *
 * Suppression RÉVERSIBLE (SoftDeletes). Le point à ne pas manquer (brief §3.9) :
 * la suppression réversible entraîne celle des interlocuteurs, interactions et
 * tâches ; leur restauration suit celle du contact. Ce comportement est câblé
 * dans booted() ci-dessous.
 *
 * @property-read Carbon|null $deleted_at
 */
class Contact extends Model
{
    /** @use HasFactory<ContactFactory> */
    use AppartientAEntreprise;

    use HasFactory;
    use SoftDeletes;

    /**
     * entreprise_id n'y figure JAMAIS : il est repris du propriétaire à la
     * création (voir booted()), jamais fourni par l'appelant (§3.7).
     *
     * utilisateur_id (le PROPRIÉTAIRE) n'y figure pas non plus : c'est le champ
     * d'isolation entre agents (§3.8). Comme role et entreprise_id sur User, il
     * est affecté explicitement en code par le contrôleur — jamais par
     * assignation de masse, qu'un champ caché de formulaire pourrait détourner
     * pour attribuer un contact à un autre agent.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nom',
        'statut',
        'zone',
        'adresse',
        'telephone',
        'latitude',
        'longitude',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'statut' => StatutContact::Nouveau->value,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'statut' => StatutContact::class,
            // Décimal (et non flottant) : la dérive du flottant fausserait le tri
            // par proximité en Phase 7.
            'latitude' => 'decimal:6',
            'longitude' => 'decimal:6',
        ];
    }

    protected static function booted(): void
    {
        // Téléphone normalisé recalculé à CHAQUE écriture depuis le numéro saisi
        // (§3.3), via l'unique service de normalisation. `telephone` reste tel
        // quel pour l'affichage ; `telephone_normalise` ne sert qu'à la
        // comparaison (détection de doublon). Hors $fillable : dérivé, jamais
        // fourni par la requête.
        static::saving(function (Contact $contact): void {
            if ($contact->isDirty('telephone')) {
                $contact->telephone_normalise = app(NormalisationTelephone::class)
                    ->normaliser($contact->telephone);
            }
        });

        // entreprise_id repris du propriétaire (§3.7). Prime sur le remplissage
        // par défaut d'AppartientAEntreprise.
        static::creating(function (Contact $contact): void {
            if ($contact->utilisateur_id) {
                $entrepriseId = User::whereKey($contact->utilisateur_id)->value('entreprise_id');

                if ($entrepriseId !== null) {
                    $contact->entreprise_id = $entrepriseId;
                }
            }
        });

        // Suppression réversible en cascade : au soft delete du contact, ses
        // enfants sont masqués ; au forceDelete, la cascade des FK en base s'en
        // charge, donc on ne fait rien ici.
        static::deleting(function (Contact $contact): void {
            if ($contact->isForceDeleting()) {
                return;
            }

            $contact->interlocuteurs->each->delete();
            $contact->interactions->each->delete();
            $contact->taches->each->delete();
        });

        // Restauration en cascade : les enfants masqués par la cascade ci-dessus
        // reviennent avec le contact. Comme la suppression individuelle d'un
        // enfant est définitive (forceDelete), tout enfant « trashed » l'a
        // forcément été par cette cascade — on peut donc tous les restaurer.
        static::restoring(function (Contact $contact): void {
            $contact->interlocuteurs()->onlyTrashed()->get()->each->restore();
            $contact->interactions()->onlyTrashed()->get()->each->restore();
            $contact->taches()->onlyTrashed()->get()->each->restore();
        });
    }

    /**
     * Propriétaire ACTUEL du contact (distinct de l'auteur de chaque
     * interaction, voir §3.6).
     */
    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function interlocuteurs(): HasMany
    {
        return $this->hasMany(Interlocuteur::class);
    }

    public function interactions(): HasMany
    {
        return $this->hasMany(Interaction::class);
    }

    public function taches(): HasMany
    {
        return $this->hasMany(Tache::class);
    }

    public function emailsEnvoyes(): HasMany
    {
        return $this->hasMany(EmailEnvoye::class);
    }

    /**
     * Dernière interaction du contact, triée sur la date d'ÉVÉNEMENT (§3.3).
     * Relation « has one of many » : chargeable en eager loading, sans N+1.
     */
    public function derniereInteraction(): HasOne
    {
        return $this->hasOne(Interaction::class)->ofMany('date_evenement', 'max');
    }

    /**
     * Tâche ouverte la plus urgente (échéance la plus proche parmi les tâches
     * non faites). Chargeable en eager loading, sans N+1.
     *
     * L'agrégat porte sur la DATE seule. L'heure (Phase 5, §3.2) départage
     * ENSUITE, en ordonnant la relation : à échéance égale, un rendez-vous de 9h
     * passe avant un de 15h, et les rappels sans heure viennent en dernier. Elle
     * ne peut PAS entrer dans l'agrégat : `min(heure)` vaut NULL dès que toutes
     * les relances du jour sont des rappels, et la jointure ne ramènerait alors
     * plus aucune ligne — le badge disparaîtrait dans le cas le plus courant.
     */
    public function tacheOuverteUrgente(): HasOne
    {
        return $this->hasOne(Tache::class)
            ->ofMany(
                ['echeance' => 'min'],
                fn ($query) => $query->whereNull('fait_le'),
            )
            ->orderByRaw('heure is null, heure')
            ->orderBy('id');
    }

    /**
     * Le contact a-t-il des coordonnées GPS ? Lecture des colonnes déjà
     * chargées, aucune requête (§3.5 : l'absence de GPS est un état normal).
     */
    public function aDesCoordonnees(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    /**
     * =================================================================
     *  LE FILTRE PAR AGENT — EXPLICITE, JAMAIS AUTOMATIQUE (brief §3.1)
     * =================================================================
     *
     * entreprise_id est filtré par le global scope. Le PROPRIÉTAIRE ne l'est
     * pas : il dépend du rôle. Cette portée porte cette règle et DOIT être
     * appelée dans CHAQUE requête de liste, de recherche et de lecture unitaire.
     * L'oublier n'échoue pas — ça expose les contacts d'un collègue.
     *
     *  - Agent : ne voit que les contacts dont il est propriétaire.
     *  - Responsable : voit tous les contacts de son entreprise (le global scope
     *    suffit alors, on n'ajoute aucune contrainte).
     *
     * La SEULE requête qui échappe volontairement à cette règle est la détection
     * de doublon — voir [[App\Services\RechercheDoublon]].
     */
    public function scopeVisiblePar(Builder $query, User $utilisateur): Builder
    {
        if ($utilisateur->estResponsable()) {
            return $query;
        }

        return $query->where($this->qualifyColumn('utilisateur_id'), $utilisateur->id);
    }

    /**
     * Aperçu de la relance ouverte la plus urgente, pour le badge (§9).
     *
     * Nécessite la relation tacheOuverteUrgente CHARGÉE (eager loading), donc
     * aucune requête N+1. Retourne null s'il n'y a pas de relance ouverte, OU si
     * elle est à VENIR : seules une relance EN RETARD ou DUE AUJOURD'HUI
     * produisent un badge (une relance future retombe sur le statut).
     *
     * @return array{etat: 'retard'|'jour', jours: int}|null
     */
    public function apercuRelance(): ?array
    {
        $tache = $this->tacheOuverteUrgente;

        if ($tache === null) {
            return null;
        }

        $aujourdhui = Carbon::today();

        if ($tache->echeance->lessThan($aujourdhui)) {
            return [
                'etat' => 'retard',
                'jours' => (int) abs($tache->echeance->diffInDays($aujourdhui)),
            ];
        }

        if ($tache->echeance->isSameDay($aujourdhui)) {
            return ['etat' => 'jour', 'jours' => 0];
        }

        return null;
    }

    /**
     * LE badge unique d'une carte de contact, selon la règle de priorité (§9) :
     * relance en retard, puis relance du jour, puis statut. La barre colorée de
     * gauche suit la même priorité.
     *
     * Centralisé ici (et pas dans la vue) pour que « un seul badge par carte »
     * soit garanti par un seul point testable.
     *
     * @return array{texte: string, style: 'plein'|'contour', ton: string, barre: string}
     */
    public function badge(): array
    {
        $relance = $this->apercuRelance();

        if ($relance !== null) {
            return $relance['etat'] === 'retard'
                ? ['texte' => $relance['jours'].'j', 'style' => 'plein', 'ton' => 'rouge', 'barre' => 'rouge']
                : ['texte' => "Aujourd'hui", 'style' => 'plein', 'ton' => 'amber', 'barre' => 'amber'];
        }

        return $this->badgeStatut();
    }

    /**
     * Le badge du STATUT seul (contour), utilisé tel quel quand aucune relance
     * ne prime, et affiché en plus de la relance sur la fiche (§9).
     *
     * @return array{texte: string, style: 'contour', ton: string, barre: string}
     */
    public function badgeStatut(): array
    {
        return match ($this->statut) {
            StatutContact::Signe => ['texte' => 'Signé', 'style' => 'contour', 'ton' => 'vert', 'barre' => 'vert'],
            StatutContact::EnEssai => ['texte' => 'En essai', 'style' => 'contour', 'ton' => 'amber', 'barre' => 'amber'],
            StatutContact::Interesse => ['texte' => 'Intéressé', 'style' => 'contour', 'ton' => 'amber', 'barre' => 'neutre'],
            StatutContact::PasInteresse => ['texte' => 'Pas intéressé', 'style' => 'contour', 'ton' => 'mort', 'barre' => 'neutre'],
            default => ['texte' => $this->statut->libelle(), 'style' => 'contour', 'ton' => 'neutre', 'barre' => 'neutre'],
        };
    }

    /**
     * Reflète sur le contact le statut résultant d'un compte-rendu (§3.8).
     *
     * Comparaison au statut COURANT : si l'utilisateur choisit la valeur déjà en
     * place, rien ne change — « une visite = une ligne, pas deux ». Retourne true
     * seulement si le statut a réellement bougé, pour que l'appelant sache s'il
     * doit porter `statut_resultant` sur l'interaction.
     */
    public function refleterStatut(StatutContact $choisi): bool
    {
        if ($this->statut === $choisi) {
            return false;
        }

        $this->statut = $choisi;
        $this->save();

        return true;
    }

    /**
     * Recalcule le statut courant à partir de l'historique (§3.10).
     *
     * Le statut courant est celui de l'interaction la plus récente (par date
     * d'ÉVÉNEMENT) qui l'a modifié — c.-à-d. qui porte un `statut_resultant`.
     * Utilisé après l'édition d'une ligne : corriger une visite ancienne ne doit
     * PAS écraser un statut fixé depuis par une visite plus récente. En l'absence
     * de toute ligne portant un statut, le statut courant est laissé tel quel.
     */
    public function recalculerStatutDepuisHistorique(): void
    {
        $recente = $this->interactions()
            ->whereNotNull('statut_resultant')
            ->orderByDesc('date_evenement')
            ->orderByDesc('id')
            ->first();

        if ($recente !== null && $recente->statut_resultant !== $this->statut) {
            $this->statut = $recente->statut_resultant;
            $this->save();
        }
    }
}
