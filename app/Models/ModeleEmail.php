<?php

namespace App\Models;

use App\Models\Concerns\AppartientAEntreprise;
use Database\Factories\ModeleEmailFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Un modèle d'email réutilisable (voir brief §5.5).
 *
 * `utilisateur_id` NULLABLE : vide = modèle d'entreprise, rempli = modèle
 * personnel. Les modèles sont personnels par défaut. Suppression DÉFINITIVE
 * (pas de SoftDeletes) : les emails déjà envoyés survivent en perdant leur
 * référence (§3.9).
 */
class ModeleEmail extends Model
{
    /** @use HasFactory<ModeleEmailFactory> */
    use AppartientAEntreprise;

    use HasFactory;

    protected $table = 'modeles_email';

    /**
     * utilisateur_id n'y figure pas : il détermine si le modèle est PERSONNEL
     * (rempli) ou d'ENTREPRISE, partagé à tous (nul). Le laisser en assignation
     * de masse permettrait à un agent de publier son modèle à toute l'entreprise
     * en forçant le champ à null. Il est donc affecté explicitement en code.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nom',
        'sujet',
        'corps',
    ];

    protected static function booted(): void
    {
        // Pour un modèle PERSONNEL, entreprise_id est repris du propriétaire.
        // Pour un modèle d'ENTREPRISE (utilisateur_id nul), il doit être fourni
        // (AppartientAEntreprise le remplit depuis l'utilisateur connecté en
        // contexte applicatif).
        static::creating(function (ModeleEmail $modele): void {
            if (blank($modele->entreprise_id) && $modele->utilisateur_id) {
                $entrepriseId = User::whereKey($modele->utilisateur_id)->value('entreprise_id');

                if ($entrepriseId !== null) {
                    $modele->entreprise_id = $entrepriseId;
                }
            }
        });
    }

    /**
     * Modèles personnels (rattachés à un utilisateur).
     */
    public function scopePersonnels(Builder $query): Builder
    {
        return $query->whereNotNull('utilisateur_id');
    }

    /**
     * =================================================================
     *  LA PORTÉE PAR UTILISATEUR — EXPLICITE, JAMAIS AUTOMATIQUE (§3.3)
     * =================================================================
     *
     * Les modèles sont PERSONNELS : chacun ne voit et n'atteint que les siens,
     * y compris un responsable. Un modèle d'email est un brouillon de plume,
     * pas une donnée d'entreprise — le responsable n'a rien à y faire tant que
     * les modèles partagés ne sont pas construits (cas réservé, §9).
     *
     * À appeler dans TOUTE requête de modèle, aussi bien pour lister que pour
     * résoudre un identifiant d'URL. L'oublier n'échoue pas : ça montre le
     * texte d'un collègue. Le global scope entreprise ne suffit donc pas ici,
     * il ne descend pas au niveau de l'utilisateur.
     */
    public function scopeAppartenantA(Builder $query, User $utilisateur): Builder
    {
        return $query->where($this->qualifyColumn('utilisateur_id'), $utilisateur->id);
    }

    /**
     * Ordre d'affichage des modèles : le plus récemment touché d'abord. Celui
     * qu'on vient d'écrire est presque toujours celui qu'on veut renvoyer.
     */
    public function scopeRecentsDAbord(Builder $query): Builder
    {
        return $query->orderByDesc('updated_at')->orderByDesc('id');
    }

    /**
     * Modèles d'entreprise (partagés, sans propriétaire).
     */
    public function scopeDEntreprise(Builder $query): Builder
    {
        return $query->whereNull('utilisateur_id');
    }

    /**
     * Propriétaire du modèle (null si modèle d'entreprise).
     */
    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function emailsEnvoyes(): HasMany
    {
        return $this->hasMany(EmailEnvoye::class);
    }
}
