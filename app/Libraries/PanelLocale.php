<?php

namespace App\Libraries;

use CodeIgniter\HTTP\RequestInterface;

/**
 * Resuelve y aplica el idioma del panel.
 *
 * Orden: ?lang válido -> sesión (`locale`) -> cookie (`rp_locale`) ->
 * ajuste `default_language` -> `es`.
 */
class PanelLocale
{
    /**
     * Idiomas soportados: código => nombre nativo.
     *
     * @var array<string, string>
     */
    private const SUPPORTED = [
        'es' => 'Español',
        'en' => 'English',
        'zh' => '简体中文',
        'ru' => 'Русский',
        'pt' => 'Português',
        'fr' => 'Français',
        'de' => 'Deutsch',
    ];

    private const COOKIE_NAME = 'rp_locale';
    private const COOKIE_TTL  = 31536000;

    /**
     * @return array<string, string>
     */
    public static function supported(): array
    {
        return self::SUPPORTED;
    }

    public static function isSupported(string $locale): bool
    {
        return array_key_exists($locale, self::SUPPORTED);
    }

    /**
     * Resuelve el idioma de la petición sin aplicarlo todavía.
     */
    public static function resolve(RequestInterface $request): string
    {
        // 1. ?lang=xx válido: se guarda en sesión y cookie.
        $query = method_exists($request, 'getGet') ? $request->getGet('lang') : null;

        if (is_string($query)) {
            $candidate = strtolower(trim($query));

            if (self::isSupported($candidate)) {
                session()->set('locale', $candidate);
                service('response')->setCookie(self::COOKIE_NAME, $candidate, self::COOKIE_TTL);

                return $candidate;
            }
        }

        // 2. Sesión.
        $sessionLocale = session('locale');

        if (is_string($sessionLocale) && self::isSupported($sessionLocale)) {
            return $sessionLocale;
        }

        // 3. Cookie.
        $cookieLocale = method_exists($request, 'getCookie') ? $request->getCookie(self::COOKIE_NAME) : null;

        if (is_string($cookieLocale) && self::isSupported($cookieLocale)) {
            return $cookieLocale;
        }

        // 4. Ajuste default_language.
        helper('settings');

        $default = (string) panel_setting('default_language', 'es');

        if (self::isSupported($default)) {
            return $default;
        }

        // 5. Español por defecto.
        return 'es';
    }

    /**
     * Resuelve el idioma y lo aplica a CI4 (servicio de idioma y petición).
     */
    public static function apply(RequestInterface $request): string
    {
        $locale = self::resolve($request);

        service('language')->setLocale($locale);

        if (method_exists($request, 'setLocale')) {
            $request->setLocale($locale);
        }

        return $locale;
    }
}
