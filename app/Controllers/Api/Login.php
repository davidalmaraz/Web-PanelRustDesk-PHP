<?php

namespace App\Controllers\Api;

use App\Models\DeviceModel;
use App\Models\PeerModel;
use App\Models\TokenModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * POST /api/login (público).
 */
class Login extends BaseApiController
{
    public function index(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            $data     = $this->input();
            $username = trim((string) ($data['username'] ?? ''));
            $password = (string) ($data['password'] ?? '');
            $ip       = (string) $this->request->getIPAddress();

            if ($username === '' || $password === '') {
                return $this->failApi(lang('Messages.api_credentials_required'), 400);
            }

            if ($this->apiAuth->isLoginThrottled($ip, $username)) {
                return $this->failApi(lang('Messages.api_too_many_login_attempts'), 429);
            }

            $userModel = new UserModel();
            $user      = $userModel->findByUsername($username);

            if ($user === null || ! password_verify($password, (string) $user['password_hash'])) {
                $this->apiAuth->recordLoginAttempt($ip, $username, false);

                return $this->failApi(lang('Messages.api_invalid_credentials'), 401);
            }

            if ((int) $user['status'] !== 1) {
                $this->apiAuth->recordLoginAttempt($ip, $username, false);

                return $this->failApi(lang('Messages.api_user_disabled'), 403);
            }

            $this->apiAuth->recordLoginAttempt($ip, $username, true);

            $rustdeskId = (string) ($data['id'] ?? $data['my_id'] ?? '');
            $uuid       = (string) ($data['uuid'] ?? '');
            $autoLogin  = filter_var($data['autoLogin'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $platform   = $this->extractPlatform($data);

            $tokenModel = new TokenModel();
            $token      = $tokenModel->issue((int) $user['id'], $rustdeskId, $uuid, $platform, $autoLogin);

            (new DeviceModel())->upsertFromLogin((int) $user['id'], $rustdeskId, $uuid, $ip);
            $userModel->updateLastLogin((int) $user['id'], $ip);

            // Auto-añade el equipo a la libreta personal del usuario (sin pisar datos existentes).
            try {
                $normalized = DeviceModel::normalizeUuid($uuid, $rustdeskId);

                if ($normalized !== '') {
                    $device = (new DeviceModel())->findByUuid($normalized);

                    if ($device !== null) {
                        (new PeerModel())->ensurePeerFromDevice((int) $user['id'], $device);
                    }
                }
            } catch (\Throwable $e) {
                log_message('error', 'No se pudo añadir el equipo a la libreta: {message}', ['message' => $e->getMessage()]);
            }

            return $this->json([
                'access_token' => $token,
                'type'         => 'access_token',
                'user'         => $this->userPayload($user),
            ]);
        });
    }

    private function extractPlatform(array $data): string
    {
        if (isset($data['platform']) && is_scalar($data['platform'])) {
            return (string) $data['platform'];
        }

        if (isset($data['deviceInfo']) && is_array($data['deviceInfo'])) {
            foreach (['os', 'platform', 'name'] as $key) {
                if (isset($data['deviceInfo'][$key]) && is_scalar($data['deviceInfo'][$key])) {
                    return (string) $data['deviceInfo'][$key];
                }
            }
        }

        return '';
    }
}
