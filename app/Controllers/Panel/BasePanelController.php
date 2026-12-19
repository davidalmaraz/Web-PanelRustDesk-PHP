<?php

namespace App\Controllers\Panel;

use App\Controllers\BaseController;
use App\Libraries\PanelLocale;
use App\Models\PeerModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\ResponseInterface;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

/**
 * Base de los controladores del panel (vistas + API JSON).
 */
abstract class BasePanelController extends BaseController
{
    protected ?array $currentUser = null;
    protected string $locale = 'es';

    public function initController(\CodeIgniter\HTTP\RequestInterface $request, ResponseInterface $response, \Psr\Log\LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        helper(['settings', 'url']);
        $this->locale = PanelLocale::apply($this->request);
    }

    /**
     * Renderiza una vista compartiendo las variables del contrato del layout.
     */
    protected function render(string $view, array $data = []): string
    {
        $user = $this->currentUser();

        $shared = [
            'title'      => (string) ($data['title'] ?? 'Panel'),
            'active'     => (string) ($data['active'] ?? ''),
            'user'       => $user === null ? [] : $this->panelUser($user),
            'siteName'     => (string) panel_setting('site_name', 'RustPanel'),
            'themeDefault' => (string) panel_setting('theme_default', 'dark'),
            'csrf'         => csrf_hash(),
            'csrfHeader'   => 'X-CSRF-TOKEN',
            'locale'       => $this->locale,
            'locales'      => PanelLocale::supported(),
        ];

        return view($view, array_merge($shared, $data));
    }

    protected function currentUser(): ?array
    {
        if ($this->currentUser !== null) {
            return $this->currentUser;
        }

        $userId = session('user_id');

        if ($userId === null) {
            return null;
        }

        $user = (new UserModel())->findById((int) $userId);

        if ($user === null || (int) $user['status'] !== 1) {
            return null;
        }

        $this->currentUser = $user;

        return $this->currentUser;
    }

    protected function isAdmin(): bool
    {
        $user = $this->currentUser();

        return $user !== null && (int) $user['is_admin'] === 1;
    }

    /**
     * null = sin restricción (admin); int = id del usuario propietario.
     */
    protected function ownerScope(): ?int
    {
        if ($this->isAdmin()) {
            return null;
        }

        $user = $this->currentUser();

        return $user !== null ? (int) $user['id'] : 0;
    }

    protected function threshold(): int
    {
        return max(1, (int) panel_setting('online_threshold_seconds', 240));
    }

    // ------------------------------------------------------------------
    // Respuestas JSON del panel
    // ------------------------------------------------------------------

    protected function ok($data = null, int $status = 200): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setJSON([
            'ok'   => true,
            'data' => $data,
        ]);
    }

    protected function fail(string $error, int $status = 400): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setJSON([
            'ok'    => false,
            'error' => $error,
        ]);
    }

    /**
     * Cuerpo JSON/array de la petición del panel.
     */
    protected function input(): array
    {
        try {
            $decoded = $this->request->getJSON(true);

            if (is_array($decoded)) {
                return $decoded;
            }
        } catch (Throwable $e) {
            // Se intenta con POST/raw.
        }

        $post = $this->request->getPost();

        if (is_array($post) && $post !== []) {
            return $post;
        }

        $raw = (string) $this->request->getBody();

        if (trim($raw) !== '') {
            $decoded = json_decode($raw, true);

            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }

            parse_str($raw, $parsed);

            if (is_array($parsed) && $parsed !== []) {
                return $parsed;
            }
        }

        return [];
    }

    /**
     * @return array{0: int, 1: int} [page, per_page]
     */
    protected function paginationParams(int $defaultPerPage = 25): array
    {
        $page    = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage = (int) ($this->request->getGet('per_page') ?? $defaultPerPage);
        $perPage = min(100, max(1, $perPage));

        return [$page, $perPage];
    }

    // ------------------------------------------------------------------
    // Formateadores (campos exactos del contrato)
    // ------------------------------------------------------------------

    protected function isoDate(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return (new DateTimeImmutable($value, new DateTimeZone('UTC')))->format('c');
        } catch (Throwable $e) {
            return null;
        }
    }

    protected function avatarInitials(string $name): string
    {
        $name = trim($name);

        if ($name === '') {
            return '?';
        }

        $parts = preg_split('/\s+/u', $name) ?: [];

        if (count($parts) >= 2) {
            return mb_strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[1], 0, 1));
        }

        return mb_strtoupper(mb_substr($name, 0, 2));
    }

    protected function panelUser(array $user): array
    {
        return [
            'id'              => (int) $user['id'],
            'username'        => (string) $user['username'],
            'display_name'    => (string) $user['display_name'],
            'email'           => (string) $user['email'],
            'is_admin'        => (int) $user['is_admin'] === 1,
            'status'          => (int) $user['status'],
            'avatar_initials' => $this->avatarInitials((string) ($user['display_name'] !== '' ? $user['display_name'] : $user['username'])),
        ];
    }

    protected function formatDevice(array $row, ?int $threshold = null): array
    {
        $threshold = $threshold ?? $this->threshold();
        $lastSeen  = $row['last_seen_at'] ?? null;
        $online    = false;

        if (! empty($lastSeen)) {
            $cutoff = gmdate('Y-m-d H:i:s', time() - $threshold);
            $online = (string) $lastSeen >= $cutoff;
        }

        $user    = isset($row['user']) && is_array($row['user']) ? $row['user'] : null;
        $userObj = null;

        if ($user !== null && isset($user['id'])) {
            $userObj = [
                'id'           => (int) $user['id'],
                'username'     => (string) $user['username'],
                'display_name' => (string) ($user['display_name'] ?? ''),
            ];
        }

        return [
            'id'                => (int) $row['id'],
            'rustdesk_id'       => (string) $row['rustdesk_id'],
            'uuid'              => (string) $row['uuid'],
            'alias'             => (string) $row['alias'],
            'client_name'       => (string) $row['client_name'],
            'hostname'          => (string) $row['hostname'],
            'username'          => (string) $row['username'],
            'os'                => (string) $row['os'],
            'cpu'               => (string) $row['cpu'],
            'memory'            => isset($row['memory']) && $row['memory'] !== null ? (int) $row['memory'] : null,
            'version'           => (string) $row['version'],
            'notes'             => $row['notes'] ?? null,
            'last_ip'           => (string) $row['last_ip'],
            'first_seen_at'     => $this->isoDate($row['first_seen_at'] ?? null),
            'last_seen_at'      => $this->isoDate($lastSeen),
            'online'            => $online,
            'credentials_count' => (int) ($row['credentials_count'] ?? 0),
            'user'              => $userObj,
        ];
    }

    protected function formatPeer(array $row): array
    {
        return [
            'id'         => (int) $row['id'],
            'peer_id'    => (string) $row['peer_id'],
            'alias'      => (string) $row['alias'],
            'username'   => (string) $row['username'],
            'hostname'   => (string) $row['hostname'],
            'platform'   => (string) $row['platform'],
            'tags'       => PeerModel::decodeTags($row['tags'] ?? null),
            'note'       => $row['note'] !== null ? (string) $row['note'] : '',
            'has_hash'   => trim((string) $row['hash']) !== '',
            'updated_at' => $this->isoDate($row['updated_at'] ?? null),
        ];
    }

    protected function formatTag(array $row): array
    {
        return [
            'id'    => (int) $row['id'],
            'name'  => (string) $row['name'],
            'color' => (int) $row['color'],
        ];
    }

    protected function formatUser(array $row): array
    {
        return [
            'id'            => (int) $row['id'],
            'username'      => (string) $row['username'],
            'display_name'  => (string) $row['display_name'],
            'email'         => (string) $row['email'],
            'note'          => (string) $row['note'],
            'is_admin'      => (int) $row['is_admin'] === 1,
            'status'        => (int) $row['status'],
            'last_login_at' => $this->isoDate($row['last_login_at'] ?? null),
            'last_login_ip' => (string) $row['last_login_ip'],
            'devices_count' => (int) ($row['devices_count'] ?? 0),
            'created_at'    => $this->isoDate($row['created_at'] ?? null),
        ];
    }

    protected function formatAudit(array $row, string $type): array
    {
        return [
            'id'           => (int) $row['id'],
            'type'         => $type,
            'rustdesk_id'  => (string) $row['rustdesk_id'],
            'action'       => (string) $row['action'],
            'ip'           => (string) $row['ip'],
            'uuid'         => (string) $row['uuid'],
            'conn_id'      => $type === 'conn' && isset($row['conn_id']) && $row['conn_id'] !== null ? (int) $row['conn_id'] : null,
            'created_at'   => $this->isoDate($row['created_at'] ?? null),
            'device_alias' => (string) ($row['device_alias'] ?? ''),
        ];
    }

    protected function settingsData(): array
    {
        return [
            'site_name'                => (string) panel_setting('site_name', 'RustPanel'),
            'public_url'               => (string) panel_setting('public_url', ''),
            'online_threshold_seconds' => (int) panel_setting('online_threshold_seconds', 240),
            'audit_retention_days'     => (int) panel_setting('audit_retention_days', 180),
            'sysinfo_version'          => (int) panel_setting('sysinfo_version', 1),
            'theme_default'            => (string) panel_setting('theme_default', 'dark'),
            'default_language'         => (string) panel_setting('default_language', 'es'),
        ];
    }
}
