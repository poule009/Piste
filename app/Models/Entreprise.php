<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * Entreprise cliente : racine de l'isolation multi-tenant.
 *
 * Le slug est généré automatiquement à partir du nom lors de la création,
 * et suffixé si nécessaire pour garantir l'unicité (contrainte aussi posée
 * en base). Ne jamais supprimer en dur : SoftDeletes.
 */
class Entreprise extends Model
{
    use HasFactory;
    use SoftDeletes;

    /**
     * Le mot qui désigne la cible commerciale, quand l'entreprise n'en a pas
     * défini (Phase 11 §6). FILET DE SÉCURITÉ, pas une valeur par défaut : la
     * migration remplit les entreprises existantes et la validation exige les
     * deux mots à la création. Aucune entreprise ne devrait donc l'atteindre —
     * mais un texte cassé partout dans l'interface serait pire qu'un mot fade.
     */
    public const CIBLE_DE_REPLI = 'contact';

    public const CIBLE_DE_REPLI_PLURIEL = 'contacts';

    protected $fillable = [
        'nom',
        'slug',
        'telephone',
        'email',
        'actif',
        'nom_cible_singulier',
        'nom_cible_pluriel',
    ];

    /**
     * Valeurs par défaut, alignées sur le défaut de la migration.
     */
    protected $attributes = [
        'actif' => true,
    ];

    protected function casts(): array
    {
        return [
            'actif' => 'boolean',
        ];
    }

    /**
     * =================================================================
     *  POINT DE VÉRITÉ UNIQUE DU VOCABULAIRE (Phase 11 §2.1, §3)
     * =================================================================
     *
     * Le mot qui désigne la cible commerciale : « pharmacie » ici, « agence
     * immobilière » ailleurs, « hôpital » demain. AUCUNE vue ne lit les colonnes
     * directement — tout passe par cet accesseur, pour que le repli du §6 tienne
     * en un seul endroit.
     *
     * ⚠ CE QUE CE MOT N'EST PAS : il ne dit ni le genre, ni le nombre autrement
     * qu'en choisissant l'une des deux formes. Le genre n'est stocké nulle part
     * et ne le sera pas. Toute phrase qui l'affiche doit donc éviter le
     * déterminant genré — « un »/« une », « ce »/« cette », « aucun »/« aucune »,
     * « tout »/« toute » — sous peine d'écrire « une hôpital » chez le client
     * suivant (§2.4). Les déterminants PLURIELS (« vos », « ces », « les »,
     * « plusieurs ») sont invariables en genre : ce sont eux qu'il faut préférer.
     */
    public function cible(bool $pluriel = false): string
    {
        $mot = $pluriel ? $this->nom_cible_pluriel : $this->nom_cible_singulier;

        if (filled($mot)) {
            return $mot;
        }

        return $pluriel ? self::CIBLE_DE_REPLI_PLURIEL : self::CIBLE_DE_REPLI;
    }

    /**
     * Les utilisateurs (responsable et agents) de l'entreprise.
     */
    public function utilisateurs(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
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

    public function modelesEmail(): HasMany
    {
        return $this->hasMany(ModeleEmail::class);
    }

    public function emailsEnvoyes(): HasMany
    {
        return $this->hasMany(EmailEnvoye::class);
    }

    protected static function booted(): void
    {
        static::creating(function (Entreprise $entreprise): void {
            if (blank($entreprise->slug)) {
                $entreprise->slug = static::slugUnique($entreprise->nom);
            }
        });
    }

    /**
     * Génère un slug unique à partir du nom, en le suffixant (-2, -3, …)
     * tant qu'un slug identique existe déjà.
     */
    protected static function slugUnique(string $nom): string
    {
        $base = Str::slug($nom) ?: 'entreprise';
        $slug = $base;
        $suffixe = 2;

        while (static::withoutGlobalScopes()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffixe}";
            $suffixe++;
        }

        return $slug;
    }
}
