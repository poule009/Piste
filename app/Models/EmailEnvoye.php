<?php

namespace App\Models;

use App\Enums\EtatEmail;
use App\Models\Concerns\AppartientAEntreprise;
use App\Models\Concerns\ReprendEntrepriseDuContact;
use Database\Factories\EmailEnvoyeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Trace technique d'un email (voir brief §5.6).
 *
 * Le texte parti (destinataire, sujet, corps) est figé et stocké EN ENTIER,
 * jamais par référence au modèle : l'historique ne doit pas être réécrit si le
 * modèle change. La ligne visible dans le fil est l'`interaction` de type email
 * (interaction_id NOT NULL) ; cet enregistrement lui est rattaché.
 */
class EmailEnvoye extends Model
{
    /** @use HasFactory<EmailEnvoyeFactory> */
    use AppartientAEntreprise;

    use HasFactory;
    use ReprendEntrepriseDuContact;

    protected $table = 'emails_envoyes';

    /**
     * utilisateur_id (l'EXPÉDITEUR) est affecté explicitement en code : c'est
     * lui qui fixera l'adresse de réponse en Phase 6 (§5.6). L'usurper via un
     * champ de formulaire enverrait les réponses des prospects dans le vide.
     *
     * @var list<string>
     */
    protected $fillable = [
        'contact_id',
        'interaction_id',
        'interlocuteur_id',
        'modele_email_id',
        'destinataire_email',
        'sujet',
        'corps',
        'etat',
        'envoye_le',
        'echoue_le',
        'raison_echec',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'etat' => EtatEmail::EnAttente->value,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'etat' => EtatEmail::class,
            'envoye_le' => 'datetime',
            'echoue_le' => 'datetime',
        ];
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    /**
     * La ligne du journal correspondante.
     */
    public function interaction(): BelongsTo
    {
        return $this->belongsTo(Interaction::class);
    }

    public function interlocuteur(): BelongsTo
    {
        return $this->belongsTo(Interlocuteur::class);
    }

    /**
     * Expéditeur.
     */
    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Modèle utilisé (null si écrit à la main ou modèle supprimé, §3.9).
     */
    public function modeleEmail(): BelongsTo
    {
        return $this->belongsTo(ModeleEmail::class);
    }
}
