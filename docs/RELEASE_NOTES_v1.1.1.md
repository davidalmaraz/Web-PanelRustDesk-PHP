# RustPanel v1.1.1

Actualización de empaquetado: **el repositorio incluye ahora `vendor/`** con las dependencias de
producción para que puedas clonar y ejecutar sin instalar Composer ni actualizar librerías.

No hay cambios de código funcional respecto a la v1.1.0 (mismo panel, misma API, mismos 7 idiomas).

## Qué cambia

- **`vendor/` incluido en Git** (se quitó de `.gitignore`): CodeIgniter 4.7.7 y sus dependencias de
  producción fijadas por `composer.lock`, instaladas con `--no-dev --optimize-autoloader`.
  - Tamaño: **4,01 MB** (783 archivos).
  - Paquetes: `codeigniter4/framework`, `laminas/laminas-escaper`, `psr/log`, `psr/simple-cache`,
    `psr/container` y los archivos de Composer.
  - **Sin PHPUnit, Faker ni dependencias de desarrollo**, para que pese poco y no se actualice nada
    al instalar.
- **Instalación sin Composer**:
  ```bash
  git clone https://github.com/davidalmaraz/Web-PanelRustDesk-PHP.git
  cd Web-PanelRustDesk-PHP
  cp .env.example .env
  # editar .env y después:
  php spark key:generate
  php spark migrate
  php spark serve --port 8080
  ```
  No hay que ejecutar `composer install`.
- En cPanel se sube el proyecto tal cual (ya lleva `vendor/`).
- `README`, web del proyecto y pruebas actualizados con este cambio.
- CI: ya no instala dependencias; valida `composer.json`, comprueba el `vendor/` incluido y hace
  `php -l` de `app/` y `public/`.

## Actualizar desde la v1.1.0

Sustituye el contenido del proyecto por el de esta versión (o `git pull` si clonaste el repo).
No hay migraciones ni cambios en `.env`. Tu copia local de `vendor/` se reemplaza por la incluida;
si tenías dependencias de desarrollo y las quieres, ejecuta `composer install` (opcional).

## Por qué las versiones quedan fijas

`composer.lock` fija las versiones exactas que se probaron. Al viajar `vendor/` dentro del repo,
clonar no ejecuta resolución de dependencias ni descarga actualizaciones: usas exactamente las
librerías con las que se desarrolló y probó esta versión.

## Pruebas de esta versión

- `vendor/` de producción: 4,01 MB, 783 archivos, sin `phpunit`/`fakerphp`, sin directorios `.git`.
- Copia limpia del repositorio **sin ejecutar Composer**: `php spark routes` funciona, `GET /login`
  200, `GET /i18n/es.js` 200, login real → `/panel` 200 y `/panel/api/stats` 200.
- `composer.lock` sin modificar; `git check-ignore vendor/autoload.php` ya no lo ignora.
- `php -l` sobre los 135 archivos propios (`app/` y `public/`): 0 errores (el `vendor/` no se toca).
- Detalle en `docs/PRUEBAS.md` (sección 8).

## Recursos

- Web del proyecto: https://davidalmaraz.github.io/Web-PanelRustDesk-PHP/
- Vídeo demostrativo (42 s): `rustpanel-demo.mp4` adjunto a esta release
- Código fuente con `vendor/`: `Web-PanelRustDesk-PHP-1.1.1.zip` adjunto a esta release
- Documentación: `docs/ESPECIFICACION.md`, `docs/GRUPOS.md`, `docs/I18N.md`, `docs/PRUEBAS.md`

## Licencia

MIT © 2026 David Almaraz.
