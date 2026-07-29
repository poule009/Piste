<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * Contrôle de mise en production (Phase 10 §4.3 et §5.2).
 *
 * Le brief demande de VÉRIFIER des réglages d'environnement — debug désactivé,
 * journaux bornés en taille — sur une production qui vit ailleurs que dans ce
 * dépôt. Un test automatisé ne peut rien en dire : il tourne sur la machine du
 * développeur, avec le .env du développeur. D'où cette commande, à lancer SUR
 * le serveur, qui répond depuis l'environnement réel.
 *
 *     php artisan piste:controle-production
 *
 * Elle ne modifie RIEN. Elle lit la configuration et rend un compte, avec un
 * code de sortie non nul si quelque chose cloche — ce qui la rend utilisable
 * telle quelle après un déploiement.
 *
 * Hors production, elle annonce ce qui SERAIT contrôlé, sans échouer : sur un
 * poste de développement, APP_DEBUG=true est normal et souhaitable.
 */
class ControleProduction extends Command
{
    protected $signature = 'piste:controle-production';

    protected $description = 'Contrôle les réglages sensibles de l\'environnement (debug, journaux, session) — lecture seule';

    public function handle(): int
    {
        $enProduction = app()->isProduction();

        $this->newLine();
        $this->line('Environnement : <options=bold>'.app()->environment().'</>');
        $this->newLine();

        $anomalies = 0;

        // -- §4.3 — le mode debug ------------------------------------------
        // Le point le plus important de la liste : en debug, la moindre erreur
        // affiche la trace complète, les requêtes SQL et les valeurs
        // d'environnement — clés comprises — à qui provoque l'erreur.
        $anomalies += $this->controle(
            'Mode debug désactivé',
            ! config('app.debug'),
            'APP_DEBUG=false',
            obligatoire: $enProduction,
        );

        // -- §5.2 — les journaux -------------------------------------------
        $canal = config('logging.default');
        $canaux = $canal === 'stack'
            ? (array) config('logging.channels.stack.channels', [])
            : [$canal];

        // `single` écrit dans un fichier qui ne se vide jamais. `daily`,
        // `stderr` et `syslog` sont tous bornés — par la rétention pour le
        // premier, par la plateforme d'hébergement pour les deux autres.
        $anomalies += $this->controle(
            'Journaux bornés en taille (rotation)',
            ! in_array('single', $canaux, strict: true),
            'LOG_CHANNEL=daily (ou stderr, collecté par l\'hébergeur)',
            obligatoire: $enProduction,
        );

        if (in_array('daily', $canaux, strict: true)) {
            $jours = (int) config('logging.channels.daily.days');

            $anomalies += $this->controle(
                "Rétention des journaux bornée ({$jours} jours)",
                $jours > 0,
                'LOG_DAILY_DAYS=14',
                obligatoire: $enProduction,
            );
        }

        // Le niveau `debug` journalise chaque requête SQL : les noms des
        // pharmacies et les coordonnées des interlocuteurs finiraient dans un
        // fichier qui n'est pas fait pour les accueillir.
        $anomalies += $this->controle(
            'Niveau de journal sobre (pas de debug)',
            config('logging.channels.single.level') !== 'debug' || ! $enProduction,
            'LOG_LEVEL=error',
            obligatoire: $enProduction,
        );

        // -- Sécurité de la session et des liens ---------------------------
        $anomalies += $this->controle(
            'Application servie en HTTPS',
            str_starts_with((string) config('app.url'), 'https://'),
            'APP_URL=https://…',
            obligatoire: $enProduction,
        );

        $anomalies += $this->controle(
            'Cookie de session limité au HTTPS',
            (bool) config('session.secure') || ! $enProduction,
            'SESSION_SECURE_COOKIE=true',
            obligatoire: $enProduction,
        );

        $anomalies += $this->controle(
            'Clé d\'application définie',
            filled(config('app.key')),
            'php artisan key:generate',
            obligatoire: true,
        );

        $this->newLine();

        if ($anomalies > 0) {
            $this->error("{$anomalies} réglage(s) à corriger avant de confier l'application à un utilisateur.");

            return self::FAILURE;
        }

        $this->info($enProduction
            ? 'Tous les contrôles passent.'
            : 'Tous les contrôles passent (certains ne sont exigés qu\'en production).');

        return self::SUCCESS;
    }

    /**
     * Affiche une ligne de contrôle et renvoie 1 si elle constitue une anomalie.
     *
     * `obligatoire: false` marque le contrôle comme informatif : la ligne est
     * affichée mais n'échoue pas — c'est ce qui permet de lancer la commande
     * sur un poste de développement sans qu'elle crie à tort.
     */
    private function controle(string $libelle, bool $conforme, string $correction, bool $obligatoire): int
    {
        if ($conforme) {
            $this->line("  <fg=green>✓</> {$libelle}");

            return 0;
        }

        if (! $obligatoire) {
            $this->line("  <fg=gray>–</> {$libelle} <fg=gray>(exigé en production seulement)</>");

            return 0;
        }

        $this->line("  <fg=red>✗</> {$libelle} <fg=yellow>→ {$correction}</>");

        return 1;
    }
}
