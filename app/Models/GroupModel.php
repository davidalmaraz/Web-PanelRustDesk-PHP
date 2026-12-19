<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Grupos de dispositivos y compartición con otros usuarios.
 */
class GroupModel extends Model
{
    protected $table         = 'device_groups';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['owner_id', 'name', 'note', 'created_at', 'updated_at'];
    protected $useTimestamps = false;

    // ------------------------------------------------------------------
    // Panel
    // ------------------------------------------------------------------

    /**
     * Grupos del panel: el admin ve todos; el usuario solo los suyos.
     *
     * @return list<array<string, mixed>>
     */
    public function listForPanel(int $userId, bool $isAdmin): array
    {
        $builder = $this->db->table('device_groups g')
            ->select('g.*, u.username AS owner_username')
            ->join('users u', 'u.id = g.owner_id', 'left')
            ->orderBy('g.name', 'ASC');

        if (! $isAdmin) {
            $builder->where('g.owner_id', $userId);
        }

        $rows = $builder->get()->getResultArray();

        if ($rows === []) {
            return [];
        }

        $ids      = array_map(static fn (array $r): int => (int) $r['id'], $rows);
        $peers    = $this->countMap('device_group_peers', 'group_id', $ids);
        $shares   = $this->countMap('device_group_shares', 'group_id', $ids);

        foreach ($rows as &$row) {
            $row['peers_count']  = $peers[(int) $row['id']] ?? 0;
            $row['shares_count'] = $shares[(int) $row['id']] ?? 0;
        }
        unset($row);

        return $rows;
    }

    /**
     * @param list<int> $ids
     *
     * @return array<int, int>
     */
    private function countMap(string $table, string $column, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $rows = $this->db->table($table)
            ->select($column . ' AS k, COUNT(*) AS c', false)
            ->whereIn($column, $ids)
            ->groupBy($column)
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['k']] = (int) $row['c'];
        }

        return $map;
    }

    public function findGroup(int $id): ?array
    {
        return $this->db->table('device_groups g')
            ->select('g.*, u.username AS owner_username')
            ->join('users u', 'u.id = g.owner_id', 'left')
            ->where('g.id', $id)
            ->limit(1)
            ->get()
            ->getRowArray();
    }

    public function canManage(?array $group, int $userId, bool $isAdmin): bool
    {
        if ($group === null) {
            return false;
        }

        return $isAdmin || (int) $group['owner_id'] === $userId;
    }

    public function nameExists(int $ownerId, string $name, ?int $exceptId = null): bool
    {
        $builder = $this->db->table('device_groups')
            ->where('owner_id', $ownerId)
            ->where('name', $name);

        if ($exceptId !== null) {
            $builder->where('id !=', $exceptId);
        }

        return $builder->countAllResults() > 0;
    }

    public function createGroup(int $ownerId, string $name, string $note): int
    {
        $now = gmdate('Y-m-d H:i:s');

        $this->db->table('device_groups')->insert([
            'owner_id'   => $ownerId,
            'name'       => $name,
            'note'       => $note,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return (int) $this->db->insertID();
    }

    public function updateGroup(int $id, string $name, string $note): void
    {
        $this->db->table('device_groups')->where('id', $id)->update([
            'name'       => $name,
            'note'       => $note,
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }

    public function deleteGroup(int $id): void
    {
        $this->db->transBegin();

        try {
            $this->db->table('device_group_peers')->where('group_id', $id)->delete();
            $this->db->table('device_group_shares')->where('group_id', $id)->delete();
            $this->db->table('device_groups')->where('id', $id)->delete();
            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /**
     * Detalle para el panel.
     *
     * @return array{peers: list<array<string,mixed>>, available_peers: list<array<string,mixed>>, shares: list<array<string,mixed>>, available_users: list<array<string,mixed>>}
     */
    public function detail(int $groupId, int $ownerId): array
    {
        $peers = $this->db->table('device_group_peers gp')
            ->select('p.*')
            ->join('peers p', 'p.id = gp.peer_id')
            ->where('gp.group_id', $groupId)
            ->orderBy('p.alias', 'ASC')
            ->orderBy('p.peer_id', 'ASC')
            ->get()
            ->getResultArray();

        $currentIds = array_map(static fn (array $r): int => (int) $r['id'], $peers);

        $availBuilder = $this->db->table('peers')->where('user_id', $ownerId)->orderBy('alias', 'ASC')->orderBy('peer_id', 'ASC');
        if ($currentIds !== []) {
            $availBuilder->whereNotIn('id', $currentIds);
        }
        $availablePeers = $availBuilder->get()->getResultArray();

        $shares = $this->db->table('device_group_shares s')
            ->select('s.user_id, s.rule, u.username, u.display_name')
            ->join('users u', 'u.id = s.user_id', 'left')
            ->where('s.group_id', $groupId)
            ->orderBy('u.username', 'ASC')
            ->get()
            ->getResultArray();

        $sharedIds = array_map(static fn (array $r): int => (int) $r['user_id'], $shares);

        $availableUsers = $this->shareCandidates($ownerId, $sharedIds);

        return [
            'peers'           => $peers,
            'available_peers' => $availablePeers,
            'shares'          => $shares,
            'available_users' => $availableUsers,
        ];
    }

    /**
     * Reemplaza los peers del grupo, validando que pertenecen al dueño.
     *
     * @param list<int> $peerIds
     */
    public function setPeers(int $groupId, int $ownerId, array $peerIds): int
    {
        $peerIds = array_values(array_unique(array_filter(array_map('intval', $peerIds))));

        $valid = [];
        if ($peerIds !== []) {
            $rows = $this->db->table('peers')
                ->select('id')
                ->where('user_id', $ownerId)
                ->whereIn('id', $peerIds)
                ->get()
                ->getResultArray();
            $valid = array_map(static fn (array $r): int => (int) $r['id'], $rows);
        }

        $this->db->transBegin();

        try {
            $this->db->table('device_group_peers')->where('group_id', $groupId)->delete();

            if ($valid !== []) {
                $batch = [];
                foreach ($valid as $pid) {
                    $batch[] = ['group_id' => $groupId, 'peer_id' => $pid];
                }
                $this->db->table('device_group_peers')->insertBatch($batch);
            }

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }

        return count($valid);
    }

    public function upsertShare(int $groupId, int $userId, int $rule): void
    {
        $existing = $this->db->table('device_group_shares')
            ->where('group_id', $groupId)
            ->where('user_id', $userId)
            ->countAllResults() > 0;

        if ($existing) {
            $this->db->table('device_group_shares')
                ->where('group_id', $groupId)
                ->where('user_id', $userId)
                ->update(['rule' => $rule]);

            return;
        }

        $this->db->table('device_group_shares')->insert([
            'group_id'   => $groupId,
            'user_id'    => $userId,
            'rule'       => $rule,
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }

    public function removeShare(int $groupId, int $userId): void
    {
        $this->db->table('device_group_shares')
            ->where('group_id', $groupId)
            ->where('user_id', $userId)
            ->delete();
    }

    /**
     * Usuarios activos a los que se puede compartir (sin el dueño).
     *
     * @param list<int> $excludeIds
     *
     * @return list<array<string,mixed>>
     */
    public function shareCandidates(int $ownerId, array $excludeIds = []): array
    {
        $builder = $this->db->table('users')
            ->select('id, username, display_name')
            ->where('status', 1)
            ->where('id !=', $ownerId)
            ->orderBy('username', 'ASC');

        if ($excludeIds !== []) {
            $builder->whereNotIn('id', $excludeIds);
        }

        return $builder->get()->getResultArray();
    }

    // ------------------------------------------------------------------
    // API del cliente RustDesk
    // ------------------------------------------------------------------

    /**
     * IDs de grupos accesibles: propios + compartidos (admin: todos).
     *
     * @return list<int>
     */
    public function accessibleGroupIds(int $userId, bool $isAdmin): array
    {
        if ($isAdmin) {
            $rows = $this->db->table('device_groups')->select('id')->get()->getResultArray();

            return array_map(static fn (array $r): int => (int) $r['id'], $rows);
        }

        $own = $this->db->table('device_groups')->select('id')->where('owner_id', $userId)->get()->getResultArray();
        $ids = array_map(static fn (array $r): int => (int) $r['id'], $own);

        $shared = $this->db->table('device_group_shares')
            ->select('group_id')
            ->where('user_id', $userId)
            ->get()
            ->getResultArray();

        foreach ($shared as $row) {
            $id = (int) $row['group_id'];
            if (! in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    /**
     * @return array{items: list<array<string,mixed>>, total: int}
     */
    public function accessibleGroups(int $userId, bool $isAdmin, int $page, int $perPage): array
    {
        $ids = $this->accessibleGroupIds($userId, $isAdmin);

        if ($ids === []) {
            return ['items' => [], 'total' => 0];
        }

        $rows = $this->db->table('device_groups g')
            ->select('g.id, g.name, g.note, g.owner_id, u.username AS owner_username')
            ->join('users u', 'u.id = g.owner_id', 'left')
            ->whereIn('g.id', $ids)
            ->orderBy('g.name', 'ASC')
            ->get()
            ->getResultArray();

        $total = count($rows);
        $slice = array_slice($rows, max(0, ($page - 1) * $perPage), $perPage);

        return ['items' => $slice, 'total' => $total];
    }

    /**
     * @return array{items: list<array<string,mixed>>, total: int}
     */
    public function accessiblePeers(int $userId, bool $isAdmin, int $page, int $perPage): array
    {
        $ids = $this->accessibleGroupIds($userId, $isAdmin);

        if ($ids === []) {
            return ['items' => [], 'total' => 0];
        }

        $rows = $this->db->table('device_group_peers gp')
            ->select('p.*, g.name AS group_name, u.username AS owner_username')
            ->join('peers p', 'p.id = gp.peer_id')
            ->join('device_groups g', 'g.id = gp.group_id')
            ->join('users u', 'u.id = g.owner_id', 'left')
            ->whereIn('gp.group_id', $ids)
            ->orderBy('g.name', 'ASC')
            ->orderBy('p.alias', 'ASC')
            ->get()
            ->getResultArray();

        $seen = [];
        $out  = [];

        foreach ($rows as $row) {
            $rid = (string) $row['peer_id'];
            if ($rid === '' || isset($seen[$rid])) {
                continue;
            }
            $seen[$rid] = true;

            $out[] = [
                'id'                 => $rid,
                'info'               => [
                    'username'    => (string) $row['username'],
                    'os'          => (string) $row['platform'],
                    'device_name' => (string) $row['hostname'],
                ],
                'status'             => 1,
                'user'               => (string) ($row['owner_username'] ?? ''),
                'user_name'          => (string) $row['username'],
                'device_group_name'  => (string) $row['group_name'],
                'note'               => (string) ($row['note'] ?? ''),
            ];
        }

        $total = count($out);
        $items = array_slice($out, max(0, ($page - 1) * $perPage), $perPage);

        return ['items' => $items, 'total' => $total];
    }

    /**
     * Usuarios visibles para la pestaña Grupos del cliente.
     *
     * @return list<array<string,mixed>>
     */
    public function accessibleUsers(int $userId, bool $isAdmin): array
    {
        $ids = [$userId];

        if ($isAdmin) {
            $rows = $this->db->table('users')->select('id')->where('status', 1)->get()->getResultArray();
            $ids  = array_map(static fn (array $r): int => (int) $r['id'], $rows);
        } else {
            // Dueños de grupos compartidos conmigo.
            $owners = $this->db->table('device_group_shares s')
                ->select('g.owner_id')
                ->join('device_groups g', 'g.id = s.group_id')
                ->where('s.user_id', $userId)
                ->get()
                ->getResultArray();

            // Usuarios con los que comparto mis grupos.
            $recipients = $this->db->table('device_group_shares s')
                ->select('s.user_id')
                ->join('device_groups g', 'g.id = s.group_id')
                ->where('g.owner_id', $userId)
                ->get()
                ->getResultArray();

            foreach (array_merge($owners, $recipients) as $row) {
                $id = (int) ($row['owner_id'] ?? $row['user_id'] ?? 0);
                if ($id > 0 && ! in_array($id, $ids, true)) {
                    $ids[] = $id;
                }
            }
        }

        if ($ids === []) {
            return [];
        }

        $users = $this->db->table('users')
            ->select('id, username, display_name, email, note, status, is_admin')
            ->whereIn('id', $ids)
            ->where('status', 1)
            ->orderBy('username', 'ASC')
            ->get()
            ->getResultArray();

        return $users;
    }
}
