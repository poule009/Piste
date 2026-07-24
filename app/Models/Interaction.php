<?php

namespace App\Models;

use App\Enums\StatutContact;
use App\Enums\TypeInteraction;
use App\Models\Concerns\AppartientAEntreprise;
use App\Models\Concerns\ReprendEntrepriseDuContact;
use Database\Factories\InteractionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Une ligne du journal d'un contact (voir brief §3.2).
 *
 *  - `date_evenement` trie le fil, JAMAIS `created_at` (§3.3).
 *  - `utilisateur_id` est l'auteur d'ORIGINE, figé (§3.6).
 *  - Une visite avec changement de statut porte `statut_resultant` et produit
 *    UNE ligne, pas deux (§3.4).
 *
 * SoftDeletes pour suivre la suppression réversible du contact ; la suppression
 * individuelle d'une interaction est définitive (forceDelete) et laisse survivre
 * la tâche éventuellement déclenchée, sans lien (§3.9).
 */
class Interaction extends Model
{
    /** @use HasFactory<InteractionFactory> */
    use AppartientAEntreprise;

    use HasFactory;
    use ReprendEntrepriseDuContact;
    use SoftDeletes;

    /**
     * utilisateur_id (l'auteur d'ORIGINE, §3.6) est affecté explicitement en
     * code, jamais par assignation de masse : l'auteur d'une ligne d'historique
     * ne doit pas pouvoir être usurpé via un champ de formulaire.
     *
     * @var list<string>
     */
    protected $fillable = [
        'contact_id',
        'interlocuteur_id',
        'type',
        'note',
        'statut_resultant',
        'date_evenement',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => TypeInteraction::class,
            'statut_resultant' => StatutContact::class,
            'date_evenement' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // date_evenement obligatoire : à défaut de valeur fournie, on prend
        // l'instant de création (§7). La saisie « le soir » restera possible en
        // renseignant explicitement une date passée.
        static::creating(function (Interaction $interaction): void {
            if (blank($interaction->date_evenement)) {
                $interaction->date_evenement = now();
            }
        });
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    /**
     * Auteur d'ORIGINE de l'interaction (§3.6).
     */
    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function interlocuteur(): BelongsTo
    {
        return $this->belongsTo(Interlocuteur::class);
    }

    /**
     * La tâche éventuellement déclenchée par cette interaction.
     */
    public function tache(): HasOne
    {
        return $this->hasOne(Tache::class);
    }

    /**
     * L'enregistrement technique d'email éventuellement rattaché.
     */
    public function emailEnvoye(): HasOne
    {
        return $this->hasOne(EmailEnvoye::class);
    }
}
