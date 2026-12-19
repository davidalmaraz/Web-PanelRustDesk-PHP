<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Etiquetas de la libreta de direcciones.
 */
class TagModel extends Model
{
    protected $table         = 'tags';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['user_id', 'name', 'color', 'created_at', 'updated_at'];
    protected $useTimestamps = false;

    public const DEFAULT_COLOR = 4280391411;

    /**
     * @param mixed $color
     */
    public static function normalizeColor($color): int
    {
        if (is_numeric($color)) {
            return max(0, (int) $color);
        }

        return self::DEFAULT_COLOR;
    }

    public function findById(int $id): ?array
    {
        $row = $this->db->table('tags')->where('id', $id)->get()->getRowArray();

        return $row ?: null;
    }

    public function findVisible(int $id, ?int $ownerId): ?array
    {
        $builder = $this->db->table('tags')->where('id', $id);

        if ($ownerId !== null) {
            $builder->where('user_id', $ownerId);
        }

        $row = $builder->get()->getRowArray();

        return $row ?: null;
    }

    public function findByName(int $userId, string $name): ?array
    {
        $row = $this->db->table('tags')
            ->where('user_id', $userId)
            ->where('name', $name)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    public function listByUser(int $userId): array
    {
        return $this->db->table('tags')
            ->where('user_id', $userId)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function listAll(): array
    {
        return $this->db->table('tags')
            ->orderBy('name', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Inserta o actualiza color si ya existe (user_id + name).
     */
    public function upsertTag(int $userId, string $name, int $color): void
    {
        $now      = gmdate('Y-m-d H:i:s');
        $existing = $this->findByName($userId, $name);

        if ($existing !== null) {
            $this->db->table('tags')->where('id', $existing['id'])->update([
                'color'      => $color,
                'updated_at' => $now,
            ]);

            return;
        }

        $this->db->table('tags')->insert([
            'user_id'    => $userId,
            'name'       => $name,
            'color'      => $color,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function createTag(int $userId, string $name, int $color): int
    {
        $now = gmdate('Y-m-d H:i:s');

        $this->db->table('tags')->insert([
            'user_id'    => $userId,
            'name'       => $name,
            'color'      => $color,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return (int) $this->db->insertID();
    }

    public function updateTag(int $id, string $name, int $color): void
    {
        $this->db->table('tags')->where('id', $id)->update([
            'name'       => $name,
            'color'      => $color,
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }

    public function updateColor(int $id, int $color): void
    {
        $this->db->table('tags')->where('id', $id)->update([
            'color'      => $color,
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }

    public function deleteTag(int $id): void
    {
        $this->db->table('tags')->where('id', $id)->delete();
    }

    /**
     * @param list<string> $names
     */
    public function deleteByNames(int $userId, array $names): void
    {
        if ($names === []) {
            return;
        }

        $this->db->table('tags')
            ->where('user_id', $userId)
            ->whereIn('name', $names)
            ->delete();
    }

    public function countForUser(int $userId): int
    {
        return (int) $this->db->table('tags')->where('user_id', $userId)->countAllResults();
    }
}
