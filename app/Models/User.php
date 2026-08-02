<?php

namespace App\Models;

use App\Enums\ModeTravail;
use App\Enums\RoleUtilisateur;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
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
     * entreprise_id, role et desactive_le N'Y FIGURENT JAMAIS : ils sont
     * affectés explicitement en code. Un champ caché injecté dans un formulaire
     * ne doit pouvoir ni déplacer un utilisateur d'entreprise, ni le promouvoir
     * responsable, ni — depuis la Phase 8 — rouvrir un compte fermé ou en fermer
     * un au passage d'une simple modification de nom.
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
            'desactive_le' => 'datetime',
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
     * Raccourci lisible : l'utilisateur est-il responsable de son entreprise ?
     */
    public function estResponsable(): bool
    {
        return $this->role === RoleUtilisateur::Responsable;
    }

    /**
     * =================================================================
     *  LES COMPTES DÉSACTIVÉS (Phase 8 §2.3)
     * =================================================================
     *
     * Un compte désactivé ne se connecte plus, mais il n'est pas supprimé : il
     * reste l'auteur figé de ses interactions passées et l'ancien propriétaire
     * des fiches qu'il a suivies. Il ne DOIT plus, en revanche, apparaître dans
     * une liste de destinataires — c'est tout l'objet de scopeActifs().
     *
     * La désactivation n'est jamais autorisée tant que des contacts actifs
     * restent à réassigner : cette règle-là vit dans
     * [[App\Services\DesactivationAgent]], parce qu'elle engage plusieurs
     * modèles à la fois.
     */
    public function estDesactive(): bool
    {
        return $this->desactive_le !== null;
    }

    public function estActif(): bool
    {
        return ! $this->estDesactive();
    }

    /**
     * Les comptes encore en service — les seuls à qui on peut confier un contact.
     * À appeler dans TOUTE liste de destinataires (réassignation, restauration).
     */
    public function scopeActifs(Builder $query): Builder
    {
        return $query->whereNull($this->qualifyColumn('desactive_le'));
    }

    /**
     * Filtre explicite sur une entreprise. À utiliser pour TOUTE lecture de
     * User, puisque le global scope ne s'applique pas ici (voir en-tête).
     */
    public function scopeDeLEntreprise(Builder $query, int $entrepriseId): Builder
    {
        return $query->where($this->qualifyColumn('entreprise_id'), $entrepriseId);
    }
}
