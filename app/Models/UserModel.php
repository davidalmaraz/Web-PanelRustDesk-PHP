<?php

namespace App\Models;

use CodeIgniter\Model;
use RuntimeException;
use Throwable;

/**
 * Usuarios del panel y de la API RustDesk.
 */
class UserModel extends Model
{
    protected $table         = 'users';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'username', 'password_hash', 'display_name', 'email', 'note',
        'status', 'is_admin', 'created_at', 'updated_at',
        'last_login_at', 'last_login_ip',
    ];
    protected $useTimestamps = false;

    public static function hashPassword(string $password): string
    {
        if (defined('PASSWORD_ARGON2ID')) {
            $hash = password_hash($password, PASSWORD_ARGON2ID);
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
        }

        if (! is_string($hash)) {
            throw new RuntimeException('No se pudo generar el hash de contraseña');
        }

        return $hash;
    }

    public function countUsers(): int
    {
        return (int) $this->db->table('users')->countAllResults();
    }

    /**
     * Administradores activos (opcionalmente excluyendo un id).
     */
    public function countActiveAdmins(?int $excludeId = null): int
    {
        $builder = $this->db->table('users')
            ->where('is_admin', 1)
            ->where('status', 1);

        if ($excludeId !== null) {
            $builder->where('id !=', $excludeId);
        }

        return (int) $builder->countAllResults();
    }

    public function findById(int $id): ?array
    {
        $row = $this->db->table('users')->where('id', $id)->get()->getRowArray();

        return $row ?: null;
    }

    public function findByUsername(string $username): ?array
    {
        $row = $this->db->table('users')->where('username', $username)->get()->getRowArray();

        return $row ?: null;
    }

    /**
     * Crea usuario + su fila en address_books con guid aleatorio.
     */
    public function createUser(array $data): int
    {
        $now  = gmdate('Y-m-d H:i:s');
        $hash = self::hashPassword((string) ($data['password'] ?? ''));

        $row = [
            'username'      => trim((string) ($data['username'] ?? '')),
            'password_hash' => $hash,
            'display_name'  => trim((string) ($data['display_name'] ?? '')),
            'email'         => trim((string) ($data['email'] ?? '')),
            'note'          => trim((string) ($data['note'] ?? '')),
            'status'        => isset($data['status']) ? (int) $data['status'] : 1,
            'is_admin'      => ! empty($data['is_admin']) ? 1 : 0,
            'created_at'    => $now,
            'updated_at'    => $now,
        ];

        $this->db->transBegin();

        try {
            $this->db->table('users')->insert($row);
            $userId = (int) $this->db->insertID();

            $this->db->table('address_books')->insert([
                'user_id'    => $userId,
                'guid'       => bin2hex(random_bytes(16)),
                'name'       => 'My address book',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }

        return $userId;
    }

    /**
     * Actualiza campos permitidos; si viene password, la rehashea.
     */
    public function updateUser(int $id, array $fields): void
    {
        $data = [];

        foreach (['username', 'display_name', 'email', 'note'] as $key) {
            if (array_key_exists($key, $fields)) {
                $data[$key] = trim((string) $fields[$key]);
            }
        }

        if (array_key_exists('status', $fields)) {
            $data['status'] = (int) $fields['status'];
        }

        if (array_key_exists('is_admin', $fields)) {
            $data['is_admin'] = ! empty($fields['is_admin']) ? 1 : 0;
        }

        if (array_key_exists('password', $fields) && $fields['password'] !== '' && $fields['password'] !== null) {
            $data['password_hash'] = self::hashPassword((string) $fields['password']);
        }

        if ($data === []) {
            return;
        }

        $data['updated_at'] = gmdate('Y-m-d H:i:s');
        $this->db->table('users')->where('id', $id)->update($data);
    }

    public function updateLastLogin(int $id, string $ip): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('users')->where('id', $id)->update([
            'last_login_at' => $now,
            'last_login_ip' => $ip,
            'updated_at'    => $now,
        ]);
    }

    /**
     * Elimina el usuario y sus datos asociados (peers, tags, libreta, tokens).
     */
    public function deleteUser(int $id): void
    {
        $this->db->transBegin();

        try {
            $this->db->table('auth_tokens')->where('user_id', $id)->delete();
            $this->db->table('peers')->where('user_id', $id)->delete();
            $this->db->table('tags')->where('user_id', $id)->delete();
            $this->db->table('address_books')->where('user_id', $id)->delete();
            $this->db->table('device_credentials')->where('created_by', $id)->update(['created_by' => null]);
            $this->db->table('devices')->where('user_id', $id)->update(['user_id' => null]);
            $this->db->table('users')->where('id', $id)->delete();
            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /**
     * Lista de usuarios con devices_count.
     */
    public function listWithDeviceCounts(): array
    {
        return $this->db->table('users')
            ->select('users.*, (SELECT COUNT(*) FROM devices d WHERE d.user_id = users.id) AS devices_count', false)
            ->orderBy('users.id', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function findWithDeviceCount(int $id): ?array
    {
        $row = $this->db->table('users')
            ->select('users.*, (SELECT COUNT(*) FROM devices d WHERE d.user_id = users.id) AS devices_count', false)
            ->where('users.id', $id)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }
}
