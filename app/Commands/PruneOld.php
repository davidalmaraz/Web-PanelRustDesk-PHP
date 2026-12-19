<?php

namespace App\Commands;

use App\Models\AuditModel;
use App\Models\LoginAttemptModel;
use App\Models\SettingModel;
use App\Models\TokenModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Throwable;

/**
 * Limpia auditoría vieja, tokens revocados/expirados e intentos de login > 30 días.
 */
class PruneOld extends BaseCommand
{
    protected $group       = 'Panel';
    protected $name        = 'panel:prune';
    protected $description = 'Borra auditoría antigua, tokens revocados/expirados e intentos de login > 30 días.';
    protected $usage       = 'panel:prune [--days=180]';
    protected $options     = [
        '--days' => 'Días de retención de auditoría (por defecto 180 o settings.audit_retention_days)',
    ];

    public function run(array $params)
    {
        $daysOpt = CLI::getOption('days');

        if ($daysOpt !== null && $daysOpt !== '' && $daysOpt !== true) {
            $days = (int) $daysOpt;
        } else {
            $days = (int) (new SettingModel())->get('audit_retention_days', '180');
        }

        if ($days < 1) {
            $days = 180;
        }

        try {
            $cutoffAudit  = gmdate('Y-m-d H:i:s', time() - $days * 86400);
            $cutoffThirty = gmdate('Y-m-d H:i:s', time() - 30 * 86400);

            $audit    = (new AuditModel())->pruneOlderThan($cutoffAudit);
            $tokens   = (new TokenModel())->prune();
            $attempts = (new LoginAttemptModel())->pruneOlderThan($cutoffThirty);

            CLI::write('Auditoría eliminada: ' . $audit['conns'] . ' conexiones, ' . $audit['actions'] . ' acciones (retención ' . $days . ' días).', 'green');
            CLI::write('Tokens eliminados: ' . $tokens, 'green');
            CLI::write('Intentos de login eliminados (>30 días): ' . $attempts, 'green');

            return EXIT_SUCCESS;
        } catch (Throwable $e) {
            CLI::error('Error: ' . $e->getMessage());

            return EXIT_ERROR;
        }
    }
}
