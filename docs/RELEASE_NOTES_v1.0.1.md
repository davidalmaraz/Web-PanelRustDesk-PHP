# RustPanel v1.0.1

Primera versión pública de RustPanel (repositorio `Web-PanelRustDesk-PHP`): panel web y API para
RustDesk sobre CodeIgniter 4.7 y MySQL, preparado para hosting compartido.

## Qué trae

- **API compatible con RustDesk 1.2 → 1.5.5**: login, `currentUser`, logout, heartbeat, `sysinfo`
  (`SYSINFO_UPDATED`), `sysinfo_ver`, libreta legacy (`/api/ab`) y nueva (`/ab/personal`, `/ab/peers`,
  `/ab/tags`, peers y tags), auditoría y pestaña Grupos.
- **Panel PWA** con dashboard, equipos, baúl de credenciales cifrado, libreta y etiquetas, usuarios,
  grupos, auditoría y ajustes. Tema oscuro y claro, responsive, instalable y con interfaz offline.
- **Grupos**: agrupar peers de la libreta y compartirlos con otros usuarios con permiso de lectura,
  lectura/escritura o control total. El cliente los muestra en su pestaña Grupos.
- **Seguridad**: CSRF, sesión HttpOnly/SameSite, rate limit de login (insensible a mayúsculas),
  tokens SHA-256 revocables (también al cambiar contraseña), límite en endpoints públicos por UUID y
  por IP, baúl con propietario, CSP y cabeceras en producción.
- **Base de datos**: `database.sql` listo para phpMyAdmin (14 tablas) y tres migraciones para
  instalaciones existentes.
- **Comandos**: `panel:admin` y `panel:prune`.

## Requisitos

- PHP 8.2 o superior (`intl`, `mbstring`, `mysqli`, `openssl`, `curl`)
- MySQL 5.7+ / MariaDB 10.3+
- Composer 2 para instalar dependencias

## Instalación rápida

```bash
git clone https://github.com/davidalmaraz/Web-PanelRustDesk-PHP.git
cd Web-PanelRustDesk-PHP
composer install
cp .env.example .env
# editar .env: app.baseURL, base de datos y encryption.key
php spark key:generate
php spark migrate
php spark serve --port 8080
```

Después abre `http://localhost:8080/setup` y crea el administrador.

En cPanel: subir el proyecto, apuntar el dominio a `public/` (o usar el `.htaccess` de la raíz),
importar `database.sql` por phpMyAdmin, copiar `.env.example` a `.env` con
`CI_ENVIRONMENT = production`, dar permisos a `writable/` y entrar en `/setup`.

En cada cliente RustDesk: **Ajustes → Red → Servidor ID/Relay** y poner solo
**Servidor API** = `https://tudominio.com` (dejar IDs, Relay y Key vacíos).

## Límites conocidos

RustPanel no es un relay. El túnel sigue usando los nodos públicos de RustDesk; el estado online se
basa en el heartbeat HTTP con un umbral configurable; los permisos de los grupos son de catálogo y
no se imponen en la sesión (eso requiere RustDesk Server Pro). No implementa libretas compartidas de
Pro, estrategias ni grabación. Más detalle en el README y en `docs/PRUEBAS.md`.

## Pruebas

Ver `docs/PRUEBAS.md`: 111 archivos PHP y 12 JS sin errores de sintaxis, API probada con `curl`
contra el protocolo de RustDesk 1.5.5, panel probado en Chromium 1255 headless (1440×900 y
390×844), casos de seguridad dirigidos, importación de `database.sql` en MariaDB 11.8.10 y
despliegue real en nginx + PHP detrás de Cloudflare con CSP activa.

## Recursos

- Web del proyecto: https://davidalmaraz.github.io/Web-PanelRustDesk-PHP/
- Vídeo demostrativo: `rustpanel-demo.mp4` (adjunto a esta release, 38 s, 1280×720)
- Código fuente: `Web-PanelRustDesk-PHP-1.0.1.zip` (adjunto a esta release)
- Especificación: `docs/ESPECIFICACION.md` · Grupos: `docs/GRUPOS.md` · Pruebas: `docs/PRUEBAS.md`

## Licencia

MIT © 2026 David Almaraz.
