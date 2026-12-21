# Changelog

## [1.1.1] — 2026-12-21

- `vendor/` de producción incluido en el repositorio (4,01 MB, versiones fijadas por `composer.lock`,
  sin PHPUnit/Faker): clonar y ejecutar sin `composer install`.
- `.gitignore` deja de ignorar `vendor/`; README, web del proyecto y CI actualizados.

## [1.1.0] — 2026-12-19

- Multiidioma completo con claves de CodeIgniter 4: español por defecto, inglés, chino simplificado,
  ruso, portugués, francés y alemán (Panel, Messages y Validation).
- Selector de idioma en el panel y en login/setup (`?lang=xx`, sesión y cookie `rp_locale`).
- Ajuste `default_language` en Ajustes para el idioma de nuevos visitantes.
- `GET /i18n/{locale}.js` + `i18n.js` para JavaScript; fechas y números con `Intl`.
- Errores de la API localizados según `Accept-Language`; 404 traducido.
- Capturas y vídeo actualizados; documentación de i18n y pruebas.

## [1.0.1] — 2026-12-19

Primera versión pública.

- API compatible con RustDesk 1.2–1.5: login, logout, currentUser, heartbeat, sysinfo, sysinfo_ver,
  libreta legacy y nueva, auditoría y grupos.
- Panel PWA (CodeIgniter 4.7 + MySQL): dashboard, equipos, baúl cifrado, libreta, grupos, usuarios,
  auditoría y ajustes.
- Grupos de dispositivos con compartición entre usuarios (permisos 1/2/3).
- Endurecimiento: CSRF, rate limits, tokens revocables, CSP, baúl por propietario, 404 propios.
- Documentación: README, especificación, contrato de grupos, registro de pruebas y web del proyecto.
