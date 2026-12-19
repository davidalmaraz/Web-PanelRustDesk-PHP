<?php

namespace App\Controllers\Api;

use App\Models\GroupModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * GET /api/users
 *
 * Usuarios visibles en la pestaña Grupos del cliente: uno mismo, dueños de
 * grupos compartidos y destinatarios de grupos propios (admin: todos).
 */
class Users extends BaseApiController
{
    public function index(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            $user = $this->apiAuth->authenticate();

            if ($user === null) {
                return $this->failApi(lang('Messages.api_invalid_token'), 401);
            }

            $isAdmin = (int) ($user['is_admin'] ?? 0) === 1;
            $rows    = (new GroupModel())->accessibleUsers((int) $user['id'], $isAdmin);

            $data = [];

            foreach ($rows as $row) {
                $data[] = [
                    'name'         => (string) $row['username'],
                    'display_name' => (string) ($row['display_name'] ?? ''),
                    'email'        => (string) ($row['email'] ?? ''),
                    'note'         => (string) ($row['note'] ?? ''),
                    'status'       => (int) ($row['status'] ?? 1),
                    'is_admin'     => (int) ($row['is_admin'] ?? 0) === 1,
                ];
            }

            return $this->json(['total' => count($data), 'data' => $data]);
        });
    }
}
