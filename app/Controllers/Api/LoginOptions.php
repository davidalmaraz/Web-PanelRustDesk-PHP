<?php

namespace App\Controllers\Api;

use CodeIgniter\HTTP\ResponseInterface;

/**
 * GET /api/login-options (público).
 */
class LoginOptions extends BaseApiController
{
    public function index(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            return $this->json([]);
        });
    }
}
