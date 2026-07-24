<?php

namespace App\Models;

use App\Models\Concerns\AppartientAEntreprise;
use App\Models\Concerns\ReprendEntrepriseDuContact;
use Database\Factories\TacheFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Une relance, toujours rattachée à un contact (voir brief §5.4).
 *
 * Le seul état est `fait_le` : vide = ouverte, rempli = faite. Pas de machine à
 * états. Le retard est CALCULÉ (échéance dépassée et tâche ouverte), jamais
 * stocké (§3.1) : voir les scopes ouvertes()/dues().
 *
 * SoftDeletes pour suivre la suppression réversible du contact ; la suppression
 * individuelle est définitive (forceDelete).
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
     * @var list<string>
     */
    protected $fillable = [
        'contact_id',
        'interaction_id',
        'libelle',
        'echeance',
        'fait_le',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'echeance' => 'date',   // Sans heure
            'fait_le' => 'datetime',
        ];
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
