<?php

namespace App\Rules;

use App\Services\NormalisationTelephone;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Un numéro de téléphone doit comporter au moins six chiffres SIGNIFICATIFS,
 * une fois retirés espaces, ponctuation et préfixe international (brief §6).
 *
 * Le seuil vit ici, dans la validation ; la mise en forme vit dans le service
 * NormalisationTelephone. La règle s'appuie sur le service, sans le dupliquer.
 * Un champ vide est laissé passer : l'aspect « facultatif » est porté par
 * `nullable`, pas par cette règle.
 */
class NumeroTelephone implements ValidationRule
{
    private const MIN_CHIFFRES = 6;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (blank($value)) {
            return;
        }

        if (app(NormalisationTelephone::class)->compteChiffres((string) $value) < self::MIN_CHIFFRES) {
            $fail('Ce numéro semble incomplet : il doit comporter au moins six chiffres.');
        }
    }
}
