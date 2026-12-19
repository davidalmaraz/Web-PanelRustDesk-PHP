<?php

use App\Models\SettingModel;

/**
 * Devuelve todos los ajustes efectivos (almacenados + valores por defecto).
 *
 * @param bool $refresh Fuerza recarga desde la base de datos.
 *
 * @return array<string, string|null>
 */
function panel_settings_all(bool $refresh = false): array
{
    static $cache = null;

    if ($cache === null || $refresh) {
        $cache = (new SettingModel())->all();
    }

    return $cache;
}

/**
 * Lee un ajuste del panel con valor por defecto.
 *
 * @param string $key
 * @param mixed  $default
 *
 * @return mixed
 */
function panel_setting(string $key, $default = null)
{
    $all = panel_settings_all();

    if (array_key_exists($key, $all) && $all[$key] !== null) {
        return $all[$key];
    }

    return $default;
}

/**
 * Guarda un ajuste del panel.
 *
 * @param string      $key
 * @param string|null $value
 */
function panel_setting_set(string $key, $value): void
{
    (new SettingModel())->setValue($key, $value);
    panel_settings_all(true);
}
