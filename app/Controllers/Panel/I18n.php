<?php

namespace App\Controllers\Panel;

use App\Controllers\BaseController;
use App\Libraries\PanelLocale;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Puente JS de traducciones del panel: GET /i18n/{locale}.js
 *
 * Es público (sin auth) y devuelve `window.RP_I18N = {...Panel.php...};`.
 */
class I18n extends BaseController
{
    public function script(string $locale): ResponseInterface
    {
        $locale = strtolower(trim($locale));

        if (! PanelLocale::isSupported($locale)) {
            $locale = 'es';
        }

        $path  = APPPATH . 'Language/' . $locale . '/Panel.php';
        $lines = [];

        if (is_file($path)) {
            $loaded = require $path;

            if (is_array($loaded)) {
                $lines = $loaded;
            }
        }

        $json = json_encode(
            $lines,
            JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        );

        if ($json === false) {
            $json = '{}';
        }

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'application/javascript; charset=utf-8')
            ->setHeader('Cache-Control', 'public, max-age=300')
            ->setBody('window.RP_I18N = ' . $json . ';');
    }
}
