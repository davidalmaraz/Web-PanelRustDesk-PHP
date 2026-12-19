<?php

namespace App\Controllers\Panel;

use App\Libraries\PanelLocale;
use App\Models\AuditModel;
use App\Models\CredentialModel;
use App\Models\DeviceModel;
use App\Models\GroupModel;
use App\Models\PeerModel;
use App\Models\TagModel;
use App\Models\TokenModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

/**
 * API JSON del panel (/panel/api/*).
 */
class Api extends BasePanelController
{
    /**
     * Envoltorio con captura de excepciones → {ok:false,error}.
     */
    private function guard(callable $callback): ResponseInterface
    {
        try {
            $result = $callback();

            return $result instanceof ResponseInterface ? $result : $this->fail(lang('Messages.internal_error'), 500);
        } catch (Throwable $e) {
            log_message('error', 'Panel API error: {message} en {file}:{line}', [
                'message' => $e->getMessage(),
                'file'    => $e->getFile(),
                'line'    => $e->getLine(),
            ]);

            return $this->fail(lang('Messages.internal_error'), 500);
        }
    }

    private function firstValidationError(): string
    {
        $errors = $this->validator->getErrors();

        return $errors !== [] ? (string) reset($errors) : lang('Messages.invalid_data');
    }

    private function formatCredential(array $row): array
    {
        return [
            'id'         => (int) $row['id'],
            'device_id'  => (int) $row['device_id'],
            'label'      => (string) $row['label'],
            'created_by' => isset($row['created_by']) && $row['created_by'] !== null ? (int) $row['created_by'] : null,
            'created_at' => $this->isoDate($row['created_at'] ?? null),
            'updated_at' => $this->isoDate($row['updated_at'] ?? null),
        ];
    }

    // ------------------------------------------------------------------
    // Dashboard
    // ------------------------------------------------------------------

    public function stats(): ResponseInterface
    {
        return $this->guard(function (): ResponseInterface {
            $deviceModel = new DeviceModel();
            $auditModel  = new AuditModel();
            $threshold   = $this->threshold();
            $owner       = $this->ownerScope();

            $total   = $deviceModel->paginateForPanel($owner, '', 'all', 1, 1, $threshold)['total'];
            $online  = $deviceModel->paginateForPanel($owner, '', 'online', 1, 1, $threshold)['total'];
            $offline = $deviceModel->paginateForPanel($owner, '', 'offline', 1, 1, $threshold)['total'];

            $recentDevices = array_map(
                fn (array $row): array => $this->formatDevice($row, $threshold),
                $deviceModel->recentForPanel($owner, 5)
            );

            $recentAudits = [];

            foreach ($auditModel->recent($owner, 5) as $row) {
                $recentAudits[] = $this->formatAudit($row, (string) ($row['_type'] ?? 'conn'));
            }

            $baseUrl = trim((string) panel_setting('public_url', ''));

            if ($baseUrl === '') {
                $baseUrl = base_url();
            }

            $usersCount = $this->isAdmin() ? (new UserModel())->countUsers() : 1;

            return $this->ok([
                'devices'           => $total,
                'online'            => $online,
                'offline'           => $offline,
                'users'             => $usersCount,
                'connections_today' => $auditModel->countConnectionsToday($owner),
                'recent_devices'    => $recentDevices,
                'recent_audits'     => $recentAudits,
                'threshold_seconds' => $threshold,
                'last_heartbeat_at' => $this->isoDate($deviceModel->maxLastSeen($owner)),
                'api_url'           => rtrim($baseUrl, '/'),
            ]);
        });
    }

    public function me(): ResponseInterface
    {
        return $this->guard(function (): ResponseInterface {
            $user = $this->currentUser();

            if ($user === null) {
                return $this->fail(lang('Messages.session_invalid'), 401);
            }

            $pu = $this->panelUser($user);

            return $this->ok([
                'id'              => $pu['id'],
                'username'        => $pu['username'],
                'display_name'    => $pu['display_name'],
                'email'           => $pu['email'],
                'is_admin'        => $pu['is_admin'],
                'avatar_initials' => $pu['avatar_initials'],
            ]);
        });
    }

    // ------------------------------------------------------------------
    // Equipos
    // ------------------------------------------------------------------

    public function devices(): ResponseInterface
    {
        return $this->guard(function (): ResponseInterface {
            $threshold = $this->threshold();
            $q         = trim((string) ($this->request->getGet('q') ?? ''));
            $status    = (string) ($this->request->getGet('status') ?? 'all');

            if (! in_array($status, ['all', 'online', 'offline'], true)) {
                $status = 'all';
            }

            [$page, $perPage] = $this->paginationParams(25);

            $result = (new DeviceModel())->paginateForPanel(
                $this->ownerScope(),
                $q,
                $status,
                $page,
                $perPage,
                $threshold
            );

            $items = array_map(fn (array $row): array => $this->formatDevice($row, $threshold), $result['items']);

            return $this->ok([
                'items'    => $items,
                'total'    => $result['total'],
                'page'     => $page,
                'per_page' => $perPage,
            ]);
        });
    }

    public function device(string $id): ResponseInterface
    {
        return $this->guard(function () use ($id): ResponseInterface {
            $deviceModel = new DeviceModel();
            $row         = $deviceModel->findVisible((int) $id, $this->ownerScope());

            if ($row === null) {
                return $this->fail(lang('Messages.device_not_found'), 404);
            }

            $rows = $deviceModel->hydrate([$row], $this->ownerScope());

            return $this->ok($this->formatDevice($rows[0]));
        });
    }

    public function updateDevice(string $id): ResponseInterface
    {
        return $this->guard(function () use ($id): ResponseInterface {
            $deviceModel = new DeviceModel();
            $row         = $deviceModel->findVisible((int) $id, $this->ownerScope());

            if ($row === null) {
                return $this->fail(lang('Messages.device_not_found'), 404);
            }

            $data   = $this->input();
            $fields = [];

            foreach (['alias', 'client_name', 'notes'] as $key) {
                if (array_key_exists($key, $data)) {
                    $fields[$key] = $data[$key];
                }
            }

            $rules = [
                'alias'       => 'permit_empty|max_length[190]',
                'client_name' => 'permit_empty|max_length[190]',
                'notes'       => 'permit_empty|max_length[5000]',
            ];

            if (! $this->validateData($fields, $rules)) {
                return $this->fail($this->firstValidationError(), 400);
            }

            if (isset($fields['notes']) && $fields['notes'] !== null) {
                $fields['notes'] = (string) $fields['notes'];
            }

            $deviceModel->updateDevice((int) $row['id'], $fields);

            $updated = $deviceModel->hydrate([$deviceModel->findById((int) $row['id'])], $this->ownerScope());

            return $this->ok($this->formatDevice($updated[0]));
        });
    }

    public function deleteDevice(string $id): ResponseInterface
    {
        return $this->guard(function () use ($id): ResponseInterface {
            $deviceModel = new DeviceModel();
            $scope       = $this->ownerScope();
            $row         = $deviceModel->findVisible((int) $id, $scope);

            if ($row === null) {
                return $this->fail(lang('Messages.device_not_found'), 404);
            }

            if ($scope !== null && $deviceModel->hasForeignCredentials((int) $row['id'], $scope)) {
                return $this->fail(lang('Messages.device_foreign_credentials'), 409);
            }

            $deviceModel->deleteDevice((int) $row['id'], $scope);

            return $this->ok(['deleted' => true]);
        });
    }

    /**
     * Añade un equipo del inventario a la libreta personal del usuario actual.
     */
    public function addDeviceToAddressBook(string $id): ResponseInterface
    {
        return $this->guard(function () use ($id): ResponseInterface {
            $deviceModel = new DeviceModel();
            $device      = $deviceModel->findVisible((int) $id, $this->ownerScope());

            if ($device === null) {
                return $this->fail(lang('Messages.device_not_found'), 404);
            }

            $peerId = trim((string) ($device['rustdesk_id'] ?? ''));

            if ($peerId === '') {
                return $this->fail(lang('Messages.device_no_rustdesk_id'), 400);
            }

            $me     = $this->currentUser();
            $result = (new PeerModel())->ensurePeerFromDevice((int) $me['id'], $device);

            $alias = trim((string) ($device['alias'] ?? ''));

            return $this->ok([
                'peer_id' => $result['peer_id'],
                'created' => $result['created'],
                'alias'   => $alias !== '' ? $alias : (string) ($device['hostname'] ?? ''),
            ]);
        });
    }

    /**
     * Importa a la libreta todos los equipos visibles para el usuario (una sola vez).
     */
    public function importAddressBook(): ResponseInterface
    {
        return $this->guard(function (): ResponseInterface {
            $me       = $this->currentUser();
            $devices  = (new DeviceModel())->allForImport((int) $me['id']);
            $peer     = new PeerModel();
            $added    = 0;
            $existing = 0;

            foreach ($devices as $device) {
                $result = $peer->ensurePeerFromDevice((int) $me['id'], $device);

                if ($result['peer_id'] === '') {
                    continue;
                }

                if ($result['created']) {
                    $added++;
                } else {
                    $existing++;
                }
            }

            return $this->ok([
                'added'    => $added,
                'existing' => $existing,
                'total'    => count($devices),
            ]);
        });
    }

    public function credentials(string $id): ResponseInterface
    {
        return $this->guard(function () use ($id): ResponseInterface {
            $deviceModel = new DeviceModel();
            $device      = $deviceModel->findVisible((int) $id, $this->ownerScope());

            if ($device === null) {
                return $this->fail(lang('Messages.device_not_found'), 404);
            }

            $items = array_map(
                fn (array $row): array => $this->formatCredential($row),
                (new CredentialModel())->listByDevice((int) $device['id'], $this->ownerScope())
            );

            return $this->ok($items);
        });
    }

    public function addCredential(string $id): ResponseInterface
    {
        return $this->guard(function () use ($id): ResponseInterface {
            $deviceModel = new DeviceModel();
            $device      = $deviceModel->findVisible((int) $id, $this->ownerScope());

            if ($device === null) {
                return $this->fail(lang('Messages.device_not_found'), 404);
            }

            $data = $this->input();
            $payload = [
                'label'  => trim((string) ($data['label'] ?? '')),
                'secret' => (string) ($data['secret'] ?? ''),
            ];

            if (! $this->validateData($payload, [
                'label'  => 'required|max_length[128]',
                'secret' => 'required',
            ])) {
                return $this->fail($this->firstValidationError(), 400);
            }

            $credModel = new CredentialModel();
            $currentId = (int) $this->currentUser()['id'];
            $credId    = $credModel->create(
                (int) $device['id'],
                $currentId,
                $payload['label'],
                $payload['secret'],
                $currentId
            );

            $row = $credModel->findById($credId);

            return $this->ok($this->formatCredential($row));
        });
    }

    public function revealCredential(string $id): ResponseInterface
    {
        return $this->guard(function () use ($id): ResponseInterface {
            $credModel = new CredentialModel();
            $cred      = $credModel->findVisible((int) $id, $this->ownerScope());

            if ($cred === null) {
                return $this->fail(lang('Messages.credential_not_found'), 404);
            }

            $device = (new DeviceModel())->findVisible((int) $cred['device_id'], $this->ownerScope());

            if ($device === null) {
                return $this->fail(lang('Messages.credential_not_found'), 404);
            }

            $secret = $credModel->reveal((int) $cred['id']);

            if ($secret === null) {
                return $this->fail(lang('Messages.credential_decrypt_failed'), 500);
            }

            return $this->ok(['secret' => $secret]);
        });
    }

    public function deleteCredential(string $id): ResponseInterface
    {
        return $this->guard(function () use ($id): ResponseInterface {
            $credModel = new CredentialModel();
            $cred      = $credModel->findVisible((int) $id, $this->ownerScope());

            if ($cred === null) {
                return $this->fail(lang('Messages.credential_not_found'), 404);
            }

            $device = (new DeviceModel())->findVisible((int) $cred['device_id'], $this->ownerScope());

            if ($device === null) {
                return $this->fail(lang('Messages.credential_not_found'), 404);
            }

            $credModel->deleteById((int) $cred['id']);

            return $this->ok(['deleted' => true]);
        });
    }

    // ------------------------------------------------------------------
    // Libreta: peers
    // ------------------------------------------------------------------

    public function peers(): ResponseInterface
    {
        return $this->guard(function (): ResponseInterface {
            $q                = trim((string) ($this->request->getGet('q') ?? ''));
            [$page, $perPage] = $this->paginationParams(25);

            $result = (new PeerModel())->paginateForPanel($this->ownerScope(), $q, $page, $perPage);
            $items  = array_map(fn (array $row): array => $this->formatPeer($row), $result['items']);

            return $this->ok([
                'items'    => $items,
                'total'    => $result['total'],
                'page'     => $page,
                'per_page' => $perPage,
            ]);
        });
    }

    public function updatePeer(string $id): ResponseInterface
    {
        return $this->guard(function () use ($id): ResponseInterface {
            $peerModel = new PeerModel();
            $row       = $peerModel->findVisible((int) $id, $this->ownerScope());

            if ($row === null) {
                return $this->fail(lang('Messages.peer_not_found'), 404);
            }

            $data   = $this->input();
            $fields = [];

            if (array_key_exists('alias', $data)) {
                $fields['alias'] = trim((string) $data['alias']);
            }

            if (array_key_exists('note', $data)) {
                $fields['note'] = $data['note'] === null ? null : (string) $data['note'];
            }

            if (array_key_exists('tags', $data)) {
                if (! is_array($data['tags'])) {
                    return $this->fail(lang('Messages.tags_must_be_list'), 400);
                }

                $fields['tags'] = PeerModel::normalizeTags($data['tags']);
            }

            if (array_key_exists('alias', $fields) && mb_strlen($fields['alias']) > 190) {
                return $this->fail(lang('Messages.alias_too_long'), 400);
            }

            $peerModel->updatePanelPeer((int) $row['id'], $fields);

            return $this->ok($this->formatPeer($peerModel->findById((int) $row['id'])));
        });
    }

    public function deletePeer(string $id): ResponseInterface
    {
        return $this->guard(function () use ($id): ResponseInterface {
            $peerModel = new PeerModel();
            $row       = $peerModel->findVisible((int) $id, $this->ownerScope());

            if ($row === null) {
                return $this->fail(lang('Messages.peer_not_found'), 404);
            }

            $peerModel->deleteById((int) $row['id']);

            return $this->ok(['deleted' => true]);
        });
    }

    // ------------------------------------------------------------------
    // Libreta: tags
    // ------------------------------------------------------------------

    public function tags(): ResponseInterface
    {
        return $this->guard(function (): ResponseInterface {
            $tagModel = new TagModel();
            $owner    = $this->ownerScope();
            $rows     = $owner === null ? $tagModel->listAll() : $tagModel->listByUser($owner);

            return $this->ok(array_map(fn (array $row): array => $this->formatTag($row), $rows));
        });
    }

    public function createTag(): ResponseInterface
    {
        return $this->guard(function (): ResponseInterface {
            $user     = $this->currentUser();
            $data     = $this->input();
            $name     = trim((string) ($data['name'] ?? ''));
            $color    = TagModel::normalizeColor($data['color'] ?? null);
            $tagModel = new TagModel();

            if ($name === '' || mb_strlen($name) > 64) {
                return $this->fail(lang('Messages.tag_name_required'), 400);
            }

            if ($tagModel->findByName((int) $user['id'], $name) !== null) {
                return $this->fail(lang('Messages.tag_exists'), 400);
            }

            $tagId = $tagModel->createTag((int) $user['id'], $name, $color);

            return $this->ok($this->formatTag($tagModel->findById($tagId)));
        });
    }

    public function updateTag(string $id): ResponseInterface
    {
        return $this->guard(function () use ($id): ResponseInterface {
            $tagModel = new TagModel();
            $tag      = $tagModel->findVisible((int) $id, $this->ownerScope());

            if ($tag === null) {
                return $this->fail(lang('Messages.tag_not_found'), 404);
            }

            $data  = $this->input();
            $name  = array_key_exists('name', $data) ? trim((string) $data['name']) : (string) $tag['name'];
            $color = array_key_exists('color', $data) ? TagModel::normalizeColor($data['color']) : (int) $tag['color'];

            if ($name === '' || mb_strlen($name) > 64) {
                return $this->fail(lang('Messages.tag_name_required'), 400);
            }

            if ($name !== (string) $tag['name']) {
                $duplicate = $tagModel->findByName((int) $tag['user_id'], $name);

                if ($duplicate !== null && (int) $duplicate['id'] !== (int) $tag['id']) {
                    return $this->fail(lang('Messages.tag_exists'), 400);
                }
            }

            $db = db_connect();
            $db->transBegin();

            try {
                $tagModel->updateTag((int) $tag['id'], $name, $color);

                if ($name !== (string) $tag['name']) {
                    (new PeerModel())->renameTagInPeers((int) $tag['user_id'], (string) $tag['name'], $name);
                }

                $db->transCommit();
            } catch (Throwable $e) {
                $db->transRollback();
                throw $e;
            }

            return $this->ok($this->formatTag($tagModel->findById((int) $tag['id'])));
        });
    }

    public function deleteTag(string $id): ResponseInterface
    {
        return $this->guard(function () use ($id): ResponseInterface {
            $tagModel = new TagModel();
            $tag      = $tagModel->findVisible((int) $id, $this->ownerScope());

            if ($tag === null) {
                return $this->fail(lang('Messages.tag_not_found'), 404);
            }

            $db = db_connect();
            $db->transBegin();

            try {
                $tagModel->deleteTag((int) $tag['id']);
                (new PeerModel())->removeTagFromPeers((int) $tag['user_id'], [(string) $tag['name']]);
                $db->transCommit();
            } catch (Throwable $e) {
                $db->transRollback();
                throw $e;
            }

            return $this->ok(['deleted' => true]);
        });
    }

    // ------------------------------------------------------------------
    // Usuarios
    // ------------------------------------------------------------------

    public function users(): ResponseInterface
    {
        return $this->guard(function (): ResponseInterface {
            $rows = (new UserModel())->listWithDeviceCounts();

            return $this->ok(array_map(fn (array $row): array => $this->formatUser($row), $rows));
        });
    }

    public function createUser(): ResponseInterface
    {
        return $this->guard(function (): ResponseInterface {
            $data      = $this->input();
            $username  = trim((string) ($data['username'] ?? ''));
            $password  = (string) ($data['password'] ?? '');
            $email     = trim((string) ($data['email'] ?? ''));
            $display   = trim((string) ($data['display_name'] ?? ''));
            $note      = trim((string) ($data['note'] ?? ''));
            $userModel = new UserModel();

            if (! $this->validateData([
                'username'     => $username,
                'email'        => $email,
                'display_name' => $display,
                'note'         => $note,
            ], [
                'username'     => 'required|min_length[3]|max_length[64]|regex_match[/^[a-zA-Z0-9_.-]+$/]',
                'email'        => 'permit_empty|valid_email|max_length[190]',
                'display_name' => 'permit_empty|max_length[128]',
                'note'         => 'permit_empty|max_length[255]',
            ])) {
                return $this->fail($this->firstValidationError(), 400);
            }

            if (mb_strlen($password) < 10) {
                return $this->fail(lang('Messages.password_min_length'), 400);
            }

            if ($userModel->findByUsername($username) !== null) {
                return $this->fail(lang('Messages.username_exists'), 400);
            }

            $userId = $userModel->createUser([
                'username'     => $username,
                'password'     => $password,
                'display_name' => $display,
                'email'        => $email,
                'note'         => $note,
                'is_admin'     => filter_var($data['is_admin'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
                'status'       => array_key_exists('status', $data) ? ((int) $data['status'] === 1 ? 1 : 0) : 1,
            ]);

            return $this->ok($this->formatUser($userModel->findWithDeviceCount($userId)));
        });
    }

    public function updateUser(string $id): ResponseInterface
    {
        return $this->guard(function () use ($id): ResponseInterface {
            $userModel = new UserModel();
            $existing  = $userModel->findById((int) $id);

            if ($existing === null) {
                return $this->fail(lang('Messages.user_not_found'), 404);
            }

            $data   = $this->input();
            $fields = [];

            if (array_key_exists('username', $data)) {
                $username = trim((string) $data['username']);

                if (! $this->validateData(['username' => $username], [
                    'username' => 'required|min_length[3]|max_length[64]|regex_match[/^[a-zA-Z0-9_.-]+$/]',
                ])) {
                    return $this->fail($this->firstValidationError(), 400);
                }

                $other = $userModel->findByUsername($username);

                if ($other !== null && (int) $other['id'] !== (int) $existing['id']) {
                    return $this->fail(lang('Messages.username_exists'), 400);
                }

                $fields['username'] = $username;
            }

            if (array_key_exists('display_name', $data)) {
                $display = trim((string) $data['display_name']);

                if (mb_strlen($display) > 128) {
                    return $this->fail(lang('Messages.display_name_too_long'), 400);
                }

                $fields['display_name'] = $display;
            }

            if (array_key_exists('email', $data)) {
                $email = trim((string) $data['email']);

                if (! $this->validateData(['email' => $email], [
                    'email' => 'permit_empty|valid_email|max_length[190]',
                ])) {
                    return $this->fail($this->firstValidationError(), 400);
                }

                $fields['email'] = $email;
            }

            if (array_key_exists('note', $data)) {
                $note = trim((string) $data['note']);

                if (mb_strlen($note) > 255) {
                    return $this->fail(lang('Messages.note_too_long'), 400);
                }

                $fields['note'] = $note;
            }

            if (array_key_exists('password', $data) && (string) $data['password'] !== '') {
                $password = (string) $data['password'];

                if (mb_strlen($password) < 10) {
                    return $this->fail(lang('Messages.password_min_length'), 400);
                }

                $fields['password'] = $password;
            }

            if (array_key_exists('is_admin', $data)) {
                $fields['is_admin'] = filter_var($data['is_admin'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
            }

            if (array_key_exists('status', $data)) {
                $fields['status'] = (int) $data['status'] === 1 ? 1 : 0;
            }

            $me          = $this->currentUser();
            $willAdmin   = array_key_exists('is_admin', $fields) ? (int) $fields['is_admin'] : (int) $existing['is_admin'];
            $willActive  = array_key_exists('status', $fields) ? (int) $fields['status'] : (int) $existing['status'];

            // El propio usuario no puede quitarse admin ni deshabilitarse.
            if ((int) $existing['id'] === (int) $me['id']) {
                if ((int) $existing['is_admin'] === 1 && $willAdmin !== 1) {
                    return $this->fail(lang('Messages.cannot_remove_own_admin'), 400);
                }

                if ($willActive !== 1) {
                    return $this->fail(lang('Messages.cannot_disable_self'), 400);
                }
            }

            // No dejar el sistema sin ningún administrador activo.
            $wasActiveAdmin   = (int) $existing['is_admin'] === 1 && (int) $existing['status'] === 1;
            $stillActiveAdmin = $willAdmin === 1 && $willActive === 1;

            if ($wasActiveAdmin && ! $stillActiveAdmin && $userModel->countActiveAdmins((int) $existing['id']) === 0) {
                return $this->fail(lang('Messages.admin_required'), 400);
            }

            $userModel->updateUser((int) $existing['id'], $fields);

            if (array_key_exists('password', $fields)) {
                (new TokenModel())->revokeAllForUser((int) $existing['id']);
            }

            return $this->ok($this->formatUser($userModel->findWithDeviceCount((int) $existing['id'])));
        });
    }

    public function deleteUser(string $id): ResponseInterface
    {
        return $this->guard(function () use ($id): ResponseInterface {
            $me = $this->currentUser();

            if ((int) $id === (int) $me['id']) {
                return $this->fail(lang('Messages.cannot_delete_self'), 400);
            }

            $userModel = new UserModel();
            $existing  = $userModel->findById((int) $id);

            if ($existing === null) {
                return $this->fail(lang('Messages.user_not_found'), 404);
            }

            $userModel->deleteUser((int) $existing['id']);

            return $this->ok(['deleted' => true]);
        });
    }

    public function revokeTokens(): ResponseInterface
    {
        return $this->guard(function (): ResponseInterface {
            $targetId = (int) ($this->request->getGet('user_id') ?? 0);
            $me       = $this->currentUser();

            if ($targetId <= 0) {
                return $this->fail(lang('Messages.user_id_required'), 400);
            }

            if (! $this->isAdmin() && $targetId !== (int) $me['id']) {
                return $this->fail(lang('Messages.cannot_revoke_sessions'), 403);
            }

            if ((new UserModel())->findById($targetId) === null) {
                return $this->fail(lang('Messages.user_not_found'), 404);
            }

            $revoked = (new TokenModel())->revokeAllForUser($targetId);

            return $this->ok(['user_id' => $targetId, 'revoked' => $revoked]);
        });
    }

    // ------------------------------------------------------------------
    // Grupos de dispositivos
    // ------------------------------------------------------------------

    public function groups(): ResponseInterface
    {
        return $this->guard(function (): ResponseInterface {
            $me   = $this->currentUser();
            $rows = (new GroupModel())->listForPanel((int) $me['id'], $this->isAdmin());

            return $this->ok([
                'items' => array_map(fn (array $row): array => $this->formatGroup($row), $rows),
                'total' => count($rows),
            ]);
        });
    }

    public function createGroup(): ResponseInterface
    {
        return $this->guard(function (): ResponseInterface {
            $me     = $this->currentUser();
            $parsed = $this->parseGroupInput($this->input());

            if ($parsed instanceof ResponseInterface) {
                return $parsed;
            }

            [$name, $note] = $parsed;
            $model = new GroupModel();

            if ($model->nameExists((int) $me['id'], $name)) {
                return $this->fail(lang('Messages.group_name_exists'), 409);
            }

            try {
                $id = $model->createGroup((int) $me['id'], $name, $note);
            } catch (\CodeIgniter\Database\Exceptions\DatabaseException $e) {
                if (str_contains($e->getMessage(), 'Duplicate entry')) {
                    return $this->fail(lang('Messages.group_name_exists'), 409);
                }

                throw $e;
            }

            return $this->ok($this->formatGroup($model->findGroup($id)));
        });
    }

    public function group(string $id): ResponseInterface
    {
        return $this->guard(function () use ($id): ResponseInterface {
            $model = new GroupModel();
            $group = $this->findManageableGroup((int) $id);

            if ($group instanceof ResponseInterface) {
                return $group;
            }

            $detail = $model->detail((int) $group['id'], (int) $group['owner_id']);

            $group['peers_count']  = count($detail['peers']);
            $group['shares_count'] = count($detail['shares']);

            return $this->ok([
                'group'           => $this->formatGroup($group),
                'peers'           => array_map(fn (array $r): array => $this->formatGroupPeer($r), $detail['peers']),
                'available_peers' => array_map(fn (array $r): array => $this->formatGroupPeer($r), $detail['available_peers']),
                'shares'          => array_map(fn (array $r): array => $this->formatShare($r), $detail['shares']),
                'available_users' => array_map(fn (array $r): array => $this->formatUserRef($r), $detail['available_users']),
            ]);
        });
    }

    public function updateGroup(string $id): ResponseInterface
    {
        return $this->guard(function () use ($id): ResponseInterface {
            $model = new GroupModel();
            $group = $this->findManageableGroup((int) $id);

            if ($group instanceof ResponseInterface) {
                return $group;
            }

            $parsed = $this->parseGroupInput($this->input());

            if ($parsed instanceof ResponseInterface) {
                return $parsed;
            }

            [$name, $note] = $parsed;

            if ($model->nameExists((int) $group['owner_id'], $name, (int) $group['id'])) {
                return $this->fail(lang('Messages.group_name_exists'), 409);
            }

            try {
                $model->updateGroup((int) $group['id'], $name, $note);
            } catch (\CodeIgniter\Database\Exceptions\DatabaseException $e) {
                if (str_contains($e->getMessage(), 'Duplicate entry')) {
                    return $this->fail(lang('Messages.group_name_exists'), 409);
                }

                throw $e;
            }

            return $this->ok($this->formatGroup($model->findGroup((int) $group['id'])));
        });
    }

    public function deleteGroup(string $id): ResponseInterface
    {
        return $this->guard(function () use ($id): ResponseInterface {
            $group = $this->findManageableGroup((int) $id);

            if ($group instanceof ResponseInterface) {
                return $group;
            }

            (new GroupModel())->deleteGroup((int) $group['id']);

            return $this->ok(['deleted' => true]);
        });
    }

    public function setGroupPeers(string $id): ResponseInterface
    {
        return $this->guard(function () use ($id): ResponseInterface {
            $group = $this->findManageableGroup((int) $id);

            if ($group instanceof ResponseInterface) {
                return $group;
            }

            $data = $this->input();

            if (! isset($data['peer_ids']) || ! is_array($data['peer_ids'])) {
                return $this->fail(lang('Messages.peer_ids_must_be_list'), 400);
            }

            $count = (new GroupModel())->setPeers((int) $group['id'], (int) $group['owner_id'], $data['peer_ids']);

            return $this->ok(['peers_count' => $count]);
        });
    }

    public function addGroupShare(string $id): ResponseInterface
    {
        return $this->guard(function () use ($id): ResponseInterface {
            $group = $this->findManageableGroup((int) $id);

            if ($group instanceof ResponseInterface) {
                return $group;
            }

            $data   = $this->input();
            $userId = (int) ($data['user_id'] ?? 0);
            $rule   = (int) ($data['rule'] ?? 1);

            if ($userId <= 0) {
                return $this->fail(lang('Messages.user_id_required'), 400);
            }

            if (! in_array($rule, [1, 2, 3], true)) {
                return $this->fail(lang('Messages.invalid_share_rule'), 400);
            }

            if ($userId === (int) $group['owner_id']) {
                return $this->fail(lang('Messages.cannot_share_with_owner'), 400);
            }

            $target = (new UserModel())->findById($userId);

            if ($target === null || (int) $target['status'] !== 1) {
                return $this->fail(lang('Messages.user_not_found_or_disabled'), 404);
            }

            (new GroupModel())->upsertShare((int) $group['id'], $userId, $rule);

            $shareRow = [
                'user_id'      => $userId,
                'username'     => (string) $target['username'],
                'display_name' => (string) $target['display_name'],
                'rule'         => $rule,
            ];

            return $this->ok($this->formatShare($shareRow));
        });
    }

    public function deleteGroupShare(string $id, string $userId): ResponseInterface
    {
        return $this->guard(function () use ($id, $userId): ResponseInterface {
            $group = $this->findManageableGroup((int) $id);

            if ($group instanceof ResponseInterface) {
                return $group;
            }

            (new GroupModel())->removeShare((int) $group['id'], (int) $userId);

            return $this->ok(['deleted' => true]);
        });
    }

    public function shareUsers(): ResponseInterface
    {
        return $this->guard(function (): ResponseInterface {
            $me   = $this->currentUser();
            $rows = (new GroupModel())->shareCandidates((int) $me['id']);

            return $this->ok([
                'items' => array_map(fn (array $row): array => $this->formatUserRef($row), $rows),
            ]);
        });
    }

    /**
     * @return array{0: string, 1: string}|ResponseInterface
     */
    private function parseGroupInput(array $data)
    {
        $name = trim((string) ($data['name'] ?? ''));
        $note = trim((string) ($data['note'] ?? ''));

        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            return $this->fail(lang('Messages.group_name_length'), 400);
        }

        if (mb_strlen($note) > 255) {
            return $this->fail(lang('Messages.note_too_long'), 400);
        }

        return [$name, $note];
    }

    /**
     * @return array<string, mixed>|ResponseInterface
     */
    private function findManageableGroup(int $id)
    {
        $model = new GroupModel();
        $group = $model->findGroup($id);

        if ($group === null) {
            return $this->fail(lang('Messages.group_not_found'), 404);
        }

        $me = $this->currentUser();

        if (! $model->canManage($group, (int) $me['id'], $this->isAdmin())) {
            return $this->fail(lang('Messages.group_manage_forbidden'), 403);
        }

        return $group;
    }

    private function formatGroup(array $row): array
    {
        $me      = $this->currentUser();
        $ownerId = (int) ($row['owner_id'] ?? 0);

        return [
            'id'           => (int) $row['id'],
            'name'         => (string) $row['name'],
            'note'         => (string) ($row['note'] ?? ''),
            'peers_count'  => (int) ($row['peers_count'] ?? 0),
            'shares_count' => (int) ($row['shares_count'] ?? 0),
            'owner'        => [
                'id'       => $ownerId,
                'username' => (string) ($row['owner_username'] ?? ''),
            ],
            'is_owner'   => $ownerId === (int) ($me['id'] ?? 0),
            'can_manage' => $this->isAdmin() || $ownerId === (int) ($me['id'] ?? 0),
            'created_at' => $this->isoDate($row['created_at'] ?? null),
        ];
    }

    private function formatGroupPeer(array $row): array
    {
        return [
            'id'       => (int) $row['id'],
            'peer_id'  => (string) $row['peer_id'],
            'alias'    => (string) $row['alias'],
            'hostname' => (string) $row['hostname'],
            'platform' => (string) $row['platform'],
            'username' => (string) $row['username'],
            'tags'     => PeerModel::decodeTags($row['tags'] ?? null),
        ];
    }

    private function formatShare(array $row): array
    {
        return [
            'user_id'      => (int) $row['user_id'],
            'username'     => (string) ($row['username'] ?? ''),
            'display_name' => (string) ($row['display_name'] ?? ''),
            'rule'         => (int) ($row['rule'] ?? 1),
        ];
    }

    private function formatUserRef(array $row): array
    {
        return [
            'id'           => (int) $row['id'],
            'username'     => (string) $row['username'],
            'display_name' => (string) ($row['display_name'] ?? ''),
        ];
    }

    // ------------------------------------------------------------------
    // Auditoría
    // ------------------------------------------------------------------

    public function audit(): ResponseInterface
    {
        return $this->guard(function (): ResponseInterface {
            $type = (string) ($this->request->getGet('type') ?? 'conn');

            if ($type !== 'action') {
                $type = 'conn';
            }

            $q                = trim((string) ($this->request->getGet('q') ?? ''));
            [$page, $perPage] = $this->paginationParams(25);

            $result = (new AuditModel())->paginateForPanel($type, $this->ownerScope(), $q, $page, $perPage);
            $items  = array_map(fn (array $row): array => $this->formatAudit($row, $type), $result['items']);

            return $this->ok([
                'items'    => $items,
                'total'    => $result['total'],
                'page'     => $page,
                'per_page' => $perPage,
            ]);
        });
    }

    // ------------------------------------------------------------------
    // Ajustes
    // ------------------------------------------------------------------

    public function getSettings(): ResponseInterface
    {
        return $this->guard(function (): ResponseInterface {
            return $this->ok($this->settingsData());
        });
    }

    public function updateSettings(): ResponseInterface
    {
        return $this->guard(function (): ResponseInterface {
            $data    = $this->input();
            $updates = [];

            if (array_key_exists('site_name', $data)) {
                $value = trim((string) $data['site_name']);

                if ($value === '' || mb_strlen($value) > 120) {
                    return $this->fail(lang('Messages.site_name_required'), 400);
                }

                $updates['site_name'] = $value;
            }

            if (array_key_exists('public_url', $data)) {
                $value = trim((string) $data['public_url']);

                if ($value !== '') {
                    if (filter_var($value, FILTER_VALIDATE_URL) === false || preg_match('#^https?://#i', $value) !== 1) {
                        return $this->fail(lang('Messages.public_url_invalid'), 400);
                    }

                    if (mb_strlen($value) > 255) {
                        return $this->fail(lang('Messages.public_url_too_long'), 400);
                    }
                }

                $updates['public_url'] = $value;
            }

            if (array_key_exists('online_threshold_seconds', $data)) {
                if (! is_numeric($data['online_threshold_seconds'])) {
                    return $this->fail(lang('Messages.online_threshold_numeric'), 400);
                }

                $value = (int) $data['online_threshold_seconds'];

                if ($value < 10 || $value > 86400) {
                    return $this->fail(lang('Messages.online_threshold_range'), 400);
                }

                $updates['online_threshold_seconds'] = (string) $value;
            }

            if (array_key_exists('audit_retention_days', $data)) {
                if (! is_numeric($data['audit_retention_days'])) {
                    return $this->fail(lang('Messages.audit_retention_numeric'), 400);
                }

                $value = (int) $data['audit_retention_days'];

                if ($value < 1 || $value > 3650) {
                    return $this->fail(lang('Messages.audit_retention_range'), 400);
                }

                $updates['audit_retention_days'] = (string) $value;
            }

            if (array_key_exists('sysinfo_version', $data)) {
                if (! is_numeric($data['sysinfo_version'])) {
                    return $this->fail(lang('Messages.sysinfo_version_numeric'), 400);
                }

                $value = (int) $data['sysinfo_version'];

                if ($value < 1 || $value > 99999) {
                    return $this->fail(lang('Messages.sysinfo_version_range'), 400);
                }

                $updates['sysinfo_version'] = (string) $value;
            }

            if (array_key_exists('theme_default', $data)) {
                $value = (string) $data['theme_default'];

                if (! in_array($value, ['dark', 'light'], true)) {
                    return $this->fail(lang('Messages.theme_default_invalid'), 400);
                }

                $updates['theme_default'] = $value;
            }

            if (array_key_exists('default_language', $data)) {
                $value = trim((string) $data['default_language']);

                if (! array_key_exists($value, PanelLocale::supported())) {
                    return $this->fail(lang('Messages.default_language_invalid'), 400);
                }

                $updates['default_language'] = $value;
            }

            foreach ($updates as $key => $value) {
                panel_setting_set($key, $value);
            }

            return $this->ok($this->settingsData());
        });
    }
}
