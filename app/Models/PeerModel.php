<?php

namespace App\Models;

use CodeIgniter\Model;
use Throwable;

/**
 * Peers de la libreta de direcciones.
 */
class PeerModel extends Model
{
    protected $table         = 'peers';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'user_id', 'ab_guid', 'peer_id', 'hash', 'username', 'hostname', 'platform',
        'alias', 'tags', 'note', 'login_name', 'device_group_name',
        'force_always_relay', 'rdp_port', 'rdp_username', 'raw',
        'created_at', 'updated_at',
    ];
    protected $useTimestamps = false;

    /**
     * @param mixed $tags
     *
     * @return list<string>
     */
    public static function normalizeTags($tags): array
    {
        if (is_string($tags)) {
            $decoded = json_decode($tags, true);
            $tags    = is_array($decoded) ? $decoded : [];
        }

        if (! is_array($tags)) {
            return [];
        }

        $out = [];

        foreach ($tags as $tag) {
            if (! is_scalar($tag)) {
                continue;
            }

            $name = trim((string) $tag);

            if ($name !== '' && ! in_array($name, $out, true)) {
                $out[] = mb_substr($name, 0, 64);
            }
        }

        return $out;
    }

    /**
     * @param mixed $value
     *
     * @return list<string>
     */
    public static function decodeTags($value): array
    {
        if (is_array($value)) {
            return self::normalizeTags($value);
        }

        if ($value === null || $value === '') {
            return [];
        }

        return self::normalizeTags((string) $value);
    }

    /**
     * @param list<string> $tags
     */
    private static function encodeTags(array $tags): string
    {
        return (string) json_encode(array_values($tags), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private static function encodeRaw(array $data): string
    {
        return (string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private static function normalizePeer(array $peer): array
    {
        $note = null;

        if (array_key_exists('note', $peer) && $peer['note'] !== null) {
            $note = (string) $peer['note'];
        }

        return [
            'peer_id'           => mb_substr(trim((string) ($peer['id'] ?? $peer['peer_id'] ?? '')), 0, 64),
            'hash'              => mb_substr((string) ($peer['hash'] ?? ''), 0, 255),
            'username'          => mb_substr((string) ($peer['username'] ?? ''), 0, 128),
            'hostname'          => mb_substr((string) ($peer['hostname'] ?? ''), 0, 190),
            'platform'          => mb_substr((string) ($peer['platform'] ?? ''), 0, 64),
            'alias'             => mb_substr((string) ($peer['alias'] ?? ''), 0, 190),
            'tags'              => self::encodeTags(self::normalizeTags($peer['tags'] ?? [])),
            'note'              => $note,
            'login_name'        => mb_substr((string) ($peer['login_name'] ?? ''), 0, 128),
            'device_group_name' => mb_substr((string) ($peer['device_group_name'] ?? ''), 0, 128),
            'force_always_relay' => ! empty($peer['force_always_relay']) ? 1 : 0,
            'rdp_port'          => mb_substr((string) ($peer['rdp_port'] ?? ''), 0, 16),
            'rdp_username'      => mb_substr((string) ($peer['rdp_username'] ?? ''), 0, 128),
        ];
    }

    public function findById(int $id): ?array
    {
        $row = $this->db->table('peers')->where('id', $id)->get()->getRowArray();

        return $row ?: null;
    }

    public function findVisible(int $id, ?int $ownerId): ?array
    {
        $builder = $this->db->table('peers')->where('id', $id);

        if ($ownerId !== null) {
            $builder->where('user_id', $ownerId);
        }

        $row = $builder->get()->getRowArray();

        return $row ?: null;
    }

    public function findByUserAndPeerId(int $userId, string $peerId): ?array
    {
        $row = $this->db->table('peers')
            ->where('user_id', $userId)
            ->where('peer_id', $peerId)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    /**
     * Añade a la libreta personal el equipo indicado.
     * Si ya existe, solo completa metadatos vacíos: nunca pisa alias, etiquetas, nota ni hash.
     *
     * @param array<string, mixed> $device Fila de la tabla `devices`
     *
     * @return array{peer_id: string, created: bool}
     */
    public function ensurePeerFromDevice(int $userId, array $device, ?string $guid = null): array
    {
        $peerId = mb_substr(trim((string) ($device['rustdesk_id'] ?? '')), 0, 64);

        if ($peerId === '') {
            return ['peer_id' => '', 'created' => false];
        }

        if ($guid === null || $guid === '') {
            $book = (new AddressBookModel())->ensureForUser($userId);
            $guid = (string) ($book['guid'] ?? '');
        }

        $existing = $this->findByUserAndPeerId($userId, $peerId);
        $hostname = mb_substr(trim((string) ($device['hostname'] ?? '')), 0, 190);
        $alias    = mb_substr(trim((string) ($device['alias'] ?? '')), 0, 190);
        $username = mb_substr(trim((string) ($device['username'] ?? '')), 0, 128);
        $platform = self::platformFromOs((string) ($device['os'] ?? ''));

        if ($existing !== null) {
            $update = [];
            $merge  = [];

            if (trim((string) $existing['alias']) === '' && ($alias !== '' || $hostname !== '')) {
                $update['alias'] = $merge['alias'] = $alias !== '' ? $alias : $hostname;
            }

            if (trim((string) $existing['hostname']) === '' && $hostname !== '') {
                $update['hostname'] = $merge['hostname'] = $hostname;
            }

            if (trim((string) $existing['username']) === '' && $username !== '') {
                $update['username'] = $merge['username'] = $username;
            }

            if (trim((string) $existing['platform']) === '' && $platform !== '') {
                $update['platform'] = $merge['platform'] = $platform;
            }

            if ($update !== []) {
                $update['raw']        = self::mergeRaw($existing['raw'] ?? null, $merge);
                $update['updated_at'] = gmdate('Y-m-d H:i:s');
                $this->db->table('peers')->where('id', $existing['id'])->update($update);
            }

            return ['peer_id' => $peerId, 'created' => false];
        }

        $this->upsertPeer($userId, $guid, [
            'id'       => $peerId,
            'hash'     => '',
            'username' => $username,
            'hostname' => $hostname,
            'platform' => $platform,
            'alias'    => $alias !== '' ? $alias : $hostname,
            'tags'     => [],
        ]);

        return ['peer_id' => $peerId, 'created' => true];
    }

    private static function platformFromOs(string $os): string
    {
        $os = mb_strtolower($os);

        if (str_contains($os, 'windows')) {
            return 'Windows';
        }

        if (str_contains($os, 'android')) {
            return 'Android';
        }

        if (str_contains($os, 'mac') || str_contains($os, 'os x') || str_contains($os, 'darwin')) {
            return 'Mac OS';
        }

        if (str_contains($os, 'linux')) {
            return 'Linux';
        }

        return '';
    }

    /**
     * Upsert por (user_id, peer_id) para la libreta nueva.
     */
    public function upsertPeer(int $userId, string $guid, array $peer): bool
    {
        $norm   = self::normalizePeer($peer);
        $peerId = $norm['peer_id'];

        if ($peerId === '') {
            return false;
        }

        $now      = gmdate('Y-m-d H:i:s');
        $existing = $this->findByUserAndPeerId($userId, $peerId);
        $raw      = self::encodeRaw($peer);

        if ($existing !== null) {
            $data                = $norm;
            $data['ab_guid']     = $guid;
            $data['raw']         = $raw;
            $data['updated_at']  = $now;
            $this->db->table('peers')->where('id', $existing['id'])->update($data);

            return true;
        }

        $data                = $norm;
        $data['user_id']     = $userId;
        $data['ab_guid']     = $guid;
        $data['raw']         = $raw;
        $data['created_at']  = $now;
        $data['updated_at']  = $now;
        $this->db->table('peers')->insert($data);

        return true;
    }

    /**
     * Actualiza solo los campos enviados (libreta nueva).
     */
    public function updatePeerPartial(int $userId, string $peerId, array $fields): bool
    {
        $existing = $this->findByUserAndPeerId($userId, $peerId);

        if ($existing === null) {
            return false;
        }

        $update = [];
        $merge  = [];

        if (array_key_exists('alias', $fields)) {
            $update['alias'] = $merge['alias'] = mb_substr((string) $fields['alias'], 0, 190);
        }

        if (array_key_exists('note', $fields)) {
            $update['note'] = $merge['note'] = $fields['note'] === null ? null : (string) $fields['note'];
        }

        if (array_key_exists('tags', $fields)) {
            $tags = self::normalizeTags($fields['tags']);
            $update['tags'] = $merge['tags'] = self::encodeTags($tags);
            $merge['tags']  = $tags;
        }

        foreach (['hash', 'username', 'hostname', 'platform'] as $key) {
            if (array_key_exists($key, $fields)) {
                $limit          = $key === 'hash' ? 255 : ($key === 'hostname' ? 190 : ($key === 'platform' ? 64 : 128));
                $update[$key]   = $merge[$key] = mb_substr((string) $fields[$key], 0, $limit);
            }
        }

        foreach (['login_name', 'device_group_name', 'rdp_port', 'rdp_username'] as $key) {
            if (array_key_exists($key, $fields)) {
                $limit        = $key === 'rdp_port' ? 16 : 128;
                $update[$key] = $merge[$key] = mb_substr((string) $fields[$key], 0, $limit);
            }
        }

        if (array_key_exists('force_always_relay', $fields)) {
            $update['force_always_relay'] = $merge['force_always_relay'] = ! empty($fields['force_always_relay']) ? 1 : 0;
        }

        if ($update === []) {
            return true;
        }

        $update['raw']        = self::mergeRaw($existing['raw'] ?? null, $merge);
        $update['updated_at'] = gmdate('Y-m-d H:i:s');

        $this->db->table('peers')->where('id', $existing['id'])->update($update);

        return true;
    }

    /**
     * Edición desde el panel (alias, note, tags).
     */
    public function updatePanelPeer(int $id, array $fields): void
    {
        $existing = $this->findById($id);

        if ($existing === null) {
            return;
        }

        $update = [];
        $merge  = [];

        if (array_key_exists('alias', $fields)) {
            $update['alias'] = $merge['alias'] = mb_substr(trim((string) $fields['alias']), 0, 190);
        }

        if (array_key_exists('note', $fields)) {
            $update['note'] = $merge['note'] = $fields['note'] === null ? null : (string) $fields['note'];
        }

        if (array_key_exists('tags', $fields)) {
            $tags = self::normalizeTags($fields['tags']);
            $update['tags'] = self::encodeTags($tags);
            $merge['tags']  = $tags;
        }

        if ($update === []) {
            return;
        }

        $update['raw']        = self::mergeRaw($existing['raw'] ?? null, $merge);
        $update['updated_at'] = gmdate('Y-m-d H:i:s');

        $this->db->table('peers')->where('id', $id)->update($update);
    }

    private static function mergeRaw(?string $raw, array $merge): string
    {
        $base = [];

        if ($raw !== null && $raw !== '') {
            $decoded = json_decode($raw, true);

            if (is_array($decoded) && ! array_is_list($decoded)) {
                $base = $decoded;
            }
        }

        foreach ($merge as $key => $value) {
            $base[$key] = $value;
        }

        return self::encodeRaw($base);
    }

    /**
     * Reemplazo total de peers y tags del usuario (legacy POST).
     *
     * @param list<string>          $tags
     * @param array<string, mixed>  $tagColors
     */
    public function replaceAllForUser(int $userId, string $guid, array $peers, array $tags, array $tagColors): void
    {
        $now = gmdate('Y-m-d H:i:s');

        $this->db->transBegin();

        try {
            $this->db->table('peers')->where('user_id', $userId)->delete();
            $this->db->table('tags')->where('user_id', $userId)->delete();

            foreach (self::normalizeTags($tags) as $tagName) {
                $color = $tagColors[$tagName] ?? 4280391411;
                $color = is_numeric($color) ? max(0, (int) $color) : 4280391411;

                $this->db->table('tags')->insert([
                    'user_id'    => $userId,
                    'name'       => $tagName,
                    'color'      => $color,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $seen = [];

            foreach ($peers as $peer) {
                if (! is_array($peer)) {
                    continue;
                }

                $norm   = self::normalizePeer($peer);
                $peerId = $norm['peer_id'];

                // Deduplica por peer_id: el legacy puede enviar repetidos y
                // uk_peer_user provocaría un 500.
                if ($peerId === '' || isset($seen[$peerId])) {
                    continue;
                }

                $seen[$peerId] = true;

                $norm['user_id']    = $userId;
                $norm['ab_guid']    = $guid;
                $norm['raw']        = self::encodeRaw($peer);
                $norm['created_at'] = $now;
                $norm['updated_at'] = $now;

                $this->db->table('peers')->insert($norm);
            }

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function deletePeers(int $userId, array $ids): int
    {
        $ids = array_values(array_filter(array_map(
            static fn ($id): string => is_scalar($id) ? trim((string) $id) : '',
            $ids
        ), static fn (string $id): bool => $id !== ''));

        if ($ids === []) {
            return 0;
        }

        $this->db->table('peers')->where('user_id', $userId)->whereIn('peer_id', $ids)->delete();

        return (int) $this->db->affectedRows();
    }

    public function deleteById(int $id): void
    {
        $this->db->table('peers')->where('id', $id)->delete();
    }

    /**
     * Lista de peers para API nueva.
     */
    public function listForUser(int $userId, ?string $guid = null): array
    {
        $builder = $this->db->table('peers')->where('user_id', $userId);

        if ($guid !== null && $guid !== '') {
            $builder->where('ab_guid', $guid);
        }

        return $builder->orderBy('id', 'ASC')->get()->getResultArray();
    }

    public function countForUser(int $userId): int
    {
        return (int) $this->db->table('peers')->where('user_id', $userId)->countAllResults();
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function paginateForPanel(?int $ownerId, string $q, int $page, int $perPage): array
    {
        $builder = $this->db->table('peers');

        if ($ownerId !== null) {
            $builder->where('user_id', $ownerId);
        }

        $q = trim($q);

        if ($q !== '') {
            $builder->groupStart()
                ->like('peer_id', $q)
                ->orLike('alias', $q)
                ->orLike('username', $q)
                ->orLike('hostname', $q)
                ->orLike('platform', $q)
                ->groupEnd();
        }

        $total = (int) $builder->countAllResults(false);

        $rows = $builder
            ->orderBy('updated_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->limit($perPage, max(0, ($page - 1) * $perPage))
            ->get()
            ->getResultArray();

        return ['items' => $rows, 'total' => $total];
    }

    /**
     * Renombra un tag dentro de peers.tags del usuario.
     */
    public function renameTagInPeers(int $userId, string $old, string $new): void
    {
        $rows = $this->db->table('peers')
            ->select('id, tags')
            ->where('user_id', $userId)
            ->where('tags IS NOT NULL', null, false)
            ->get()
            ->getResultArray();

        $now = gmdate('Y-m-d H:i:s');

        foreach ($rows as $row) {
            $tags = self::decodeTags($row['tags']);
            $pos  = array_search($old, $tags, true);

            if ($pos === false) {
                continue;
            }

            unset($tags[$pos]);
            $tags[] = $new;
            $tags   = self::normalizeTags($tags);

            $this->db->table('peers')->where('id', $row['id'])->update([
                'tags'       => self::encodeTags($tags),
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * Quita nombres de tag de todos los peers del usuario.
     *
     * @param list<string> $tagNames
     */
    public function removeTagFromPeers(int $userId, array $tagNames): void
    {
        $tagNames = array_values(array_filter(array_map(static fn ($t): string => trim((string) $t), $tagNames)));

        if ($tagNames === []) {
            return;
        }

        $rows = $this->db->table('peers')
            ->select('id, tags')
            ->where('user_id', $userId)
            ->where('tags IS NOT NULL', null, false)
            ->get()
            ->getResultArray();

        $now = gmdate('Y-m-d H:i:s');

        foreach ($rows as $row) {
            $tags = self::decodeTags($row['tags']);
            $new  = array_values(array_filter($tags, static fn (string $t): bool => ! in_array($t, $tagNames, true)));

            if ($new === $tags) {
                continue;
            }

            $this->db->table('peers')->where('id', $row['id'])->update([
                'tags'       => self::encodeTags($new),
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * Objeto peer tal como lo consume la libreta nueva (raw + campos normalizados).
     */
    public static function toApiPeer(array $row): array
    {
        $raw = [];

        if (! empty($row['raw'])) {
            $decoded = json_decode((string) $row['raw'], true);

            if (is_array($decoded) && ! array_is_list($decoded)) {
                $raw = $decoded;
            }
        }

        $out = $raw;

        $out['id']       = (string) $row['peer_id'];
        $out['hash']     = (string) $row['hash'];
        $out['username'] = (string) $row['username'];
        $out['hostname'] = (string) $row['hostname'];
        $out['platform'] = (string) $row['platform'];
        $out['alias']    = (string) $row['alias'];
        $out['tags']     = self::decodeTags($row['tags'] ?? null);

        if ($row['note'] !== null || array_key_exists('note', $raw)) {
            $out['note'] = $row['note'];
        }

        $optional = ['login_name', 'device_group_name', 'rdp_port', 'rdp_username'];

        foreach ($optional as $key) {
            if ((isset($row[$key]) && (string) $row[$key] !== '') || array_key_exists($key, $raw)) {
                $out[$key] = (string) ($row[$key] ?? '');
            }
        }

        if ((int) ($row['force_always_relay'] ?? 0) === 1 || array_key_exists('force_always_relay', $raw)) {
            $out['force_always_relay'] = (int) ($row['force_always_relay'] ?? 0) === 1;
        }

        return $out;
    }

    /**
     * Peer para la libreta legacy.
     */
    public static function toLegacyPeer(array $row): array
    {
        return [
            'id'       => (string) $row['peer_id'],
            'hash'     => (string) $row['hash'],
            'username' => (string) $row['username'],
            'hostname' => (string) $row['hostname'],
            'platform' => (string) $row['platform'],
            'alias'    => (string) $row['alias'],
            'tags'     => self::decodeTags($row['tags'] ?? null),
        ];
    }
}
