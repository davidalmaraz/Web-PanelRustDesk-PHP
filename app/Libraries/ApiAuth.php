<?php

namespace App\Libraries;

use App\Models\LoginAttemptModel;
use App\Models\TokenModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\RequestInterface;

/**
 * Resolución de Bearer token (tabla auth_tokens) y throttle de login.
 */
class ApiAuth
{
    /**
     * Intervalo mínimo (segundos) entre escrituras de last_used_at.
     */
    private const TOUCH_INTERVAL = 300;

    private RequestInterface $request;
    private ?array $user = null;
    private ?array $token = null;
    private bool $resolved = false;

    public function __construct(?RequestInterface $request = null)
    {
        $this->request = $request ?? service('request');
    }

    /**
     * Devuelve el token plano del header Authorization: Bearer <token>.
     */
    public function bearerToken(): ?string
    {
        $header = $this->request->getHeaderLine('Authorization');

        if ($header === '' && isset($_SERVER['HTTP_AUTHORIZATION'])) {
            $header = (string) $_SERVER['HTTP_AUTHORIZATION'];
        }

        if (preg_match('/^\s*Bearer\s+(\S+)\s*$/i', $header, $matches) === 1) {
            return $matches[1];
        }

        return null;
    }

    /**
     * Usuario autenticado o null (token inválido, revocado, expirado o usuario deshabilitado).
     */
    public function authenticate(): ?array
    {
        if ($this->resolved) {
            return $this->user;
        }

        $this->resolved = true;
        $plain          = $this->bearerToken();

        if ($plain === null || $plain === '') {
            return null;
        }

        $tokenModel = new TokenModel();
        $row        = $tokenModel->findValidByHash(hash('sha256', $plain));

        if ($row === null) {
            return null;
        }

        $user = (new UserModel())->findById((int) $row['user_id']);

        if ($user === null || (int) $user['status'] !== 1) {
            return null;
        }

        if ($this->needsTouch($row)) {
            $tokenModel->touch((int) $row['id']);
        }

        $this->token = $row;
        $this->user  = $user;

        return $this->user;
    }

    /**
     * Solo se actualiza last_used_at si nunca se usó o pasaron más de 300 s.
     */
    private function needsTouch(array $token): bool
    {
        $lastUsed = $token['last_used_at'] ?? null;

        if (! is_string($lastUsed) || $lastUsed === '') {
            return true;
        }

        $timestamp = strtotime($lastUsed . ' UTC');

        if ($timestamp === false) {
            return true;
        }

        return $timestamp <= time() - self::TOUCH_INTERVAL;
    }

    public function token(): ?array
    {
        if (! $this->resolved) {
            $this->authenticate();
        }

        return $this->token;
    }

    public function user(): ?array
    {
        if (! $this->resolved) {
            $this->authenticate();
        }

        return $this->user;
    }

    // ------------------------------------------------------------------
    // Throttle de login reutilizable (API y panel)
    // ------------------------------------------------------------------

    public function isLoginThrottled(string $ip, string $username): bool
    {
        return (new LoginAttemptModel())->isThrottled($ip, $username);
    }

    public function recordLoginAttempt(string $ip, string $username, bool $success): void
    {
        (new LoginAttemptModel())->record($ip, $username, $success);
    }
}
