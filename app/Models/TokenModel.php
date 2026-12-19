<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Tokens Bearer de la API RustDesk (se guarda solo sha256).
 */
class TokenModel extends Model
{
    protected $table         = 'auth_tokens';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'user_id', 'token_hash', 'my_id', 'uuid', 'platform',
        'expires_at', 'revoked', 'created_at', 'last_used_at',
    ];
    protected $useTimestamps = false;

    /**
     * Emite un token nuevo y devuelve el valor en claro (64 hex).
     */
    public function issue(int $userId, string $myId, string $uuid, string $platform, bool $autoLogin): string
    {
        $plain  = bin2hex(random_bytes(32));
        $now    = gmdate('Y-m-d H:i:s');
        $days   = $autoLogin ? 365 : 30;
        $expire = gmdate('Y-m-d H:i:s', time() + $days * 86400);

        $this->db->table('auth_tokens')->insert([
            'user_id'      => $userId,
            'token_hash'   => hash('sha256', $plain),
            'my_id'        => mb_substr($myId, 0, 64),
            'uuid'         => mb_substr($uuid, 0, 128),
            'platform'     => mb_substr($platform, 0, 64),
            'expires_at'   => $expire,
            'revoked'      => 0,
            'created_at'   => $now,
            'last_used_at' => null,
        ]);

        return $plain;
    }

    public function findValidByHash(string $hash): ?array
    {
        $row = $this->db->table('auth_tokens')
            ->where('token_hash', $hash)
            ->where('revoked', 0)
            ->get()
            ->getRowArray();

        if ($row === null) {
            return null;
        }

        $now = gmdate('Y-m-d H:i:s');

        if (! empty($row['expires_at']) && (string) $row['expires_at'] < $now) {
            return null;
        }

        return $row;
    }

    public function touch(int $id): void
    {
        $this->db->table('auth_tokens')->where('id', $id)->update([
            'last_used_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }

    public function revokeByHash(string $hash): void
    {
        $this->db->table('auth_tokens')
            ->where('token_hash', $hash)
            ->where('revoked', 0)
            ->update(['revoked' => 1]);
    }

    public function revokeByUserAndDevice(int $userId, string $myId, string $uuid): void
    {
        $this->db->table('auth_tokens')
            ->where('user_id', $userId)
            ->where('my_id', $myId)
            ->where('uuid', $uuid)
            ->where('revoked', 0)
            ->update(['revoked' => 1]);
    }

    public function revokeByDevice(?int $userId, string $myId, string $uuid): void
    {
        $builder = $this->db->table('auth_tokens')
            ->where('my_id', $myId)
            ->where('uuid', $uuid)
            ->where('revoked', 0);

        if ($userId !== null) {
            $builder->where('user_id', $userId);
        }

        $builder->update(['revoked' => 1]);
    }

    public function revokeAllForUser(int $userId): int
    {
        $this->db->table('auth_tokens')
            ->where('user_id', $userId)
            ->where('revoked', 0)
            ->update(['revoked' => 1]);

        return (int) $this->db->affectedRows();
    }

    /**
     * Borra tokens revocados o expirados.
     */
    public function prune(): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('auth_tokens')
            ->groupStart()
            ->where('revoked', 1)
            ->orGroupStart()
            ->where('expires_at IS NOT NULL', null, false)
            ->where('expires_at <', $now)
            ->groupEnd()
            ->groupEnd()
            ->delete();

        return (int) $this->db->affectedRows();
    }
}
