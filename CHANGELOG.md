# Changelog

## [1.0.1] — 2026-12-19

Primera versión pública.

- API compatible con RustDesk 1.2–1.5: login, logout, currentUser, heartbeat, sysinfo, sysinfo_ver,
  libreta legacy y nueva, auditoría y grupos.
- Panel PWA (CodeIgniter 4.7 + MySQL): dashboard, equipos, baúl cifrado, libreta, grupos, usuarios,
  auditoría y ajustes.
- Grupos de dispositivos con compartición entre usuarios (permisos 1/2/3).
- Endurecimiento: CSRF, rate limits, tokens revocables, CSP, baúl por propietario, 404 propios.
- Documentación: README, especificación, contrato de grupos, registro de pruebas y web del proyecto.
