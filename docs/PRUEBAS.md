# Pruebas realizadas

Registro de lo que se probó antes de publicar la v1.0.1, con qué entorno y qué quedó fuera.
Las pruebas se hicieron entre el 16 y el 19 de diciembre de 2026 (la sección 7, de multiidioma, se añadió con la v1.1.0 el 19 de diciembre).

## Entorno de pruebas

| Componente | Versión / detalle |
|---|---|
| Sistema | Windows 11 (equipo de desarrollo) |
| PHP | 8.5.13 CLI / servidor embebido de PHP (`php spark serve`) |
| CodeIgniter | 4.7.7 |
| Base de datos | MariaDB 11.8.10 (EnvKit, `127.0.0.1`) |
| Cliente RustDesk | 1.5.5+73 (instalado en Windows; protocolo comprobado con `curl` y contra el código del cliente) |
| Navegador de pruebas | Chromium 1255 headless (bundled de Playwright) vía CDP, ventanas de 1440×900 y 390×844 |
| Node.js | 26.3.0 (solo para `node --check` y para el script de capturas) |
| Despliegue de prueba | nginx + PHP de EnvKit, dominio de pruebas (omitido aquí) detrás de Cloudflare, `.env` con `CI_ENVIRONMENT=production` y CSP activa |
| Herramientas | `curl`, PowerShell 5.1, `php spark`, `mysql` CLI, `composer` |

## 1. Sintaxis y rutas

| Prueba | Resultado |
|---|---|
| `php -l` sobre los 135 archivos `.php` de `app/` y `public/` | 0 errores |
| `node --check` sobre los 13 `.js` de `public/` (incluido `sw.js` e `i18n.js`) | 0 errores |
| `php spark routes` | Todas las rutas cargan; 14 rutas relacionadas con grupos |
| `php spark migrate` | Migraciones `CreateCoreTables`, `AddCredentialOwner` y `CreateDeviceGroups` aplicadas |
| `database.sql` importado en base vacía | 14 tablas creadas, `INSERT` de ajustes correcto (incluye `default_language=es`) |
| `database.sql` importado tras cambios de grupos | `device_groups`, `device_group_peers`, `device_group_shares` con sus índices únicos |

## 2. API de RustDesk (HTTP real con `curl` / PowerShell)

Se usó un usuario admin y un usuario normal, con tokens Bearer reales.

| Caso | Esperado | Obtenido |
|---|---|---|
| `GET /api/login-options` | `[]` | `[]` |
| `POST /api/login` | `access_token` de 64 hex + `user` | OK |
| `POST /api/currentUser` | Datos del usuario | OK |
| `POST /api/currentUser` tras logout | 401 | 401 |
| `POST /api/sysinfo` | Texto plano `SYSINFO_UPDATED` | OK |
| `POST /api/sysinfo_ver` | `1` (texto plano) | OK |
| `POST /api/heartbeat` | `{"modified_at":0}` | OK |
| `POST /api/ab/personal` | `{"guid":"..."}` de 32 hex | OK |
| `POST /api/ab/peer/add/{guid}` | 200 con cuerpo vacío (sin HTML de debug) | OK |
| `POST /api/ab/peers` | Lista paginada con el peer añadido | OK |
| `POST /api/ab/tag/add/{guid}` y `/api/ab/tags/{guid}` | Array de `{name,color}` | OK |
| `PUT /api/ab/tag/rename/{guid}` con nombre duplicado | 400 `{"error":"La etiqueta ya existe"}` | OK |
| `GET /api/ab` con datos | `licensed_devices` + `data` (string JSON) + `tag_colors` (string) | OK |
| Etiqueta llamada `0` en legacy | `tag_colors` sigue siendo objeto `{"0":...}` | OK |
| `POST /api/ab` legacy con dos peers del mismo id | 200 `null`, sin 500 | OK |
| `POST /api/logout` sin bearer | `{"ok":true}` y **no** revoca tokens | OK (token seguía dando 200) |
| `POST /api/logout` con bearer | `{"ok":true}` y token revocado | 401 después |
| `GET /api/device-group/accessible` sin token | 401 JSON | OK |
| `GET /api/device-group/accessible` con token | `{"total":N,"data":[...]}` | OK |
| `GET /api/users?accessible=&status=1` | Usuarios visibles según grupos | OK |
| `GET /api/peers?accessible=&status=1` | Peers de grupos accesibles con `device_group_name` | OK |
| `OPTIONS /api/*` | 204 + CORS `*` | OK |
| Cabeceras de `/api/*` | `nosniff`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy` | OK |

## 3. Panel web (Chromium real)

Sesión de administrador en una instalación demo con 6 equipos, 6 peers, 4 etiquetas, 2 grupos,
3 credenciales y 10 registros de auditoría.

| Página / flujo | Resultado |
|---|---|
| `/login` | Render completo, sin recursos 404; formulario funcional |
| Login → `/panel` | Redirige y carga estadísticas reales (equipos, online, usuarios, conexiones) |
| Tema oscuro ↔ claro | Cambia `data-theme`, persiste en `localStorage` y actualiza `theme-color` |
| Equipos: buscar, filtrar online/offline, paginar | Filtra y actualiza la URL; sin desbordes a 390 px |
| Drawer de equipo | Muestra datos, edición de alias/cliente/notas y guarda |
| Baúl: crear, revelar, ocultar, copiar, eliminar | Funciona; el secreto no aparece en el listado; borrado con confirmación |
| Libreta: peers y etiquetas | Listado con chips de color, edición y borrado |
| Grupos: crear grupo | Aparece en la tabla con contadores |
| Grupos: asignar 2 equipos | `PUT .../peers` → 200; tabla muestra 2; drawer “2 equipos” |
| Grupos: compartir con permiso 2 | Aparece la fila con “Lectura/Escritura”; contador de compartidos = 1 |
| Grupos: eliminar | Confirmación, `DELETE` 200, vuelve el estado vacío |
| Usuarios: modal de alta | Se abre y valida; no se guardó para no dejar basura |
| Auditoría: pestañas Conexiones/Acciones | Cambian de pestaña y muestran sus tablas |
| Ajustes | Carga valores, URL de la API con botón de copiar; campos bloqueados hasta hidratar |
| Menú móvil (390×844) | Drawer off-canvas abre/cierra con botón, overlay y Escape |
| Consola | Único mensaje: CSP bloqueando el beacon de Cloudflare Web Analytics (tercero, esperado en production) |

## 4. Seguridad (casos dirigidos)

| Caso | Resultado |
|---|---|
| 5 fallos con `admin`, `Admin`, `ADMIN`, `aDmIn`, `admin` y 6.º intento | Los 5 primeros 401; el 6.º 429 (el límite no se salta cambiando mayúsculas) |
| Usuario B inicia sesión en el mismo UUID que A, donde A guardó una credencial | B ve 0 credenciales; `reveal` y `delete` dan 404; admin sí la ve y la revela |
| Usuario B intenta borrar un equipo con credenciales de admin | 409 “Este equipo tiene credenciales de otro usuario” |
| Admin borra ese equipo | 200; se borran también sus credenciales |
| Admin intenta quitarse `is_admin` o deshabilitarse | 400 |
| Admin cambia la contraseña de un usuario | 200; el token de API anterior de ese usuario pasa a 401 |
| Usuario normal consulta `/panel/api/users` o `/panel/api/settings` | 403 JSON |
| Usuario normal accede al detalle de un grupo ajeno | 403 |
| Nombre de grupo duplicado del mismo dueño | 409 JSON |
| Usuario normal ve grupos en el panel | Solo los propios (total 0 si no tiene) |
| 61 `POST /api/sysinfo` con el mismo UUID | 60 × 200 + 1 × 429 |
| 601 `POST /api/heartbeat` rotando UUID desde la misma IP | 429 al superar el tope de 600/min por IP |
| `POST /api/sysinfo_ver` después de esos floods | 200 (bucket propio) |
| CSRF ausente en mutación del panel | Rechazado por el filtro CSRF |

## 5. Protocolo contra el código real de RustDesk

No se probó solo “a ojo”: se leyó el código fuente del cliente (rama `master` de `rustdesk/rustdesk`)
y del servidor de referencia (`lantongxue/rustdesk-api-server`) para ajustar formatos exactos:

- `flutter/lib/models/user_model.dart`: `POST /api/login`, `/api/currentUser`, `/api/logout`, `GET /api/login-options`.
- `src/hbbs_http/sync.rs`: `POST /api/heartbeat`, `/api/sysinfo` (espera literal `SYSINFO_UPDATED`),
  `/api/sysinfo_ver` (cuerpo vacío, respuesta de texto), y que heartbeat/sysinfo van **sin** token.
- `flutter/lib/models/ab_model.dart` y `peer_model.dart`: libreta legacy (`/api/ab`, `data` como string,
  `tag_colors` como string JSON) y libreta nueva (`/ab/personal`, `/ab/peers`, `/ab/tags/{guid}`,
  `peer/add`, `peer/update`, `peer DELETE` con lista, `tag/*`), respuestas de acciones vacías con 200.
- `flutter/lib/models/group_model.dart`: `GET /api/device-group/accessible`, `/api/users`, `/api/peers`
  con `current`, `pageSize`, `accessible`, `status` y los campos que espera `PeerPayload`.

## 6. Pruebas que no se hicieron

- Instalación en un cPanel Apache real (el `.htaccess` de `public/` y el de la raíz están incluidos,
  pero solo se ejecutó en nginx y en el servidor embebido de PHP).
- Firefox y Safari (solo Chromium).
- Conexión en vivo con clientes RustDesk 1.2–1.4; la compatibilidad de la libreta legacy se validó
  contra el código y el servidor de referencia, no con un binario antiguo.
- Carga con decenas de clientes simultáneos o equipos con miles de peers.
- Envío de correo, notificaciones o integraciones externas (no existen en el proyecto).

## 7. Multiidioma (v1.1.0)

Idiomas incluidos: `es` (por defecto), `en`, `zh` (chino simplificado), `ru`, `pt`, `fr`, `de`.

| Prueba | Resultado |
|---|---|
| Archivos de idioma por locale: `Panel.php` (472 claves), `Messages.php` (80) y `Validation.php` (55) | 7/7 locales con las mismas claves que `es` (o que el `Validation.php` de CI4); 0 faltan, 0 sobran |
| Placeholders `{...}` / `{0}` y etiquetas HTML por clave frente a `es` | 0 diferencias en Panel, Messages y Validation en los 6 idiomas traducidos |
| `php -l` de los 21 archivos de idioma + `PanelLocale` + controlador `I18n` | 0 errores |
| `GET /i18n/{locale}.js` para los 7 idiomas | 200 `application/javascript; charset=utf-8`, `window.RP_I18N = {...}`; locale inexistente (`xx`) cae a `es` |
| `GET /login?lang=xx` en los 7 idiomas | `<html lang>` correcto, título traducido, `<option selected>` del selector, sin claves `Panel.*` sin resolver |
| Login real + `GET /panel` en los 7 idiomas | Navegación traducida (p. ej. Equipos/Devices/设备/Устройства/Dispositivos/Appareils/Geräte), `panel/api/stats` 200 |
| `POST /api/currentUser` sin token con `Accept-Language` en los 7 idiomas | Mensaje de error traducido en los 7 |
| `?lang=en` guarda cookie `rp_locale=en` y sesión; sesión nueva sin cookies | Vuelve a `es` (idioma por defecto) |
| `GET /panel/api/settings` | Incluye `default_language` = `es` |
| `PUT /panel/api/settings {"default_language":"en"}` y nueva sesión | `/login` sale en inglés; al restaurar `es`, vuelve a español |
| Selector de idioma | Presente en topbar del panel y en login/setup; cambia la URL con `?lang=` y recarga |
| Capturas de la interfaz | Regeneradas en `es`; añadidas `dashboard-en.png`, `dashboard-zh.png`, `dashboard-ru.png` |

Notas: los mensajes de validación de CodeIgniter se tradujeron creando `Validation.php` en `es`, `pt`, `de`, `fr`, `ru` y `zh` (el framework solo trae `en`). La API RustDesk mantiene el formato de respuesta; solo cambian los textos de error según `Accept-Language` (si no llega cabecera, usa `default_language` o `es`). No se probó la interfaz visualmente en los 7 idiomas (solo capturas en es, en, zh y ru) ni las traducciones pasaron revisión de un hablante nativo.

## 8. Empaquetado con vendor incluido (v1.1.1)

| Prueba | Resultado |
|---|---|
| `composer install --no-dev --optimize-autoloader` para preparar `vendor/` | 4,01 MB, 783 archivos; paquetes `codeigniter4`, `laminas`, `psr`, `composer`; sin `phpunit` ni `fakerphp`; 0 directorios `.git` dentro de `vendor/` |
| `.gitignore` | La línea `vendor/` ya no existe; `git check-ignore vendor/autoload.php` no lo ignora |
| `composer.lock` | Sin modificar; las versiones instaladas son las del lock (CodeIgniter 4.7.7) |
| Copia limpia del repo en otra carpeta, **sin ejecutar Composer** | `php spark routes` carga las rutas (incluidas grupos e i18n); `GET /login` 200; `GET /i18n/es.js` 200 `application/javascript`; login real con admin → `GET /panel` 200; `GET /panel/api/stats` 200 `ok:true` |
| `php -l` de los archivos propios (`app/` y `public/`) | 135 archivos, 0 errores (el `vendor/` incluido no se modifica) |
| CI (`.github/workflows/ci.yml`) | Valida `composer.json`, comprueba `vendor/autoload.php` y la ausencia de PHPUnit/Faker, y hace `php -l`; ya no ejecuta `composer install` |

Nota: el conteo de 135 archivos PHP y 13 JS de las secciones anteriores corresponde al código propio
(`app/` y `public/`); `vendor/` suma 783 archivos de librerías de terceros que no se editan.