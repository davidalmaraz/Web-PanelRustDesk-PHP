# RustPanel — Web PanelRustDesk PHP

Panel web y API para **RustDesk** hecho con **CodeIgniter 4.7** y **MySQL/MariaDB**, pensado para
instalarse en un **hosting compartido con cPanel** (sin VPS, sin root, sin demonios).
Repositorio: [`davidalmaraz/Web-PanelRustDesk-PHP`](https://github.com/davidalmaraz/Web-PanelRustDesk-PHP).

<p align="center">
  <img src="docs/assets/screenshots/dashboard.png" alt="Dashboard de RustPanel" width="100%">
</p>

Enlaces útiles: [web del proyecto](https://davidalmaraz.github.io/Web-PanelRustDesk-PHP/) ·
[vídeo demostrativo (42 s)](https://github.com/davidalmaraz/Web-PanelRustDesk-PHP/releases/download/v1.1.1/rustpanel-demo.mp4) ·
[release v1.1.1](https://github.com/davidalmaraz/Web-PanelRustDesk-PHP/releases/tag/v1.1.1) ·
[pruebas realizadas](docs/PRUEBAS.md) · [especificación técnica](docs/ESPECIFICACION.md)

## De qué va esto

Uso RustDesk a diario y estaba harto de apuntar IDs en notas y de perder la libreta cada vez que
cambiaba de PC. La solución habitual es montar RustDesk Server (hbbs/hbbr) o usar la versión Pro,
pero para un puñado de equipos propios y de clientes no compensa pagar un VPS.

RustPanel cubre solo la parte de administración: es el **Servidor API** que se configura en el
cliente RustDesk. Las conexiones siguen pasando por los nodos públicos de RustDesk. El panel guarda
tus equipos en tu MySQL, sincroniza la libreta y las etiquetas entre tus computadoras, registra
quién está encendido, guarda contraseñas cifradas y permite organizar grupos y compartirlos con
otros usuarios del panel.

No es un sustituto de hbbs/hbbr. Si algún día necesitas relay propio, velocidad garantizada o
permisos reales por sesión, eso ya es RustDesk Server / Pro.

## Pensado para hosting compartido

Está hecho para funcionar en un cPanel normal de esos de 5–10 € al mes:

- Solo necesita **PHP 8.2+** (con `intl`, `mbstring`, `mysqli`, `openssl`, `curl`) y **MySQL/MariaDB**.
- El repo ya incluye `vendor/` con las dependencias de producción (≈4 MB, versiones fijadas por
  `composer.lock`), así que no necesitas Composer ni ejecutar `composer install` para usarlo.
- No usa Redis, colas, WebSockets, cron obligatorio ni procesos en segundo plano.
- Se sube por FTP o Git, se importa `database.sql` por phpMyAdmin y se apunta el dominio a `public/`
  (o se usa el `.htaccess` de la raíz si no puedes mover el DocumentRoot).
- El único cron recomendado es la limpieza de auditoría (`php spark panel:prune`), y es opcional.

### Lo que no se puede hacer en hosting compartido (y conviene saber antes)

| Tema | Límite real |
|---|---|
| **Relay / velocidad** | El túnel va por los nodos públicos de RustDesk. La fluidez depende de lo saturados que estén; RustPanel no interviene en el vídeo. |
| **Estado en línea** | No hay demonio escuchando. Se basa en el heartbeat HTTP del cliente (cada ~30 s con conexión activa y con más intervalo en reposo) y en un umbral configurable, 240 s por defecto. Si una PC se apaga de golpe, tardará hasta ese umbral en salir como desconectada. |
| **Tiempo real** | Todo es petición/respuesta PHP. No hay push ni WebSockets; el dashboard se refresca solo cada 30 s. |
| **Grupos** | RustPanel agrupa equipos y los comparte, y el cliente los muestra en su pestaña *Grupos*. Pero el permiso (lectura / lectura-escritura / control total) es de catálogo: al no ser relay, no puede impedir que alguien con permiso de lectura controle la sesión. Para eso hace falta hbbs Pro. |
| **Libretas compartidas de Pro** | No implementadas. Hay libreta personal sincronizada y grupos visibles en el cliente. |
| **Funciones Pro** | Estrategias, grabación de sesiones, grupos de usuarios, registro abierto en el cliente… no están. Los usuarios los crea un administrador desde el panel. |
| **PWA sin conexión** | El service worker cachea la interfaz, pero los datos (equipos, libreta, ajustes) siempre se piden al servidor. |
| **Tareas programadas** | Solo el cron opcional de limpieza. No hay trabajos en background. |

## Qué incluye

- **API compatible con RustDesk 1.2 → 1.5.5**: login, `currentUser`, logout, heartbeat, `sysinfo`
  (`SYSINFO_UPDATED`), `sysinfo_ver`, libreta legacy (`/api/ab`) y nueva (`/ab/personal`, `/ab/peers`,
  `/ab/tags`, altas/bajas de peers y tags), auditoría y pestaña de Grupos.
- **Dashboard** con equipos online/offline, usuarios, conexiones del día, actividad reciente y una
  guía para configurar el Servidor API en los clientes (con botón de copiar).
- **Equipos**: alias, cliente, notas, hostname, usuario del sistema, SO, CPU, RAM, versión, IP y
  último latido. Los datos salen del sysinfo que manda el cliente.
- **Baúl de credenciales** por equipo, cifrado con la clave de la app (`encryption.key`). Se revela
  y copia bajo sesión; en los listados nunca aparece el secreto.
- **Libreta y etiquetas** editables desde el panel; se reflejan en los clientes al sincronizar.
- **Grupos**: crear grupo, meter peers de tu libreta, compartir con otros usuarios con permiso
  1/2/3 y verlo en la pestaña Grupos del cliente.
- **Usuarios**: alta/edición, rol admin, activar/desactivar, revocar sesiones de clientes. Al cambiar
  la contraseña se revocan los tokens de API de ese usuario.
- **Auditoría** de conexiones y acciones, con buscador, paginación y retención configurable.
- **Ajustes**: nombre del sitio, URL pública de la API, umbral de online, días de retención,
  versión de sysinfo, tema y **idioma por defecto**.
- **PWA**: manifest, service worker, página offline, instalable en escritorio/móvil, tema oscuro y claro.
- **Multiidioma**: español por defecto y English, 简体中文, Русский, Português, Français y Deutsch.
  Selector en la barra superior y en el login; el idioma por defecto se configura en Ajustes.

## Idiomas

La interfaz usa las claves de idioma de CodeIgniter 4 (`app/Language/{locale}/Panel.php`,
`Messages.php` y `Validation.php`). Idiomas incluidos:

| Código | Idioma | Por defecto |
|---|---|---|
| `es` | Español | Sí |
| `en` | English | |
| `zh` | 简体中文 (chino simplificado) | |
| `ru` | Русский | |
| `pt` | Português | |
| `fr` | Français | |
| `de` | Deutsch | |

- Se cambia desde el selector de la barra superior o de la pantalla de login; también con `?lang=en`
  en cualquier URL (queda guardado en sesión y en una cookie durante un año).
- En **Ajustes → Idioma por defecto** el administrador elige qué idioma reciben los visitantes nuevos
  (`default_language`, por defecto `es`). Quien ya eligió uno mantiene el suyo.
- Se traducen también fechas y números (`Intl`), los errores del panel, los mensajes de la API según
  `Accept-Language` y los mensajes de validación de CodeIgniter.
- Para añadir un idioma: copia `app/Language/es/{Panel,Messages,Validation}.php` a una carpeta nueva,
  traduce los valores manteniendo claves y placeholders `{...}`, y añade el código a
  `Config\App::$supportedLocales` y a `PanelLocale::supported()`. Más detalle en
  [`docs/I18N.md`](docs/I18N.md).

## Capturas

Tomadas de una instalación de prueba con datos de ejemplo (las tienes todas en `docs/assets/screenshots`).

| Dashboard | Equipos |
|---|---|
| ![Dashboard](docs/assets/screenshots/dashboard.png) | ![Equipos](docs/assets/screenshots/devices.png) |

| Baúl de credenciales | Libreta |
|---|---|
| ![Baúl](docs/assets/screenshots/device-vault.png) | ![Libreta](docs/assets/screenshots/addressbook.png) |

| Grupos | Compartir un grupo |
|---|---|
| ![Grupos](docs/assets/screenshots/groups.png) | ![Compartir](docs/assets/screenshots/group-share.png) |

| Auditoría | Ajustes |
|---|---|
| ![Auditoría](docs/assets/screenshots/audit.png) | ![Ajustes](docs/assets/screenshots/settings.png) |

| Tema claro | Móvil |
|---|---|
| ![Tema claro](docs/assets/screenshots/dashboard-light.png) | ![Móvil](docs/assets/screenshots/mobile-menu.png) |

| Dashboard en inglés | Dashboard en chino |
|---|---|
| ![English](docs/assets/screenshots/dashboard-en.png) | ![中文](docs/assets/screenshots/dashboard-zh.png) |

| Dashboard en ruso | Selector de idioma en el login |
|---|---|
| ![Русский](docs/assets/screenshots/dashboard-ru.png) | ![Login](docs/assets/screenshots/login.png) |

## Vídeo

Grabado a partir de capturas reales de la aplicación (42 s, 1280×720, sin audio):

[![Ver el vídeo](docs/assets/video/poster.jpg)](https://github.com/davidalmaraz/Web-PanelRustDesk-PHP/releases/download/v1.1.1/rustpanel-demo.mp4)

También está en el repo: [`docs/assets/video/rustpanel-demo.mp4`](docs/assets/video/rustpanel-demo.mp4).

## Instalación

### En local

```bash
git clone https://github.com/davidalmaraz/Web-PanelRustDesk-PHP.git
cd Web-PanelRustDesk-PHP
cp .env.example .env          # Windows: copy .env.example .env
```

> `vendor/` ya viene en el repositorio con las dependencias de producción (sin PHPUnit ni Faker).
> No hace falta `composer install`. Si vas a desarrollar y quieres las herramientas de test:
> `composer install` (instala también las dependencias de desarrollo).

Edita `.env` (URL base, credenciales de la base de datos y `encryption.key`) y luego:

```bash
php spark key:generate
php spark migrate
php spark serve --port 8080
```

Entra en `http://localhost:8080/setup` y crea el administrador. También puedes crearlo por consola:
`php spark panel:admin admin "UnaClaveLarga123"`. El setup se cierra solo en cuanto existe un usuario.

### En cPanel

1. Sube el proyecto tal cual (ya incluye `vendor/` de producción; no necesitas Composer en el hosting).
2. Apunta el dominio o subdominio a `public/`. Si no puedes cambiar el DocumentRoot, el `.htaccess` de
   la raíz reenvía a `public/` (en una subcarpeta tendrás que ajustar `RewriteBase`).
3. Crea la base de datos y el usuario en cPanel e importa `database.sql` por phpMyAdmin.
   Si tienes terminal, `php spark migrate` hace lo mismo.
4. Copia `.env.example` a `.env` y ajusta:
   - `app.baseURL = 'https://tudominio.com/'`
   - `database.default.*`
   - `encryption.key` (genera una con `php spark key:generate` o `base64:` + 32 bytes aleatorios)
   - `CI_ENVIRONMENT = production`
5. Permisos de escritura para `writable/` (775).
6. Visita `https://tudominio.com/setup`.
7. Opcional, cron diario:
   `/usr/local/bin/php /home/USUARIO/rutas/rustpanel/spark panel:prune --days=180`

Si estás detrás de Cloudflare: deja `app.forceGlobalSecureRequests = false` y pon `cookie.secure = true`.
Si Cloudflare inyecta su script de Web Analytics, la CSP de producción lo bloquea y verás un aviso en
la consola del navegador; no afecta al panel. Se quita desactivando Web Analytics en Cloudflare.

## Configurar el cliente RustDesk

En cada PC: **Ajustes → Red → Servidor ID/Relay**.

| Campo | Qué poner |
|---|---|
| Servidor de IDs | vacío (usa los públicos de RustDesk) |
| Servidor Relay | vacío |
| Servidor API | `https://tudominio.com` (sin `/api` al final) |
| Key | vacío (salvo que uses relay propio) |

Después inicia sesión en el cliente con un usuario del panel. A partir de ahí el equipo aparece en
*Equipos*, se descarga la libreta y empieza a mandar heartbeat.

En Windows también puedes fijarlo en `%APPDATA%\RustDesk\config\RustDesk2.toml` con
`api-server = 'https://tudominio.com'`. No toques `rendezvous_server` si quieres seguir con los nodos públicos.

## Grupos

1. En el panel, entra en **Grupos** y crea uno.
2. *Gestionar → Equipos*: marca peers de tu libreta.
3. *Gestionar → Compartir*: elige usuario y permiso (lectura, lectura/escritura o control total).
4. En el cliente, pestaña **Grupos**, aparecen el grupo y sus equipos.

Los endpoints y las reglas están en [`docs/GRUPOS.md`](docs/GRUPOS.md). Recuerda el límite: el permiso
es informativo, no se aplica en el túnel.

## Seguridad

- Contraseñas con `password_hash` (Argon2id si está disponible), mínimo 10 caracteres.
- Tokens de API aleatorios guardados como SHA-256, con caducidad, revocación manual y revocación
  automática al cambiar la contraseña. El de un equipo se revoca con `/api/logout` o desde Usuarios.
- Login limitado a 5 fallos por IP+usuario cada 15 minutos, normalizando el usuario a minúsculas
  (MySQL compara sin distinguir mayúsculas y si no, se podría saltar el límite).
- Endpoints públicos (`sysinfo`, `heartbeat`, `audit`) con límite por UUID del equipo y un tope
  por IP de 600 peticiones/minuto para que no se pueda abusar rotando UUIDs.
- CSRF en todo el panel, cookie de sesión HttpOnly + SameSite=Lax, cabeceras de seguridad y CSP
  cuando `CI_ENVIRONMENT=production`.
- Baúl: cada credencial pertenece a quien la creó. Si otro usuario inicia sesión en el mismo equipo
  físico, no ve los secretos del anterior; el admin sí ve todos.
- El admin no puede quitarse su propio rol ni deshabilitarse, y no se puede degradar al último admin activo.
- 404 propios (JSON en `/api`, página en el panel), consultas con Query Builder y validación de entrada.

Lo que depende de ti: HTTPS, una `encryption.key` guardada fuera del repo (si la pierdes, los secretos
del baúl no se recuperan), backups de la base de datos y contraseñas largas para el admin.

## API

Resumen de rutas del cliente (detalle completo en [`docs/ESPECIFICACION.md`](docs/ESPECIFICACION.md)):

| Método | Ruta | Para qué |
|---|---|---|
| POST | `/api/login` | Login del cliente |
| GET | `/api/login-options` | Opciones de login (`[]`) |
| POST | `/api/currentUser` | Usuario actual (Bearer) |
| POST | `/api/logout` | Revoca el token del equipo |
| POST | `/api/sysinfo` | Inventario del equipo → `SYSINFO_UPDATED` |
| POST | `/api/heartbeat` | Latido → `{"modified_at":0}` |
| POST | `/api/sysinfo_ver` | Versión de sysinfo |
| GET/POST | `/api/ab` | Libreta legacy (1.2–1.3) |
| POST | `/api/ab/personal`, `/api/ab/peers`, `/api/ab/tags/{guid}` | Libreta nueva (1.4–1.5) |
| POST/PUT/DELETE | `/api/ab/peer/*`, `/api/ab/tag/*` | Altas, bajas y cambios |
| GET | `/api/device-group/accessible`, `/api/users`, `/api/peers` | Pestaña Grupos |
| POST | `/api/audit/conn`, `/api/audit/action` | Auditoría |

El panel usa `/panel/api/*` con sesión y respuestas `{ok:true,data}` / `{ok:false,error}`.

## Pruebas

Todo lo que está aquí se probó antes de publicar. El entorno exacto y la lista de casos están en
[`docs/PRUEBAS.md`](docs/PRUEBAS.md). Resumen:

| Qué | Dónde / con qué | Resultado |
|---|---|---|
| Sintaxis PHP | 135 archivos, `php -l`, PHP 8.5.13 | 0 errores |
| Sintaxis JS | 13 archivos, `node --check`, Node 26.3.0 | 0 errores |
| Protocolo RustDesk | `curl` contra el servidor, cliente RustDesk 1.5.5+73 | login, sysinfo, heartbeat, libreta legacy/nueva, tags, grupos, auditoría y logout responden según el contrato |
| Panel en navegador | Chromium 1255 headless (Playwright/CDP), 1440×900 y 390×844 | login, dashboard, equipos, baúl (crear/revelar/borrar), libreta, grupos (crear/asignar/compartir/eliminar), usuarios, auditoría, ajustes, tema y PWA sin errores propios |
| Seguridad | pruebas HTTP dirigidas | 6.º login fallido con mayúsculas → 429; usuario B no ve credenciales de A (404 al revelar); logout sin bearer no revoca; cambio de contraseña deja token viejo en 401; 403 en grupo ajeno; 409 en nombre duplicado; throttle 60/min por UUID y 429 al rotar UUIDs |
| Clon sin Composer (v1.1.1) | copia limpia del repo con `vendor/` incluido (4,01 MB, 783 archivos, sin PHPUnit/Faker) | `php spark routes`, `/login`, `/i18n/es.js`, login real, `/panel` y `panel/api/stats` 200 sin ejecutar Composer |
| Multiidioma | 7 idiomas × (472 claves de interfaz + 80 mensajes + 55 de validación) | paridad exacta de claves y placeholders; login, panel, `/i18n/*.js` y errores de API comprobados en los 7; `?lang=` y `default_language` probados |
| Base de datos | MariaDB 11.8.10 | `database.sql` importado en base vacía + tres migraciones aplicadas sobre base existente |
| Despliegue real | nginx + PHP de EnvKit detrás de Cloudflare, `.env` en production con CSP | login, panel y API funcionando en un dominio de pruebas (no incluido en el repo) |

**Lo que no se probó** (para que no te lleves sorpresas): un cPanel Apache real (el `.htaccess` está
incluido pero no lo he ejecutado en un hosting de pago), Firefox/Safari, clientes RustDesk anteriores
a 1.5.5 en vivo (la compatibilidad 1.2–1.3 está contrastada leyendo el código del cliente y el
servidor de referencia, no conectando un cliente viejo), ni pruebas de carga con muchos equipos.
Las traducciones se validaron por paridad de claves, placeholders y prueba funcional de las 7 lenguas,
pero no las ha revisado un hablante nativo de cada idioma; las capturas solo muestran es, en, zh y ru.

## Estructura

```
app/
  Config/            rutas, filtros, seguridad
  Controllers/Api/   API compatible RustDesk
  Controllers/Panel/ vistas y API del panel
  Models/            usuarios, equipos, peers, tags, grupos, tokens, auditoría
  Filters/           CORS, auth de panel, cabeceras
  Libraries/         auth de API, throttle
  Database/          migraciones
  Commands/          panel:admin, panel:prune
  Views/             layouts, login/setup, páginas del panel
public/              docroot: assets, manifest, sw.js, offline.html, iconos
vendor/              dependencias de producción incluidas (CodeIgniter 4, Laminas, PSR, Composer)
docs/                especificación, grupos, i18n, pruebas y web del proyecto (GitHub Pages)
database.sql         esquema completo para importar por phpMyAdmin
```

## Licencia

MIT. Ver [LICENSE](LICENSE). RustDesk es un proyecto aparte; este panel no está afiliado a RustDesk.
