# RustPanel — Especificación técnica (contrato cerrado)

Panel web + API compatible con clientes RustDesk 1.2–1.5, en **CodeIgniter 4.7.x** (PHP 8.5),
MySQL/MariaDB. El panel **no sustituye** hbbs/hbbr: solo sincroniza libreta de direcciones,
heartbeat/sysinfo, auditoría y administración. Los clientes siguen usando los servidores
públicos de RustDesk (ID/Relay vacíos) y solo configuran `Servidor API`.

Fuente del protocolo (verificado en código real, no inventado):
- `rustdesk/rustdesk` master: `src/hbbs_http/sync.rs` (heartbeat/sysinfo), `flutter/lib/models/ab_model.dart`
  (libreta nueva y legacy), `flutter/lib/models/user_model.dart` (login/currentUser/logout),
  `flutter/lib/common/hbbs/hbbs.dart` (payloads), `flutter/lib/models/peer_model.dart` (campos de peer).
- `lantongxue/rustdesk-api-server` (Yii2, legacy): `config/router.php`, `controllers/*`.

## 0. Reglas para subagentes

- Stack: PHP 8.5, CI4 4.7.7 ya instalado en la raíz del proyecto. **No** ejecutar `composer`, `npm`, ni
  tocar `vendor/`, `system/` (no existe; el framework está en `vendor/`), `writable/`, `tests/`.
- Validar **cada** archivo PHP con `php -l` al terminar.
- No usar CDNs ni fuentes externas. Todo CSS/JS/imágenes locales.
- Textos de interfaz en español. Código y nombres de variables en inglés, comentarios breves en español.
- No editar archivos fuera de la lista cerrada asignada a cada subagente.
- No `git commit`, no `git reset`.

## 1. Esquema de base de datos (MySQL/MariaDB, utf8mb4_unicode_ci, InnoDB)

Migración CI4 en `app/Database/Migrations/2026-12-16-000001_CreateCoreTables.php` y script equivalente
`database.sql` (para importar por phpMyAdmin). Nombres exactos:

```sql
CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(64) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  display_name VARCHAR(128) NOT NULL DEFAULT '',
  email VARCHAR(190) NOT NULL DEFAULT '',
  note VARCHAR(255) NOT NULL DEFAULT '',
  status TINYINT NOT NULL DEFAULT 1,            -- 1 activo, 0 deshabilitado
  is_admin TINYINT NOT NULL DEFAULT 0,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  last_login_at DATETIME NULL,
  last_login_ip VARCHAR(45) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE address_books (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  guid CHAR(32) NOT NULL UNIQUE,
  name VARCHAR(64) NOT NULL DEFAULT 'My address book',
  created_at DATETIME NULL, updated_at DATETIME NULL,
  UNIQUE KEY uk_ab_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE peers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  ab_guid CHAR(32) NOT NULL,
  peer_id VARCHAR(64) NOT NULL,
  hash VARCHAR(255) NOT NULL DEFAULT '',
  username VARCHAR(128) NOT NULL DEFAULT '',
  hostname VARCHAR(190) NOT NULL DEFAULT '',
  platform VARCHAR(64) NOT NULL DEFAULT '',
  alias VARCHAR(190) NOT NULL DEFAULT '',
  tags TEXT NULL,                                -- JSON array de strings
  note TEXT NULL,
  login_name VARCHAR(128) NOT NULL DEFAULT '',
  device_group_name VARCHAR(128) NOT NULL DEFAULT '',
  force_always_relay TINYINT NOT NULL DEFAULT 0,
  rdp_port VARCHAR(16) NOT NULL DEFAULT '',
  rdp_username VARCHAR(128) NOT NULL DEFAULT '',
  raw LONGTEXT NULL,                             -- JSON original del cliente (fidelidad de round-trip)
  created_at DATETIME NULL, updated_at DATETIME NULL,
  UNIQUE KEY uk_peer_user (user_id, peer_id),
  KEY idx_peer_guid (ab_guid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tags (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  name VARCHAR(64) NOT NULL,
  color BIGINT UNSIGNED NOT NULL DEFAULT 4280391411,  -- color ARGB de Flutter (p.ej. 0xFF1E88E5)
  created_at DATETIME NULL, updated_at DATETIME NULL,
  UNIQUE KEY uk_tag_user (user_id, name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE devices (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  rustdesk_id VARCHAR(64) NOT NULL DEFAULT '',
  uuid VARCHAR(128) NOT NULL,
  user_id INT UNSIGNED NULL,                     -- último usuario que inició sesión en ese equipo
  alias VARCHAR(190) NOT NULL DEFAULT '',        -- alias del panel
  client_name VARCHAR(190) NOT NULL DEFAULT '',  -- cliente/empresa/grupo en el panel
  notes TEXT NULL,
  hostname VARCHAR(190) NOT NULL DEFAULT '',
  username VARCHAR(128) NOT NULL DEFAULT '',
  os VARCHAR(190) NOT NULL DEFAULT '',
  cpu VARCHAR(190) NOT NULL DEFAULT '',
  memory BIGINT UNSIGNED NULL,
  version VARCHAR(32) NOT NULL DEFAULT '',
  last_ip VARCHAR(45) NOT NULL DEFAULT '',
  raw LONGTEXT NULL,
  first_seen_at DATETIME NULL,
  last_seen_at DATETIME NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  UNIQUE KEY uk_device_uuid (uuid),
  KEY idx_device_rid (rustdesk_id),
  KEY idx_device_seen (last_seen_at),
  KEY idx_device_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE auth_tokens (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,           -- sha256 hex del token en claro
  my_id VARCHAR(64) NOT NULL DEFAULT '',         -- id RustDesk del equipo
  uuid VARCHAR(128) NOT NULL DEFAULT '',
  platform VARCHAR(64) NOT NULL DEFAULT '',
  expires_at DATETIME NULL,
  revoked TINYINT NOT NULL DEFAULT 0,
  created_at DATETIME NULL, last_used_at DATETIME NULL,
  KEY idx_tok_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE login_attempts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ip VARCHAR(45) NOT NULL DEFAULT '',
  username VARCHAR(64) NOT NULL DEFAULT '',
  success TINYINT NOT NULL DEFAULT 0,
  created_at DATETIME NULL,
  KEY idx_att_ip (ip, created_at), KEY idx_att_user (username, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE audit_conns (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  rustdesk_id VARCHAR(64) NOT NULL DEFAULT '',
  action VARCHAR(32) NOT NULL DEFAULT '',
  conn_id BIGINT NULL,
  session_id VARCHAR(64) NOT NULL DEFAULT '',
  ip VARCHAR(45) NOT NULL DEFAULT '',
  uuid VARCHAR(128) NOT NULL DEFAULT '',
  raw LONGTEXT NULL,
  created_at DATETIME NULL,
  KEY idx_ac_time (created_at), KEY idx_ac_rid (rustdesk_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE audit_actions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  rustdesk_id VARCHAR(64) NOT NULL DEFAULT '',
  action VARCHAR(64) NOT NULL DEFAULT '',
  ip VARCHAR(45) NOT NULL DEFAULT '',
  uuid VARCHAR(128) NOT NULL DEFAULT '',
  raw LONGTEXT NULL,
  created_at DATETIME NULL,
  KEY idx_aa_time (created_at), KEY idx_aa_rid (rustdesk_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE settings (
  setting_key VARCHAR(64) PRIMARY KEY,
  setting_value TEXT NULL,
  updated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE device_credentials (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  device_id BIGINT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NULL,                     -- dueño del secreto (creador); admin ve todos
  label VARCHAR(128) NOT NULL,
  secret_enc TEXT NOT NULL,                      -- cifrado con service('encrypter'), guardado en base64
  created_by INT UNSIGNED NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  KEY idx_cred_device (device_id),
  KEY idx_cred_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

Ajustes iniciales (`settings`): `site_name=RustPanel`, `public_url=''` (vacío = usar baseURL),
`online_threshold_seconds=240`, `audit_retention_days=180`, `sysinfo_version=1`, `theme_default=dark`,
`default_language=es`.

### Multiidioma

El panel está disponible en `es` (por defecto), `en`, `zh`, `ru`, `pt`, `fr` y `de`. El locale se resuelve
con `?lang=xx` → sesión → cookie `rp_locale` → ajuste `default_language` → `es`. Los textos de interfaz
viven en `app/Language/{locale}/Panel.php`, los mensajes de backend/API/404 en `Messages.php` y la
validación de CI4 en `Validation.php`. El JavaScript los recibe por `GET /i18n/{locale}.js`
(`window.RP_I18N`). El idioma por defecto se configura en Ajustes (`default_language`). Detalle en
`docs/I18N.md`.

## 2. API RustDesk (montada en `/api/...`, sin CSRF)

Cabecera de auth: `Authorization: Bearer <token>`. Respuestas de error: `{"error":"mensaje"}` con
HTTP 400/401/403/429. Los endpoints marcados "público" NO requieren token (el cliente los manda sin auth).

| Método | Ruta | Auth | Respuesta |
|---|---|---|---|
| GET | `/api/login-options` | público | `[]` |
| POST | `/api/login` | público | ver abajo |
| POST | `/api/logout` | bearer | `{"ok":true}` |
| POST | `/api/currentUser` | bearer | objeto usuario |
| POST | `/api/heartbeat` | público | `{"modified_at":0}` |
| POST | `/api/sysinfo` | público | texto plano `SYSINFO_UPDATED` |
| POST | `/api/sysinfo_ver` | público | texto plano `1` (valor de `settings.sysinfo_version`) |
| GET | `/api/ab` | bearer | legacy pull: `null` o `{"licensed_devices":0,"data":"<json-string>"}` |
| POST | `/api/ab` | bearer | legacy push: `null` |
| POST | `/api/ab/settings` | bearer | `{"max_peer_one_ab":0}` |
| POST | `/api/ab/personal` | bearer | `{"guid":"<guid>"}` |
| POST | `/api/ab/shared/profiles?current=1&pageSize=100` | bearer | `{"total":0,"data":[]}` |
| POST | `/api/ab/peers?current=1&pageSize=100&ab=<guid>` | bearer | `{"total":N,"data":[peer...]}` |
| POST | `/api/ab/tags/<guid>` | bearer | `[{"name":"...","color":4280391411},...]` (array plano) |
| POST | `/api/ab/peer/add/<guid>` | bearer | 200 cuerpo vacío |
| PUT | `/api/ab/peer/update/<guid>` | bearer | 200 cuerpo vacío |
| DELETE | `/api/ab/peer/<guid>` | bearer | 200 cuerpo vacío (body: `["id1","id2"]`) |
| POST | `/api/ab/tag/add/<guid>` | bearer | 200 cuerpo vacío |
| PUT | `/api/ab/tag/rename/<guid>` | bearer | 200 cuerpo vacío |
| PUT | `/api/ab/tag/update/<guid>` | bearer | 200 cuerpo vacío |
| DELETE | `/api/ab/tag/<guid>` | bearer | 200 cuerpo vacío (body: `["tag"]`) |
| POST | `/api/audit/conn` | opcional | 200 cuerpo vacío |
| POST | `/api/audit/action` | opcional | 200 cuerpo vacío |
| GET | `/api/users` | bearer | usuarios visibles (propios + relacionados por grupos; admin: todos) |
| GET | `/api/device-group/accessible?current=1&pageSize=100` | bearer | `{"total":N,"data":[{"name":"Soporte","note":"","owner":"admin"}]}` |
| GET | `/api/peers?current=1&pageSize=100&accessible=&status=1` | bearer | peers de grupos accesibles (ver `docs/GRUPOS.md`) |

Detalles:

- **Login** (JSON `{username,password,id,uuid,autoLogin,type,deviceInfo}`):
  - Throttle: máx. 5 fallos por IP+usuario en 15 min → 429 `{"error":"Demasiados intentos..."}`.
  - Respuesta: `{"access_token":"<token>","type":"access_token","user":{"name":"<username>","display_name":"...","avatar":"","email":"...","note":"...","status":1,"is_admin":false}}`.
  - Token: 64 hex chars (`bin2hex(random_bytes(32))`), guardar `sha256`. Expira `autoLogin ? +365 días : +30 días`.
  - Upsert `devices` por `uuid` con `user_id`, `rustdesk_id=id`, `last_ip`.
  - **Auto-libreta**: tras el login, el equipo se añade (o completa) en la libreta personal del usuario
    sin pisar alias, etiquetas, nota ni `hash` existentes. El panel también permite hacerlo a mano con
    `POST /panel/api/devices/{id}/addressbook` o en bloque con `POST /panel/api/addressbook/import`.
  - Registrar intento en `login_attempts`.
- **currentUser**: devuelve exactamente el objeto `user` de login. 401 si token inválido/revocado/expirado.
- **logout**: revoca tokens con `my_id`+`uuid` del body (y del bearer si existe). Siempre `{"ok":true}`.
- **sysinfo** (JSON): claves habituales `id`, `uuid`, `version`, `hostname`, `username`, `OS|os`,
  `cpu`, `memory`, y opcionales `preset-address-book-name|tag|alias|note`, `preset-device-group-name`,
  `preset-username`, `preset-note`. Upsert en `devices` por `uuid`; `first_seen_at` solo la primera vez;
  guardar `raw` completo; `last_seen_at=now`. Responder literal `SYSINFO_UPDATED`.
- **sysinfo_ver**: responder el valor de `settings.sysinfo_version` como texto plano (sin JSON).
- **heartbeat** (JSON `{id,uuid,ver,conns?,modified_at}`): actualizar `last_seen_at` del device (crear
  mínimo si no existe, con `rustdesk_id=id`), `last_ip`. Responder `{"modified_at":0}`.
- **Legacy AB GET**: si el usuario no tiene peers ni tags responder literal `null`; si no,
  `{"licensed_devices":0,"data":"<json>"}` donde `<json>` (string) contiene
  `{"tags":["a","b"],"peers":[{id,hash,username,hostname,platform,alias,tags}],"tag_colors":"{\"a\":4280391411}"}`.
- **Legacy AB POST**: body `{"data":"<json-string>"}` o `{"data":{...}}`. Reemplazo total (transacción):
  borrar peers+tags del usuario e insertar los enviados. Responder `null` (cuerpo literal `null`).
- **Nueva AB**: el `guid` de la URL debe coincidir con `address_books.guid` del usuario; si no, 403/404
  con `{"error":"..."}`. `peer/add` hace upsert por `(user_id, peer_id)`; `peer/update` aplica solo los
  campos enviados (`alias`,`note`,`tags`,`hash`,`username`,`hostname`,`platform`); `peer DELETE` recibe
  array de ids. `tag/add` y `tag/update` reciben `{"name","color"}`; `rename` recibe `{"old","new"}`
  (renombrar también el tag dentro de `peers.tags`); `tag DELETE` recibe `["tag"]` y lo quita de los peers.
  Guardar `raw` del peer para devolver exactamente lo recibido + campos normalizados.
- **audit/conn** y **audit/action**: aceptar objeto JSON o lista de objetos; insertar filas extrayendo
  `action`, `id`, `ip`, `uuid`, `conn_id`, `session_id` cuando existan; `user_id` del bearer si hay.
- CORS para `/api/*`: `Access-Control-Allow-Origin: *`, métodos `GET,POST,PUT,DELETE,OPTIONS`,
  cabeceras `Authorization,Content-Type`, y responder `204` a `OPTIONS`.

### Reglas de seguridad del endpoint (implementadas y probadas)

- **Throttle de login**: clave normalizada a minúsculas (la collation de MySQL es case-insensitive);
  5 fallos por IP+usuario en 15 min → `429`. También aplica al login del panel.
- **Logout**: solo revoca si llega un bearer válido (y entonces únicamente los tokens de ese usuario
  para `my_id`+`uuid`). Sin bearer responde igualmente `{"ok":true}` pero no revoca nada.
- **Cambio de contraseña** (panel): revoca todos los tokens de API del usuario; el token viejo pasa a `401`.
- **Throttle de endpoints públicos**: siempre hay un tope por IP (600/min) para impedir el bypass
  rotando UUID, más un límite estricto por UUID cuando el cliente lo envía (mejor tras un NAT):
  `sysinfo` 60/min, `heartbeat` 120/min, `audit/*` 120/min. `sysinfo_ver` usa bucket propio (120/min por IP).
  Al exceder: `429 {"error":"Demasiadas peticiones"}`.
- **Baúl de credenciales**: cada secreto pertenece a su creador (`device_credentials.user_id`).
  Al cambiar el último usuario que inició sesión en un equipo, el nuevo usuario **no** ve los secretos
  ajenos; el admin sí. Listar/revelar/borrar exige ser dueño (o admin) y CSRF en el panel.
- **Migraciones**: `2026-12-16-000001_CreateCoreTables`, `2026-12-17-000001_AddCredentialOwner`
  y `2026-12-17-000002_CreateDeviceGroups` (grupos + miembros + compartición).
  `database.sql` ya incluye ambos cambios para importar por phpMyAdmin en una instalación nueva.

### Grupos de dispositivos

Función tipo RustDesk Pro: agrupa peers de la libreta y compártelos con otros usuarios
(1 lectura, 2 lectura/escritura, 3 control total). El cliente solo **consulta** (`/api/device-group/accessible`,
`/api/users`, `/api/peers`); la gestión se hace en el panel (`/panel/api/groups...`).
Como RustPanel no es relay, el permiso es de catálogo: no puede impedir técnicamente que un usuario
con permiso de lectura controle la sesión por el túnel. Contrato completo en `docs/GRUPOS.md`.

## 3. Rutas del panel y contrato de vistas

Públicas:
```
GET  /            → redirect /panel
GET  /login       → App\Controllers\Panel\Auth::loginForm
POST /login       → App\Controllers\Panel\Auth::login        (filtro csrf)
GET  /logout      → App\Controllers\Panel\Auth::logout
GET  /setup       → App\Controllers\Panel\Setup::index       (solo si no hay usuarios)
POST /setup       → App\Controllers\Panel\Setup::store       (filtro csrf)
```
Autenticadas (filtro `panelauth`):
```
GET /panel              → Dashboard::index
GET /panel/devices      → Devices::index
GET /panel/addressbook  → AddressBook::index
GET /panel/audit        → Audit::index
GET /panel/users        → Users::index     (admin, filtro paneladmin)
GET /panel/settings     → Settings::index  (admin, filtro paneladmin)
```
API del panel (JSON, filtro `panelauth`; mutaciones con `csrf`; envelope `{ok:true,data}` /
`{ok:false,error}`; 401 si sesión inválida; 403 si falta rol):
```
GET    /panel/api/stats
GET    /panel/api/me
GET    /panel/api/devices?q=&status=all|online|offline&page=1&per_page=25
GET    /panel/api/devices/{id}
PUT    /panel/api/devices/{id}            {alias,client_name,notes}
DELETE /panel/api/devices/{id}
POST   /panel/api/devices/{id}/addressbook        añade el equipo a la libreta del usuario
POST   /panel/api/addressbook/import              importa los equipos propios a la libreta
GET    /panel/api/devices/{id}/credentials
POST   /panel/api/devices/{id}/credentials {label,secret}
POST   /panel/api/credentials/{id}/reveal
DELETE /panel/api/credentials/{id}
GET    /panel/api/peers?q=&page=&per_page=
PUT    /panel/api/peers/{id}              {alias,note,tags:[]}
DELETE /panel/api/peers/{id}
GET    /panel/api/tags
POST   /panel/api/tags                    {name,color}
PUT    /panel/api/tags/{id}               {name,color}
DELETE /panel/api/tags/{id}
GET    /panel/api/users                   (admin)
POST   /panel/api/users                   (admin) {username,display_name,email,note,password,is_admin,status}
PUT    /panel/api/users/{id}              (admin; password opcional)
DELETE /panel/api/users/{id}              (admin; no a sí mismo)
DELETE /panel/api/tokens?user_id={id}     (admin o self; revoca sesiones)
GET    /panel/api/groups
POST   /panel/api/groups                   {name,note}
GET    /panel/api/groups/{id}              detalle (peers, shares, disponibles)
PUT    /panel/api/groups/{id}              {name,note}
DELETE /panel/api/groups/{id}
PUT    /panel/api/groups/{id}/peers        {peer_ids:[int]}
POST   /panel/api/groups/{id}/shares       {user_id,rule}
DELETE /panel/api/groups/{id}/shares/{userId}
GET    /panel/api/share-users              usuarios para compartir
GET    /panel/api/audit?type=conn|action&page=&per_page=&q=
GET    /panel/api/settings                (admin)
PUT    /panel/api/settings                (admin)
```
Visibilidad: admin ve todo; usuario normal solo sus equipos (`devices.user_id`), sus peers/tags y
auditorías de sus equipos. Fechas en ISO-8601 UTC.

Objetos JSON del panel (campos exactos):
- Device: `{id, rustdesk_id, uuid, alias, client_name, hostname, username, os, cpu, memory, version,
  notes, last_ip, first_seen_at, last_seen_at, online, credentials_count, user:{id,username,display_name}|null}`
- Peer: `{id, peer_id, alias, username, hostname, platform, tags:[], note, has_hash, updated_at}`
- Tag: `{id, name, color}`
- User: `{id, username, display_name, email, note, is_admin, status, last_login_at, last_login_ip,
  devices_count, created_at}`
- Audit: `{id, type, rustdesk_id, action, ip, uuid, conn_id, created_at, device_alias}`
- Stats: `{devices, online, offline, users, connections_today, recent_devices:[Device...],
  recent_audits:[Audit...], threshold_seconds, last_heartbeat_at, api_url}`
- Settings: `{site_name, public_url, online_threshold_seconds, audit_retention_days,
  sysinfo_version, theme_default, default_language}`
- Me: `{id, username, display_name, email, is_admin, avatar_initials}`

Vistas: el layout `layouts/app.php` recibe `$title`, `$active`, `$user` (array), `$siteName`, `$csrf`,
`$csrfHeader`. Cada vista de panel hace `extend('layouts/app')` con secciones `content` y `scripts`.
Login/setup usan `layouts/auth.php` con `$error`, `$setupRequired`, `$siteName`, `$csrf`.

## 4. Seguridad

- Passwords: `password_hash()` (ARGON2ID si está disponible) y `password_verify()`; mínimo 10 chars.
- CSRF: `Config\Security`: `csrfProtection='cookie'`, `regenerate=false`, `tokenRandomize=false`,
  header `X-CSRF-TOKEN`. El JS lee la cookie `csrf_cookie_name` y, si falta, el meta `csrf-token`.
- Sesión: cookie HttpOnly, SameSite=Lax; `session()->regenerate()` al iniciar sesión.
- Cabeceras: `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`,
  `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy` básica. CSP solo en producción:
  `default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self';
  connect-src 'self'; manifest-src 'self'; worker-src 'self'; frame-ancestors 'self'`.
- Secretos del baúl: `service('encrypter')` (clave en `.env` `encryption.key`). Nunca devolver el secreto
  en listados; solo en `/reveal`.
- SQL siempre con Query Builder / binds. Validación de entrada con reglas CI4. Escapado de salida con `esc()`.
- Rate limit login (tabla `login_attempts`).

## 5. UI (PWA) — resumen del contrato

- Layout con sidebar (Dashboard, Equipos, Libreta, Auditoría, Usuarios*, Ajustes*), topbar con buscador
  de equipos, botón instalar PWA, toggle de tema y menú de usuario. Responsive: drawer < 1024px.
- Tema oscuro por defecto (estilo RustDesk), claro con `[data-theme=light]`; `theme.js` en `<head>`
  aplica `localStorage.theme` o `prefers-color-scheme` sin parpadeo.
- Sin frameworks ni CDNs: CSS propio con variables, JS ES modules nativos. Iconos SVG inline (sprite en layout).
- PWA: `manifest.webmanifest` (`start_url=/panel`, `display=standalone`, iconos 192/512/maskable),
  `sw.js` (precache shell; navegación network-first con fallback `offline.html`; `/api/` y `/panel/api/`
  network-only), registro + botón de instalación.
- Páginas: dashboard (stats, equipos recientes, actividad, guía de configuración del cliente con botones
  copiar), equipos (tabla + drawer con datos, edición y baúl de credenciales), libreta (tags + peers,
  aviso de sincronización), usuarios (CRUD + revocar sesiones), auditoría (tabs conexiones/acciones),
  ajustes (general, umbral online, retención, URL API copiable).
- Accesibilidad: focus visible, `aria-label` en botones-icono, contraste AA, targets ≥ 40px en móvil.

## 6. Verificación mínima (curl)

```bash
# login
curl -s -X POST https://HOST/api/login -H 'Content-Type: application/json' \
  -d '{"username":"admin","password":"TuClaveSegura123","id":"123456789","uuid":"abc","autoLogin":true}'
# → access_token + user
# sysinfo
curl -s -X POST https://HOST/api/sysinfo -H 'Content-Type: application/json' \
  -d '{"id":"123456789","uuid":"abc","version":"1.5.5","hostname":"PC-01","username":"adair","OS":"Windows 11","cpu":"Ryzen","memory":16000000000}'
# → SYSINFO_UPDATED
# heartbeat
curl -s -X POST https://HOST/api/heartbeat -H 'Content-Type: application/json' \
  -d '{"id":"123456789","uuid":"abc","ver":1505,"modified_at":0}'
# → {"modified_at":0}
# libreta nueva
curl -s -X POST https://HOST/api/ab/personal -H "Authorization: Bearer $TOKEN"
# → {"guid":"..."}
curl -s -X POST "https://HOST/api/ab/peers?current=1&pageSize=100&ab=$GUID" -H "Authorization: Bearer $TOKEN"
# → {"total":0,"data":[]}
```
