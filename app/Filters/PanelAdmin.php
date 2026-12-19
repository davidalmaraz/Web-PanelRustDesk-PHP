<?php

namespace App\Filters;

use App\Models\UserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Exige rol administrador en rutas del panel.
 */
class PanelAdmin implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $userId = session('user_id');
        $user   = $userId !== null ? (new UserModel())->findById((int) $userId) : null;

        if ($user === null || (int) $user['status'] !== 1) {
            if ($this->isPanelApiRequest($request)) {
                return service('response')
                    ->setStatusCode(401)
                    ->setJSON(['ok' => false, 'error' => 'Sesión no válida o expirada']);
            }

            return redirect()->to('/login');
        }

        if ((int) $user['is_admin'] !== 1) {
            if ($this->isPanelApiRequest($request)) {
                return service('response')
                    ->setStatusCode(403)
                    ->setJSON(['ok' => false, 'error' => 'Se requiere rol administrador']);
            }

            return redirect()->to('/panel');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }

    private function isPanelApiRequest(RequestInterface $request): bool
    {
        $path = $request instanceof IncomingRequest
            ? $request->getPath()
            : (string) $request->getUri()->getPath();
        $path = trim($path, '/');

        return str_starts_with($path, 'panel/api') || str_contains($path, '/panel/api');
    }
}
