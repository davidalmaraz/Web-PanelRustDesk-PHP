# RustPanel v1.1.0

Actualización de RustPanel (`Web-PanelRustDesk-PHP`) centrada en el **multiidioma** del panel.
Mantiene todo lo de la v1.0.1 (API RustDesk 1.2–1.5.5, libreta, baúl cifrado, grupos, auditoría, PWA)
y añade la traducción completa de la interfaz, los mensajes y la validación.

## Novedades

- **Siete idiomas** con **español por defecto**:

  | Código | Idioma |
  |---|---|
  | `es` | Español (por defecto) |
  | `en` | English |
  | `zh` | 简体中文 (chino simplificado) |
  | `ru` | Русский |
  | `pt` | Português |
  | `fr` | Français |
  | `de` | Deutsch |

- **Claves de CodeIgniter 4** en `app/Language/{locale}/`:
  - `Panel.php`: 472 claves de interfaz (vistas + JavaScript).
  - `Messages.php`: 80 claves de backend, login, setup, 404 y API.
  - `Validation.php`: 55 claves de validación (en `es`, `pt`, `de`, `fr`, `ru`, `zh`; `en` usa el del framework).
- **Selector de idioma** en la barra superior del panel y en login/setup. Cambia con `?lang=xx`
  (se guarda en sesión y cookie `rp_locale` durante un año).
- **Idioma por defecto configurable** en Ajustes → *Idioma por defecto* (`default_language`, por defecto `es`).
  Solo afecta a visitantes nuevos; quien ya eligió idioma conserva el suyo.
- **JavaScript traducido**: nuevo `public/assets/js/i18n.js` (`t()`, `currentLocale()`) y carga de
  `GET /i18n/{locale}.js` (`window.RP_I18N`) desde los layouts, compatible con la CSP (`script-src 'self'`).
- **Fechas y números** con `Intl` según el idioma activo; textos relativos traducidos.
- **API RustDesk**: los mensajes de error se localizan según `Accept-Language` (si no llega, usan
  `default_language` o `es`). Las respuestas correctas no cambian.
- **404 propio** traducido (HTML en el panel y JSON en la API).
- `database.sql` incluye `default_language = es` en `settings`. No hay migración de esquema nueva:
  en instalaciones existentes basta con guardar el ajuste desde Ajustes o insertar la fila.

## Actualizar desde la v1.0.1

1. Reemplaza `app/`, `public/` y `database.sql` por los de esta versión (conserva tu `.env` y `vendor/`).
2. Si tenías el service worker antiguo, haz un Ctrl+Shift+R una vez (la caché pasa a `rustpanel-v5`).
3. Opcional: inserta el ajuste en tu base de datos:
   ```sql
   INSERT IGNORE INTO settings (setting_key, setting_value, updated_at)
   VALUES ('default_language', 'es', UTC_TIMESTAMP());
   ```
4. Entra en Ajustes y elige el idioma por defecto que quieras para nuevos visitantes.

## Pruebas de esta versión

- `php -l`: 135 archivos PHP sin errores · `node --check`: 13 archivos JS sin errores.
- Paridad exacta de claves y placeholders en los 7 idiomas (Panel, Messages, Validation).
- `GET /login?lang=xx`, login real y `GET /panel` en los 7 idiomas: `<html lang>`, navegación y textos
  traducidos, sin claves sin resolver, `panel/api/stats` 200.
- `GET /i18n/{locale}.js` en los 7 idiomas (y fallback de un locale inexistente a `es`).
- `Accept-Language` en los 7 idiomas: error de `currentUser` traducido.
- `default_language`: `PUT` a `en` → un visitante nuevo ve inglés; al restaurar `es` vuelve a español.
- Detalle completo en `docs/PRUEBAS.md` (sección 7) y contrato en `docs/I18N.md`.

No revisado por hablantes nativos de cada idioma; las capturas nuevas están en `es`, `en`, `zh` y `ru`.

## Recursos

- Web del proyecto: https://davidalmaraz.github.io/Web-PanelRustDesk-PHP/
- Vídeo demostrativo (42 s, incluye diapositiva de multiidioma): `rustpanel-demo.mp4` adjunto a esta release
- Código fuente: `Web-PanelRustDesk-PHP-1.1.0.zip` adjunto a esta release
- Documentación: `docs/ESPECIFICACION.md`, `docs/GRUPOS.md`, `docs/I18N.md`, `docs/PRUEBAS.md`

## Licencia

MIT © 2026 David Almaraz.
