<?php

namespace App\Models;

use App\Models\Concerns\AppartientAEntreprise;
use App\Models\Concerns\ReprendEntrepriseDuContact;
use Database\Factories\InterlocuteurFactory;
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
