<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Intentos de login para limitar fuerza bruta.
 */
class LoginAttemptModel extends Model
{
    protected $table         = 'login_attempts';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['ip', 'username', 'success', 'created_at'];
    protected $useTimestamps = false;

    public const MAX_FAILURES  = 5;
    public const WINDOW_MINUTES = 15;

    /**
     * Clave canónica del usuario: sin espacios, en minúsculas y truncada a 64.
     */
    private static function normalizeUsername(string $username): string
    {
        return mb_substr(mb_strtolower(trim($username)), 0, 64);
    }

    public function record(string $ip, string $username, bool $success): void
    {
        $this->db->table('login_attempts')->insert([
            'ip'         => mb_substr($ip, 0, 45),
            'username'   => self::normalizeUsername($username),
            'success'    => $success ? 1 : 0,
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }

    public function recentFailures(string $ip, string $username, int $minutes = self::WINDOW_MINUTES): int
    {
        $since = gmdate('Y-m-d H:i:s', time() - $minutes * 60);

        return (int) $this->db->table('login_attempts')
            ->where('ip', $ip)
            ->where('username', self::normalizeUsername($username))
            ->where('success', 0)
            ->where('created_at >=', $since)
            ->countAllResults();
    }

    public function isThrottled(string $ip, string $username): bool
    {
        return $this->recentFailures($ip, $username) >= self::MAX_FAILURES;
    }

    public function pruneOlderThan(string $cutoff): int
    {
        $this->db->table('login_attempts')->where('created_at <', $cutoff)->delete();

        return (int) $this->db->affectedRows();
    }
}
