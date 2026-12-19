<?php

namespace App\Models;

use CodeIgniter\Model;
use Throwable;

/**
 * Equipos RustDesk (heartbeat, sysinfo, login y administración).
 */
class DeviceModel extends Model
{
    protected $table         = 'devices';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'rustdesk_id', 'uuid', 'user_id', 'alias', 'client_name', 'notes',
        'hostname', 'username', 'os', 'cpu', 'memory', 'version',
        'last_ip', 'raw', 'first_seen_at', 'last_seen_at', 'created_at', 'updated_at',
    ];
    protected $useTimestamps = false;

    public static function normalizeUuid(string $uuid, string $rustdeskId): string
    {
        $uuid = trim($uuid);

        if ($uuid !== '') {
            return mb_substr($uuid, 0, 128);
        }

        $rustdeskId = trim($rustdeskId);

        if ($rustdeskId !== '') {
            return 'rid-' . mb_substr($rustdeskId, 0, 120);
        }

        return '';
    }

    public function findById(int $id): ?array
    {
        $row = $this->db->table('devices')->where('id', $id)->get()->getRowArray();

        return $row ?: null;
    }

    public function findByUuid(string $uuid): ?array
    {
        $row = $this->db->table('devices')->where('uuid', $uuid)->get()->getRowArray();

        return $row ?: null;
    }

    /**
     * Upsert por uuid al iniciar sesión un cliente RustDesk.
     */
    public function upsertFromLogin(int $userId, string $rustdeskId, string $uuid, string $ip): void
    {
        $uuid = self::normalizeUuid($uuid, $rustdeskId);

        if ($uuid === '') {
            return;
        }

        $now      = gmdate('Y-m-d H:i:s');
        $existing = $this->findByUuid($uuid);
        $rid      = mb_substr(trim($rustdeskId), 0, 64);
        $ip       = mb_substr($ip, 0, 45);

        if ($existing !== null) {
            $update = [
                'user_id'      => $userId,
                'last_ip'      => $ip,
                'last_seen_at' => $now,
                'updated_at'   => $now,
            ];

            if ($rid !== '') {
                $update['rustdesk_id'] = $rid;
            }

            $this->db->table('devices')->where('id', $existing['id'])->update($update);

            return;
        }

        $this->db->table('devices')->insert([
            'uuid'          => $uuid,
            'rustdesk_id'   => $rid,
            'user_id'       => $userId,
            'last_ip'       => $ip,
            'first_seen_at' => $now,
            'last_seen_at'  => $now,
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);
    }

    /**
     * Heartbeat: upsert mínimo por uuid.
     */
    public function upsertFromHeartbeat(string $rustdeskId, string $uuid, string $ip): void
    {
        $uuid = self::normalizeUuid($uuid, $rustdeskId);

        if ($uuid === '') {
            return;
        }

        $now      = gmdate('Y-m-d H:i:s');
        $existing = $this->findByUuid($uuid);
        $rid      = mb_substr(trim($rustdeskId), 0, 64);
        $ip       = mb_substr($ip, 0, 45);

        if ($existing !== null) {
            $update = [
                'last_seen_at' => $now,
                'last_ip'      => $ip,
                'updated_at'   => $now,
            ];

            if ($rid !== '' && (string) $existing['rustdesk_id'] === '') {
                $update['rustdesk_id'] = $rid;
            }

            $this->db->table('devices')->where('id', $existing['id'])->update($update);

            return;
        }

        $this->db->table('devices')->insert([
            'uuid'          => $uuid,
            'rustdesk_id'   => $rid,
            'last_ip'       => $ip,
            'first_seen_at' => $now,
            'last_seen_at'  => $now,
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);
    }

    /**
     * Sysinfo: upsert por uuid guardando raw completo y campos extraídos.
     */
    public function upsertFromSysinfo(array $data, string $raw, string $ip): void
    {
        $rid  = trim((string) ($data['id'] ?? $data['rustdesk_id'] ?? ''));
        $uuid = self::normalizeUuid((string) ($data['uuid'] ?? ''), $rid);

        if ($uuid === '') {
            return;
        }

        $now      = gmdate('Y-m-d H:i:s');
        $existing = $this->findByUuid($uuid);
        $ip       = mb_substr($ip, 0, 45);
        $raw      = $raw !== '' ? $raw : (string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $fields = [];

        if ($rid !== '') {
            $fields['rustdesk_id'] = mb_substr($rid, 0, 64);
        }

        if (array_key_exists('version', $data) || array_key_exists('ver', $data)) {
            $fields['version'] = mb_substr((string) ($data['version'] ?? $data['ver'] ?? ''), 0, 32);
        }

        if (array_key_exists('hostname', $data)) {
            $fields['hostname'] = mb_substr((string) $data['hostname'], 0, 190);
        }

        if (array_key_exists('username', $data)) {
            $fields['username'] = mb_substr((string) $data['username'], 0, 128);
        }

        if (array_key_exists('OS', $data) || array_key_exists('os', $data)) {
            $fields['os'] = mb_substr((string) ($data['OS'] ?? $data['os'] ?? ''), 0, 190);
        }

        if (array_key_exists('cpu', $data)) {
            $fields['cpu'] = mb_substr((string) $data['cpu'], 0, 190);
        }

        if (array_key_exists('memory', $data)) {
            $memory = $data['memory'];
            $fields['memory'] = is_numeric($memory) ? max(0, (int) $memory) : null;
        }

        $fields['raw']           = $raw;
        $fields['last_ip']       = $ip;
        $fields['last_seen_at']  = $now;
        $fields['updated_at']    = $now;

        if ($existing !== null) {
            $this->db->table('devices')->where('id', $existing['id'])->update($fields);

            return;
        }

        $fields['uuid']          = $uuid;
        $fields['first_seen_at'] = $now;
        $fields['created_at']    = $now;

        $this->db->table('devices')->insert($fields);
    }

    // ------------------------------------------------------------------
    // Consultas del panel
    // ------------------------------------------------------------------

    public function findVisible(int $id, ?int $ownerId): ?array
    {
        $builder = $this->db->table('devices')->where('id', $id);

        if ($ownerId !== null) {
            $builder->where('user_id', $ownerId);
        }

        $row = $builder->get()->getRowArray();

        return $row ?: null;
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function paginateForPanel(?int $ownerId, string $q, string $status, int $page, int $perPage, int $threshold): array
    {
        $builder = $this->db->table('devices');

        if ($ownerId !== null) {
            $builder->where('user_id', $ownerId);
        }

        $q = trim($q);

        if ($q !== '') {
            $builder->groupStart()
                ->like('rustdesk_id', $q)
                ->orLike('uuid', $q)
                ->orLike('alias', $q)
                ->orLike('hostname', $q)
                ->orLike('username', $q)
                ->orLike('client_name', $q)
                ->orLike('last_ip', $q)
                ->orLike('os', $q)
                ->groupEnd();
        }

        $cutoff = gmdate('Y-m-d H:i:s', time() - max(1, $threshold));

        if ($status === 'online') {
            $builder->where('last_seen_at >=', $cutoff);
        } elseif ($status === 'offline') {
            $builder->groupStart()
                ->where('last_seen_at', null)
                ->orWhere('last_seen_at <', $cutoff)
                ->groupEnd();
        }

        $total = (int) $builder->countAllResults(false);

        $rows = $builder
            ->orderBy('last_seen_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->limit($perPage, max(0, ($page - 1) * $perPage))
            ->get()
            ->getResultArray();

        return [
            'items' => $this->hydrate($rows, $ownerId),
            'total' => $total,
        ];
    }

    /**
     * Últimos equipos vistos.
     */
    public function recentForPanel(?int $ownerId, int $limit): array
    {
        $builder = $this->db->table('devices');

        if ($ownerId !== null) {
            $builder->where('user_id', $ownerId);
        }

        $rows = $builder
            ->orderBy('last_seen_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();

        return $this->hydrate($rows, $ownerId);
    }

    public function maxLastSeen(?int $ownerId): ?string
    {
        $builder = $this->db->table('devices')->selectMax('last_seen_at', 'max_seen');

        if ($ownerId !== null) {
            $builder->where('user_id', $ownerId);
        }

        $row = $builder->get()->getRowArray();

        return isset($row['max_seen']) && $row['max_seen'] !== null ? (string) $row['max_seen'] : null;
    }

    /**
     * Equipos con ID de RustDesk para importarlos a la libreta (sin hidratar).
     *
     * @return list<array<string, mixed>>
     */
    public function allForImport(?int $ownerId, int $limit = 500): array
    {
        $builder = $this->db->table('devices')
            ->select('id, rustdesk_id, alias, hostname, username, os, notes')
            ->where('rustdesk_id !=', '');

        if ($ownerId !== null) {
            $builder->where('user_id', $ownerId);
        }

        return $builder
            ->orderBy('last_seen_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    public function updateDevice(int $id, array $fields): void
    {
        $data = [];

        foreach (['alias', 'client_name'] as $key) {
            if (array_key_exists($key, $fields)) {
                $data[$key] = mb_substr(trim((string) $fields[$key]), 0, 190);
            }
        }

        if (array_key_exists('notes', $fields)) {
            $data['notes'] = $fields['notes'] === null ? null : (string) $fields['notes'];
        }

        if ($data === []) {
            return;
        }

        $data['updated_at'] = gmdate('Y-m-d H:i:s');
        $this->db->table('devices')->where('id', $id)->update($data);
    }

    /**
     * Elimina un equipo y sus credenciales.
     * Con $credentialOwner solo borra las credenciales de ese usuario. El llamador
     * debe comprobar antes hasForeignCredentials() para no destruir secretos ajenos.
     */
    public function deleteDevice(int $id, ?int $credentialOwner = null): void
    {
        $this->db->transBegin();

        try {
            $builder = $this->db->table('device_credentials')->where('device_id', $id);

            if ($credentialOwner !== null) {
                $builder->where('user_id', $credentialOwner);
            }

            $builder->delete();
            $this->db->table('devices')->where('id', $id)->delete();
            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /**
     * ¿El equipo guarda credenciales de otro usuario (o sin dueño)?
     */
    public function hasForeignCredentials(int $deviceId, int $ownerId): bool
    {
        return $this->db->table('device_credentials')
            ->where('device_id', $deviceId)
            ->groupStart()
                ->where('user_id IS NULL', null, false)
                ->orWhere('user_id !=', $ownerId)
            ->groupEnd()
            ->countAllResults() > 0;
    }

    /**
     * Añade credentials_count y user a cada fila.
     * Con $credentialOwner solo cuentan las credenciales de ese usuario (null = todas).
     */
    public function hydrate(array $rows, ?int $credentialOwner = null): array
    {
        if ($rows === []) {
            return [];
        }

        $deviceIds = array_map(static fn (array $r): int => (int) $r['id'], $rows);
        $userIds   = array_values(array_unique(array_filter(array_map(
            static fn (array $r): int => (int) ($r['user_id'] ?? 0),
            $rows
        ))));

        $counts   = [];
        $credQuery = $this->db->table('device_credentials')
            ->select('device_id, COUNT(*) AS c')
            ->whereIn('device_id', $deviceIds);

        if ($credentialOwner !== null) {
            $credQuery->where('user_id', $credentialOwner);
        }

        $credRows = $credQuery
            ->groupBy('device_id')
            ->get()
            ->getResultArray();

        foreach ($credRows as $credRow) {
            $counts[(int) $credRow['device_id']] = (int) $credRow['c'];
        }

        $users = [];
        if ($userIds !== []) {
            $userRows = $this->db->table('users')
                ->select('id, username, display_name')
                ->whereIn('id', $userIds)
                ->get()
                ->getResultArray();

            foreach ($userRows as $userRow) {
                $users[(int) $userRow['id']] = $userRow;
            }
        }

        foreach ($rows as &$row) {
            $row['credentials_count'] = $counts[(int) $row['id']] ?? 0;
            $uid = (int) ($row['user_id'] ?? 0);
            $row['user'] = $uid > 0 && isset($users[$uid]) ? $users[$uid] : null;
        }
        unset($row);

        return $rows;
    }
}
