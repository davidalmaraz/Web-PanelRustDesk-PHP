<?php

namespace App\Models;

use CodeIgniter\Model;
use Throwable;

/**
 * Libretas de direcciones (una personal por usuario).
 */
class AddressBookModel extends Model
{
    protected $table         = 'address_books';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['user_id', 'guid', 'name', 'created_at', 'updated_at'];
    protected $useTimestamps = false;

    public function findByUser(int $userId): ?array
    {
        $row = $this->db->table('address_books')
            ->where('user_id', $userId)
            ->orderBy('id', 'ASC')
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    public function findByGuid(string $guid): ?array
    {
        $row = $this->db->table('address_books')
            ->where('guid', $guid)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    /**
     * Devuelve la libreta del usuario; la crea si no existe.
     */
    public function ensureForUser(int $userId, string $name = 'My address book'): array
    {
        $existing = $this->findByUser($userId);

        if ($existing !== null) {
            return $existing;
        }

        $now = gmdate('Y-m-d H:i:s');
        $row = [
            'user_id'    => $userId,
            'guid'       => bin2hex(random_bytes(16)),
            'name'       => $name,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        try {
            $this->db->table('address_books')->insert($row);

            return array_merge($row, ['id' => (int) $this->db->insertID()]);
        } catch (Throwable $e) {
            // Carrera con otra petición: si ya existe (uk_ab_user), se relee.
            $existing = $this->findByUser($userId);

            if ($existing !== null) {
                return $existing;
            }

            throw $e;
        }
    }

    public function deleteByUser(int $userId): void
    {
        $this->db->table('address_books')->where('user_id', $userId)->delete();
    }
}
