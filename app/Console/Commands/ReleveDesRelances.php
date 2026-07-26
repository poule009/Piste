<?php

namespace App\Console\Commands;

use App\Models\Tache;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Relevé quotidien des relances (brief Phase 5 §3.7).
 *
 * Son seul rôle est de garantir que Ma journée est juste dès la première
 * ouverture du matin, sans dépendre d'une action de l'utilisateur. Concrètement,
 * elle ne recalcule RIEN : le retard est toujours calculé à la lecture, jamais
 * persisté (Phase 2 §3.1), donc il n'y a rien à mettre à jour la nuit — c'est
 * précisément ce qui rend l'écran incapable de mentir le jour où cette commande
 * échoue.
 *
 * Ce qu'elle fait : un relevé de contrôle, en lecture seule, qui donne un point
 * d'ancrage observable (et un point d'accroche pour de futurs traitements).
 *
 * Ce qu'elle ne fait PAS, et ne doit pas faire :
 *  - AUCUNE notification, d'aucune sorte. Pas de push, pas d'email : le rappel du
 *    MVP passe uniquement par le fait que Ma journée est l'écran d'accueil.
 *  - aucune écriture : elle ne clôt, ne reporte, ne supprime rien.
 *
 * Elle traverse volontairement toutes les entreprises : lancée en console, le
 * global scope multi-tenant ne s'applique pas (aucun utilisateur connecté).
 */
class ReleveDesRelances extends Command
{
    protected $signature = 'piste:releve-relances';

    protected $description = 'Relevé quotidien des relances ouvertes et échues (lecture seule, sans notification)';

    public function handle(): int
    {
        $aujourdhui = Carbon::today();

        $dues = Tache::query()->ouvertes()->dues()->count();
        $enRetard = Tache::query()->ouvertes()->where('echeance', '<', $aujourdhui)->count();

        $releve = [
            'jour' => $aujourdhui->toDateString(),
            'dues' => $dues,          // échues ou du jour — ce que Ma journée affiche
            'en_retard' => $enRetard, // sous-ensemble : échéance dépassée
        ];

        Log::info('Relevé quotidien des relances', $releve);

        $this->info(sprintf(
            '%s — %d relance(s) à traiter, dont %d en retard.',
            $releve['jour'],
            $dues,
            $enRetard,
        ));

        return self::SUCCESS;
    }
}
