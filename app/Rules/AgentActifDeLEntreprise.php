<?php

namespace App\Rules;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * « Cet identifiant désigne-t-il quelqu'un à qui l'on peut confier une fiche ? »
 *
 * POINT DE VÉRITÉ UNIQUE de cette question (Phase 8 §5), posée par quatre
 * chemins : la réassignation d'une fiche, celle d'un lot, la répartition d'une
 * désactivation et la restauration d'une fiche supprimée. Les quatre exigent
 * exactement la même chose, et une définition par chemin, c'est trois occasions
 * d'en oublier une moitié.
 *
 * Trois conditions, toutes indispensables :
 *   - l'utilisateur existe ;
 *   - il appartient à L'ENTREPRISE du contact — c'est l'étanchéité du §2.7, et
 *     l'échec attendu au §6 (réassignation hors entreprise : 422) ;
 *   - son compte est ACTIF. Confier une fiche à un compte fermé la rendrait
 *     invisible à tout le monde, exactement ce que la réassignation obligatoire
 *     du §2.3 cherche à éviter.
 *
 * ⚠ La vérification ne peut PAS s'écrire en `exists:users,id` : User n'a pas le
 * global scope d'entreprise (voir l'en-tête du modèle), la règle native
 * accepterait donc n'importe quel identifiant de n'importe quel client.
 */
class AgentActifDeLEntreprise implements ValidationRule
{
    public function __construct(
        private readonly int $entrepriseId,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $existe = User::query()
            ->deLEntreprise($this->entrepriseId)
            ->actifs()
            ->whereKey($value)
            ->exists();

        if (! $existe) {
            $fail('Choisissez une personne de votre équipe dont le compte est actif.');
        }
    }
}
