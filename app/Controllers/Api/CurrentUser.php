<?php

namespace App\Controllers\Api;

use CodeIgniter\HTTP\ResponseInterface;

/**
 * POST /api/currentUser (bearer).
 */
class CurrentUser extends BaseApiController
{
    public function index(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            $user = $this->apiAuth->authenticate();

            if ($user === null) {
                return $this->failApi('Token inválido o expirado', 401);
            }

            return $this->json($this->userPayload($user));
        });
    }
}
