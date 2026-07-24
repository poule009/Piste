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

    protected $fillable = [
        'nom',
        'slug',
        'telephone',
        'email',
        'actif',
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
