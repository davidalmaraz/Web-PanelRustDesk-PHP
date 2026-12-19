<?php

namespace App\Filters;

use App\Models\UserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Exige sesión de panel válida.
 */
class PanelAuth implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $userId = session('user_id');
        $user   = null;

        if ($userId !== null) {
            $user = (new UserModel())->findById((int) $userId);
        }

        if ($user === null || (int) $user['status'] !== 1) {
            session()->remove('user_id');

            if ($this->isPanelApiRequest($request)) {
                \App\Libraries\PanelLocale::apply($request);

                return service('response')
                    ->setStatusCode(401)
                    ->setJSON(['ok' => false, 'error' => lang('Messages.session_expired')]);
            }

            return redirect()->to('/login');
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
