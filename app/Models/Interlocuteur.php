<?php

namespace App\Models;

use App\Models\Concerns\AppartientAEntreprise;
use App\Models\Concerns\ReprendEntrepriseDuContact;
use App\Services\NormalisationTelephone;
use Database\Factories\InterlocuteurFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Une personne d'un contact (titulaire, adjoint, préparateur…).
 *
 * SoftDeletes uniquement pour SUIVRE la suppression réversible du contact parent
 * (masquage/restauration en cascade). La suppression INDIVIDUELLE d'un
 * interlocuteur est définitive (forceDelete) : les interactions qui le
 * mentionnaient survivent et perdent leur référence (§3.9).
 */
class Interlocuteur extends Model
{
    /** @use HasFactory<InterlocuteurFactory> */
    use AppartientAEntreprise;

    use HasFactory;
    use ReprendEntrepriseDuContact;
    use SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'contact_id',
        'nom',
        'poste',
        'telephone',
        'email',
    ];

    protected static function booted(): void
    {
        static::saving(function (Interlocuteur $interlocuteur): void {
            // Téléphone normalisé recalculé à l'écriture (§3.3), comme sur
            // Contact. Hors $fillable : dérivé, jamais fourni par la requête.
            if ($interlocuteur->isDirty('telephone')) {
                $interlocuteur->telephone_normalise = app(NormalisationTelephone::class)
                    ->normaliser($interlocuteur->telephone);
            }

            // Email stocké et comparé en minuscules (§3.3) : le doublon d'email
            // (avertissement seul) doit se reconnaître quelle que soit la casse.
            if ($interlocuteur->isDirty('email') && filled($interlocuteur->email)) {
                $interlocuteur->email = mb_strtolower(trim($interlocuteur->email));
            }
        });
    }

    /**
     * Tri « vu le plus récemment » (§3.7) : l'interlocuteur dont la dernière
     * interaction (par date d'événement) est la plus récente d'abord. Sert à
     * présélectionner, dans un compte-rendu, la personne rencontrée la dernière
     * fois. `withMax` évite tout N+1 ; ceux jamais rencontrés (null) passent en
     * fin de liste.
     */
    public function scopeParVueRecente(Builder $query): Builder
    {
        return $query
            ->withMax('interactions as vu_le', 'date_evenement')
            ->orderByRaw('vu_le IS NULL')
            ->orderByDesc('vu_le');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function interactions(): HasMany
    {
        return $this->hasMany(Interaction::class);
    }

    public function emailsRecus(): HasMany
    {
        return $this->hasMany(EmailEnvoye::class);
    }
}
