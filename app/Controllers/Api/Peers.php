<?php

namespace App\Controllers\Api;

use App\Models\GroupModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * GET /api/peers
 *
 * Equipos accesibles a través de los grupos (propios y compartidos).
 */
class Peers extends BaseApiController
{
    public function index(): ResponseInterface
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
            $result  = (new GroupModel())->accessiblePeers((int) $user['id'], $isAdmin, $current, $pageSize);

            return $this->json([
                'total' => $result['total'],
                'data'  => $result['items'],
            ]);
        });
    }
}
