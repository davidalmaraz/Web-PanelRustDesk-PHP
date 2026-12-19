<?php

namespace App\Controllers\Api;

use App\Models\TokenModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * POST /api/logout (revoca tokens del equipo y del bearer si existe).
 */
class Logout extends BaseApiController
{
    public function index(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            $user  = $this->apiAuth->authenticate();
            $token = $this->apiAuth->token();
            $data  = $this->input();

            $myId = trim((string) ($data['id'] ?? $data['my_id'] ?? ''));
            $uuid = trim((string) ($data['uuid'] ?? ''));

            $tokenModel = new TokenModel();

            // Sin bearer válido no se revoca nada (evita cerrar sesiones ajenas por my_id+uuid).
            if ($user !== null && $myId !== '' && $uuid !== '') {
                $tokenModel->revokeByUserAndDevice((int) $user['id'], $myId, $uuid);
            }

            if ($token !== null) {
                $tokenModel->revokeByHash((string) $token['token_hash']);
            }

            return $this->json(['ok' => true]);
        });
    }
}
