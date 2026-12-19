<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Libraries\ApiAuth;
use App\Libraries\PanelLocale;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Base de los controladores de la API RustDesk (/api/*).
 */
abstract class BaseApiController extends BaseController
{
    protected ApiAuth $apiAuth;
    protected string $locale = 'es';

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        helper('settings');
        $this->apiAuth = new ApiAuth($this->request);
        $this->locale  = $this->applyClientLocale();
    }

    /**
     * Aplica el idioma de la API RustDesk según Accept-Language
     * (primer idioma soportado; si no, default_language o `es`).
     */
    protected function applyClientLocale(): string
    {
        $supported = PanelLocale::supported();
        $locale    = null;

        if (method_exists($this->request, 'getHeaderLine')) {
            $header = trim((string) $this->request->getHeaderLine('Accept-Language'));

            if ($header !== '') {
                foreach (explode(',', $header) as $part) {
                    $tag = strtolower(trim(explode(';', $part, 2)[0]));

                    if ($tag === '') {
                        continue;
                    }

                    $primary = explode('-', str_replace('_', '-', $tag), 2)[0];

                    if (array_key_exists($primary, $supported)) {
                        $locale = $primary;
                        break;
                    }
                }
            }
        }

        if ($locale === null) {
            $default = (string) panel_setting('default_language', 'es');
            $locale  = array_key_exists($default, $supported) ? $default : 'es';
        }

        service('language')->setLocale($locale);

        if (method_exists($this->request, 'setLocale')) {
            $this->request->setLocale($locale);
        }

        return $locale;
    }

    /**
     * 204 para preflight OPTIONS (las cabeceras CORS las pone ApiCors).
     */
    public function options(): ResponseInterface
    {
        return $this->response->setStatusCode(204)->setBody('');
    }

    /**
     * Envoltorio con captura global de excepciones → JSON 500 genérico.
     */
    protected function handle(callable $callback): ResponseInterface
    {
        try {
            $result = $callback();

            return $result instanceof ResponseInterface ? $result : $this->response;
        } catch (Throwable $e) {
            log_message('error', 'API error: {message} en {file}:{line}', [
                'message' => $e->getMessage(),
                'file'    => $e->getFile(),
                'line'    => $e->getLine(),
            ]);

            return $this->json(['error' => lang('Messages.api_internal_error')], 500);
        }
    }

    protected function json($data, int $status = 200): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setJSON($data);
    }

    protected function plain(string $text, int $status = 200): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setContentType('text/plain')->setBody($text);
    }

    protected function emptyOk(): ResponseInterface
    {
        return $this->response->setStatusCode(200)->setBody('');
    }

    protected function failApi(string $message, int $status = 400): ResponseInterface
    {
        return $this->json(['error' => $message], $status);
    }

    /**
     * Rate limit para endpoints públicos.
     *
     * Aplica SIEMPRE un límite por IP (holgado, evita el bypass rotando UUID) y,
     * cuando se conoce el equipo, un límite más estricto por UUID.
     * Devuelve la respuesta 429 si se supera la capacidad, o null si pasa.
     */
    protected function throttle(string $key, int $capacity, int $seconds, ?string $scope = null): ?ResponseInterface
    {
        $ip   = preg_replace('/[^a-zA-Z0-9._-]/', '_', (string) $this->request->getIPAddress()) ?? 'ip';
        $uuid = preg_replace('/[^a-zA-Z0-9._-]/', '_', trim((string) $scope)) ?? '';

        if ($uuid !== '' && $this->hitBucket($key . '_u_' . $uuid, $capacity, $seconds)) {
            return $this->failApi(lang('Messages.api_too_many_requests'), 429);
        }

        // Sin UUID se aplica el cupo indicado a la IP; con UUID, un tope por IP más amplio.
        $ipCapacity = $uuid !== '' ? max($capacity * 4, 600) : $capacity;

        if ($this->hitBucket($key . '_ip_' . $ip, $ipCapacity, $seconds)) {
            return $this->failApi(lang('Messages.api_too_many_requests'), 429);
        }

        return null;
    }

    /**
     * Registra un impacto en la ventana deslizante y dice si se superó el cupo.
     */
    private function hitBucket(string $bucket, int $capacity, int $seconds): bool
    {
        $cache = service('cache');
        $now   = time();

        $hits = $cache->get($bucket);
        $hits = is_array($hits) ? array_values(array_filter(
            $hits,
            static fn ($ts): bool => is_int($ts) && $ts > $now - $seconds
        )) : [];

        if (count($hits) >= $capacity) {
            return true;
        }

        $hits[] = $now;
        $cache->save($bucket, $hits, $seconds);

        return false;
    }

    /**
     * Cuerpo de la petición como array (JSON con fallback a POST/raw).
     */
    protected function input(): array
    {
        $data = $this->inputAny();

        return is_array($data) ? $data : [];
    }

    /**
     * Cuerpo tal cual: objeto (array asociativo), lista o escalar.
     *
     * @return mixed
     */
    protected function inputAny()
    {
        try {
            $decoded = $this->request->getJSON(true);

            if (is_array($decoded)) {
                return $decoded;
            }
        } catch (Throwable $e) {
            // JSON inválido o cuerpo de formulario: se intenta con POST/raw.
        }

        $post = $this->request->getPost();

        if (is_array($post) && $post !== []) {
            return $post;
        }

        $raw = (string) $this->request->getBody();

        if (trim($raw) !== '') {
            $decoded = json_decode($raw, true);

            if (json_last_error() === JSON_ERROR_NONE) {
                return $decoded;
            }

            parse_str($raw, $parsed);

            if (is_array($parsed) && $parsed !== []) {
                return $parsed;
            }
        }

        return [];
    }

    /**
     * Cuerpo como lista de elementos (objeto único → [objeto]).
     */
    protected function inputItems(): array
    {
        $data = $this->inputAny();

        if (! is_array($data) || $data === []) {
            return [];
        }

        if (array_is_list($data)) {
            return $data;
        }

        return [$data];
    }

    protected function rawBody(): string
    {
        $raw = $this->request->getBody();

        return is_string($raw) ? $raw : '';
    }

    /**
     * Objeto user exacto que espera el cliente RustDesk (login / currentUser).
     */
    protected function userPayload(array $user): array
    {
        return [
            'name'         => (string) $user['username'],
            'display_name' => (string) $user['display_name'],
            'avatar'       => '',
            'email'        => (string) $user['email'],
            'note'         => (string) $user['note'],
            'status'       => (int) $user['status'],
            'is_admin'     => (int) $user['is_admin'] === 1,
        ];
    }
}
