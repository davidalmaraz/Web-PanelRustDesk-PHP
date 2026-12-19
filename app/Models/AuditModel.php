<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Auditoría: conexiones (audit_conns) y acciones (audit_actions).
 */
class AuditModel extends Model
{
    protected $table         = 'audit_conns';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'user_id', 'rustdesk_id', 'action', 'conn_id', 'session_id',
        'ip', 'uuid', 'raw', 'created_at',
    ];
    protected $useTimestamps = false;

    private static function rawJson(array $item): string
    {
        return (string) json_encode($item, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function insertConn(?int $userId, array $item, string $ipFallback = ''): void
    {
        $connId = null;

        if (isset($item['conn_id']) && is_numeric($item['conn_id'])) {
            $connId = (int) $item['conn_id'];
        }

        $ip = isset($item['ip']) && (string) $item['ip'] !== '' ? (string) $item['ip'] : $ipFallback;

        $this->db->table('audit_conns')->insert([
            'user_id'     => $userId,
            'rustdesk_id' => mb_substr((string) ($item['id'] ?? $item['rustdesk_id'] ?? ''), 0, 64),
            'action'      => mb_substr((string) ($item['action'] ?? ''), 0, 32),
            'conn_id'     => $connId,
            'session_id'  => mb_substr((string) ($item['session_id'] ?? ''), 0, 64),
            'ip'          => mb_substr($ip, 0, 45),
            'uuid'        => mb_substr((string) ($item['uuid'] ?? ''), 0, 128),
            'raw'         => self::rawJson($item),
            'created_at'  => gmdate('Y-m-d H:i:s'),
        ]);
    }

    public function insertAction(?int $userId, array $item, string $ipFallback = ''): void
    {
        $ip = isset($item['ip']) && (string) $item['ip'] !== '' ? (string) $item['ip'] : $ipFallback;

        $this->db->table('audit_actions')->insert([
            'user_id'     => $userId,
            'rustdesk_id' => mb_substr((string) ($item['id'] ?? $item['rustdesk_id'] ?? ''), 0, 64),
            'action'      => mb_substr((string) ($item['action'] ?? ''), 0, 64),
            'ip'          => mb_substr($ip, 0, 45),
            'uuid'        => mb_substr((string) ($item['uuid'] ?? ''), 0, 128),
            'raw'         => self::rawJson($item),
            'created_at'  => gmdate('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Restringe a auditorías de equipos del usuario (por rustdesk_id o uuid).
     */
    private function applyVisibility($builder, ?int $ownerId): void
    {
        if ($ownerId === null) {
            return;
        }

        $id = (int) $ownerId;

        // Subconsultas en arrays (Query Builder puro) para evitar SQL interpolado.
        $ridRows  = $this->db->table('devices')->select('rustdesk_id')->where('user_id', $id)->where('rustdesk_id !=', '')->get()->getResultArray();
        $uuidRows = $this->db->table('devices')->select('uuid')->where('user_id', $id)->where('uuid !=', '')->get()->getResultArray();
        $rids     = array_values(array_unique(array_column($ridRows, 'rustdesk_id')));
        $uuids    = array_values(array_unique(array_column($uuidRows, 'uuid')));

        if ($rids === [] && $uuids === []) {
            $builder->where('1 = 0', null, false);

            return;
        }

        $builder->groupStart();

        if ($rids !== []) {
            $builder->whereIn('rustdesk_id', $rids);
        }

        if ($uuids !== []) {
            if ($rids === []) {
                $builder->whereIn('uuid', $uuids);
            } else {
                $builder->orWhereIn('uuid', $uuids);
            }
        }

        $builder->groupEnd();
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function paginateForPanel(string $type, ?int $ownerId, string $q, int $page, int $perPage): array
    {
        $isConn  = $type !== 'action';
        $table   = $isConn ? 'audit_conns' : 'audit_actions';
        $builder = $this->db->table($table);

        $this->applyVisibility($builder, $ownerId);

        $q = trim($q);

        if ($q !== '') {
            $builder->groupStart()
                ->like('rustdesk_id', $q)
                ->orLike('action', $q)
                ->orLike('ip', $q)
                ->orLike('uuid', $q)
                ->groupEnd();
        }

        $total = (int) $builder->countAllResults(false);

        $rows = $builder
            ->orderBy('created_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->limit($perPage, max(0, ($page - 1) * $perPage))
            ->get()
            ->getResultArray();

        return [
            'items' => $this->attachDeviceAlias($rows, $ownerId),
            'total' => $total,
        ];
    }

    /**
     * Últimas auditorías mezclando conexiones y acciones.
     */
    public function recent(?int $ownerId, int $limit = 5): array
    {
        $items = [];

        foreach (['conn' => 'audit_conns', 'action' => 'audit_actions'] as $type => $table) {
            $builder = $this->db->table($table);
            $this->applyVisibility($builder, $ownerId);

            $rows = $builder
                ->orderBy('created_at', 'DESC')
                ->orderBy('id', 'DESC')
                ->limit($limit * 2)
                ->get()
                ->getResultArray();

            foreach ($rows as $row) {
                $row['_type'] = $type;
                $items[]      = $row;
            }
        }

        usort($items, static function (array $a, array $b): int {
            $cmp = strcmp((string) $b['created_at'], (string) $a['created_at']);

            if ($cmp !== 0) {
                return $cmp;
            }

            return (int) $b['id'] <=> (int) $a['id'];
        });

        $items = array_slice($items, 0, $limit);

        return $this->attachDeviceAlias($items, $ownerId);
    }

    public function countConnectionsToday(?int $ownerId): int
    {
        $builder = $this->db->table('audit_conns')
            ->where('created_at >=', gmdate('Y-m-d 00:00:00'));
        $this->applyVisibility($builder, $ownerId);

        return (int) $builder->countAllResults();
    }

    /**
     * Añade device_alias (alias del panel o, si está vacío, hostname).
     * Con $ownerId solo se resuelven equipos de ese usuario (admin: null = todos).
     */
    public function attachDeviceAlias(array $rows, ?int $ownerId = null): array
    {
        if ($rows === []) {
            return [];
        }

        $rids  = [];
        $uuids = [];

        foreach ($rows as $row) {
            if (! empty($row['rustdesk_id'])) {
                $rids[] = (string) $row['rustdesk_id'];
            }

            if (! empty($row['uuid'])) {
                $uuids[] = (string) $row['uuid'];
            }
        }

        $mapRid   = [];
        $mapUuid  = [];

        if ($rids !== []) {
            $builder = $this->db->table('devices')
                ->select('rustdesk_id, uuid, alias, hostname')
                ->whereIn('rustdesk_id', array_values(array_unique($rids)));

            if ($ownerId !== null) {
                $builder->where('user_id', $ownerId);
            }

            $devices = $builder->get()->getResultArray();

            foreach ($devices as $device) {
                $label = (string) $device['alias'] !== '' ? (string) $device['alias'] : (string) $device['hostname'];

                if ((string) $device['rustdesk_id'] !== '') {
                    $mapRid[(string) $device['rustdesk_id']] = $label;
                }
            }
        }

        if ($uuids !== []) {
            $builder = $this->db->table('devices')
                ->select('rustdesk_id, uuid, alias, hostname')
                ->whereIn('uuid', array_values(array_unique($uuids)));

            if ($ownerId !== null) {
                $builder->where('user_id', $ownerId);
            }

            $devices = $builder->get()->getResultArray();

            foreach ($devices as $device) {
                $label = (string) $device['alias'] !== '' ? (string) $device['alias'] : (string) $device['hostname'];

                if ((string) $device['uuid'] !== '') {
                    $mapUuid[(string) $device['uuid']] = $label;
                }
            }
        }

        foreach ($rows as &$row) {
            $alias = '';

            if (! empty($row['rustdesk_id']) && isset($mapRid[(string) $row['rustdesk_id']])) {
                $alias = $mapRid[(string) $row['rustdesk_id']];
            } elseif (! empty($row['uuid']) && isset($mapUuid[(string) $row['uuid']])) {
                $alias = $mapUuid[(string) $row['uuid']];
            }

            $row['device_alias'] = $alias;
        }
        unset($row);

        return $rows;
    }

    /**
     * Borra auditorías anteriores al corte.
     *
     * @return array{conns: int, actions: int}
     */
    public function pruneOlderThan(string $cutoff): array
    {
        $this->db->table('audit_conns')->where('created_at <', $cutoff)->delete();
        $conns = (int) $this->db->affectedRows();

        $this->db->table('audit_actions')->where('created_at <', $cutoff)->delete();
        $actions = (int) $this->db->affectedRows();

        return ['conns' => $conns, 'actions' => $actions];
    }
}
