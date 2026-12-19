<?php

namespace App\Controllers\Api;

use App\Models\DeviceModel;
use App\Models\PeerModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * POST /api/sysinfo y POST /api/sysinfo_ver (públicos).
 */
class Sysinfo extends BaseApiController
{
    public function index(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            $raw  = $this->rawBody();
            $data = $this->input();

            if ($data === [] && trim($raw) !== '') {
                $decoded = json_decode($raw, true);

                if (is_array($decoded)) {
                    $data = $decoded;
                }
            }

            $uuid = trim((string) ($data['uuid'] ?? ''));

            if (($limited = $this->throttle('pub-sysinfo', 60, MINUTE, $uuid !== '' ? 'u_' . $uuid : null)) !== null) {
                return $limited;
            }

            (new DeviceModel())->upsertFromSysinfo($data, $raw, (string) $this->request->getIPAddress());

            // Si el equipo está vinculado a un usuario, completa su entrada en la libreta.
            try {
                $normalized = DeviceModel::normalizeUuid((string) ($data['uuid'] ?? ''), (string) ($data['id'] ?? ''));

                if ($normalized !== '') {
                    $device = (new DeviceModel())->findByUuid($normalized);

                    if ($device !== null && ! empty($device['user_id'])) {
                        (new PeerModel())->ensurePeerFromDevice((int) $device['user_id'], $device);
                    }
                }
            } catch (\Throwable $e) {
                log_message('error', 'No se pudo actualizar la libreta desde sysinfo: {message}', ['message' => $e->getMessage()]);
            }

            return $this->plain('SYSINFO_UPDATED');
        });
    }

    public function version(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            if (($limited = $this->throttle('pub-sysinfo-ver', 120, MINUTE)) !== null) {
                return $limited;
            }

            $version = (string) panel_setting('sysinfo_version', '1');

            return $this->plain($version !== '' ? $version : '1');
        });
    }
}
