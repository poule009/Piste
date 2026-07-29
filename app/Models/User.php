<?php

namespace App\Models;

use App\Enums\ModeTravail;
use App\Enums\RoleUtilisateur;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * =====================================================================
 *  EXCEPTION MULTI-TENANT — À LIRE AVANT DE MODIFIER CE MODÈLE
 * =====================================================================
 *
 * User N'UTILISE PAS le trait AppartientAEntreprise, et c'est la SEULE
 * exception de tout le système. Elle est DÉLIBÉRÉE.
 *
 * Pourquoi : le global scope EntrepriseScope lit l'entreprise de
 * l'utilisateur AUTHENTIFIÉ. L'appliquer au modèle User casserait la
 * connexion — au moment de la tentative d'authentification personne n'est
 * encore connecté, le scope filtrerait sur une valeur nulle, et aucun
 * utilisateur ne serait jamais trouvé. (Cela crée aussi une dépendance
 * circulaire : le scope a besoin du User connecté pour filtrer les User.)
 *
 * ⚠ N'AJOUTEZ JAMAIS le trait « par cohérence ». Vous casseriez
 *    l'authentification de toute l'application.
 *
 * Conséquence : TOUTE requête qui lit un ou plusieurs User DOIT filtrer
 * explicitement sur l'entreprise courante. Utilisez le scope local
 * ->deLEntreprise($id) ci-dessous, jamais un User::find() nu.
 * =====================================================================
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Attributs assignables en masse.
     *
     * entreprise_id et role N'Y FIGURENT JAMAIS : ils sont affectés
     * explicitement en code. Un champ caché injecté dans un formulaire ne doit
     * pas pouvoir déplacer un utilisateur d'entreprise ni le promouvoir
     * responsable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'mode_travail',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => RoleUtilisateur::class,
            'mode_travail' => ModeTravail::class,
            'onboarding_vu' => 'boolean',
        ];
    }

    /**
     * L'entreprise à laquelle appartient l'utilisateur.
     */
    public function entreprise(): BelongsTo
    {
        return $this->belongsTo(Entreprise::class);
    }

    /**
     * Contacts dont l'utilisateur est le propriétaire ACTUEL. Le filtre par
     * agent (l'agent ne voit que ses contacts, le responsable voit tout) n'est
     * PAS automatique : il s'écrit explicitement dans les requêtes de liste à
     * partir de la Phase 3 (§3.8), en s'appuyant sur cette relation.
     */
    public function contactsPossedes(): HasMany
    {
        return $this->hasMany(Contact::class, 'utilisateur_id');
    }

    /**
     * Interactions dont l'utilisateur est l'auteur d'ORIGINE (§3.6). Distinct
     * des contacts possédés : à la réassignation, l'historique ne change pas de
     * main.
     */
    public function interactionsEcrites(): HasMany
    {
        return $this->hasMany(Interaction::class, 'utilisateur_id');
    }

    /**
     * Relances assignées à l'utilisateur.
     */
    public function tachesAssignees(): HasMany
    {
        return $this->hasMany(Tache::class, 'utilisateur_id');
    }

    /**
     * Modèles d'email personnels de l'utilisateur (§5.5).
     */
    public function modelesPersonnels(): HasMany
    {
        return $this->hasMany(ModeleEmail::class, 'utilisateur_id');
    }

    /**
     * Emails envoyés par l'utilisateur (expéditeur).
     */
    public function emailsEnvoyes(): HasMany
    {
        return $this->hasMany(EmailEnvoye::class, 'utilisateur_id');
    }

    /**
     * Filtre explicite sur une entreprise. À utiliser pour TOUTE lecture de
     * User, puisque le global scope ne s'applique pas ici (voir en-tête).
     */
    public function scopeDeLEntreprise($query, int $entrepriseId)
    {
        return $query->where('entreprise_id', $entrepriseId);
    }

    /**
     * Raccourci lisible : l'utilisateur est-il responsable de son entreprise ?
     */
    public function estResponsable(): bool
    {
        return $this->role === RoleUtilisateur::Responsable;
    }
}
