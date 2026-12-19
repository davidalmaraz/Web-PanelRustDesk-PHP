<?php

namespace App\Controllers\Api;

use App\Models\GroupModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * GET /api/device-group/accessible
 *
 * Grupos de dispositivos visibles para el usuario autenticado (propios y
 * compartidos). El cliente RustDesk solo consume el campo `name`.
 */
class DeviceGroups extends BaseApiController
{
    public function accessible(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            $user = $this->apiAuth->authenticate();

            if ($user === null) {
                return $this->failApi(lang('Messages.api_invalid_token'), 401);
            }

            $current  = max(1, (int) ($this->request->getGet('current') ?? 1));
            $pageSize = (int) ($this->request->getGet('pageSize') ?? 100);
            $pageSize = min(500, max(1, $pageSize));

            $isAdmin = (int) ($user['is_admin'] ?? 0) === 1;
            $result  = (new GroupModel())->accessibleGroups((int) $user['id'], $isAdmin, $current, $pageSize);

            $data = [];

            foreach ($result['items'] as $row) {
                $data[] = [
                    'name'  => (string) $row['name'],
                    'note'  => (string) ($row['note'] ?? ''),
                    'owner' => (string) ($row['owner_username'] ?? ''),
                ];
            }

            return $this->json(['total' => $result['total'], 'data' => $data]);
        });
    }
}
