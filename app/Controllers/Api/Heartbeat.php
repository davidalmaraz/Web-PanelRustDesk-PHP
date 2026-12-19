<?php

namespace App\Controllers\Api;

use App\Models\DeviceModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * POST /api/heartbeat (público).
 */
class Heartbeat extends BaseApiController
{
    public function index(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            $data = $this->input();
            $id   = (string) ($data['id'] ?? $data['rustdesk_id'] ?? '');
            $uuid = (string) ($data['uuid'] ?? '');

            if (($limited = $this->throttle('pub-heartbeat', 120, MINUTE, $uuid !== '' ? 'u_' . $uuid : null)) !== null) {
                return $limited;
            }

            (new DeviceModel())->upsertFromHeartbeat($id, $uuid, (string) $this->request->getIPAddress());

            return $this->json(['modified_at' => 0]);
        });
    }
}
