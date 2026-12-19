<?php $this->extend('layouts/app'); ?>

<?php $this->section('content'); ?>
<div id="settings-root" class="page">
    <div class="page-header">
        <div>
            <h1 class="page-title">Ajustes</h1>
            <p class="page-subtitle">Configuración general del panel y de la conexión de los clientes.</p>
        </div>
    </div>

    <div class="alert alert-danger" id="settings-alert" role="alert" hidden>
        <svg class="icon" aria-hidden="true"><use href="#i-alert"></use></svg>
        <div class="alert-body">
            <span id="settings-alert-text">No se pudieron cargar los ajustes.</span>
            <button type="button" class="btn btn-secondary btn-sm" id="settings-retry">Reintentar</button>
        </div>
    </div>

    <form id="settings-form" class="settings-form" aria-label="Formulario de ajustes">
        <fieldset class="settings-fieldset" id="settings-fieldset" disabled>
            <div class="settings-grid">
                <section class="card settings-card" aria-labelledby="settings-general-title">
                    <div class="card-header">
                        <div>
                            <h2 class="card-title" id="settings-general-title">General</h2>
                            <p class="card-subtitle">Identidad y dirección pública del panel.</p>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="field">
                            <label for="set-site-name">Nombre del sitio</label>
                            <input class="input" id="set-site-name" name="site_name" type="text" required maxlength="120" autocomplete="off">
                        </div>
                        <div class="field">
                            <label for="set-public-url">URL pública</label>
                            <input class="input" id="set-public-url" name="public_url" type="url" maxlength="255" placeholder="https://panel.ejemplo.com" autocomplete="off">
                            <p class="hint">Déjala vacía para usar la URL actual del panel. Se utiliza para construir la URL de la API que configuran los clientes.</p>
                        </div>
                        <div class="field">
                            <label for="set-theme-default">Tema por defecto</label>
                            <select class="select" id="set-theme-default" name="theme_default">
                                <option value="dark">Oscuro</option>
                                <option value="light">Claro</option>
                            </select>
                            <p class="hint">Tema inicial para visitantes sin preferencia guardada en su navegador.</p>
                        </div>
                    </div>
                </section>

                <section class="card settings-card" aria-labelledby="settings-devices-title">
                    <div class="card-header">
                        <div>
                            <h2 class="card-title" id="settings-devices-title">Dispositivos y auditoría</h2>
                            <p class="card-subtitle">Umbral de conexión, retención y versión de inventario.</p>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="field">
                            <label for="set-threshold">Umbral de equipo en línea (segundos)</label>
                            <input class="input" id="set-threshold" name="online_threshold_seconds" type="number" min="30" step="10" required>
                            <p class="hint">Tiempo sin latido tras el cual un equipo se marca como fuera de línea. Por ejemplo, 240 segundos equivalen a 4 minutos.</p>
                        </div>
                        <div class="field">
                            <label for="set-retention">Retención de auditoría (días)</label>
                            <input class="input" id="set-retention" name="audit_retention_days" type="number" min="1" step="1" required>
                            <p class="hint">Días que se conservan los registros de conexiones y acciones.</p>
                        </div>
                        <div class="field">
                            <label for="set-sysinfo">Versión de sysinfo</label>
                            <input class="input" id="set-sysinfo" name="sysinfo_version" type="number" min="1" step="1" required>
                            <p class="hint">Incrementa este valor para indicar a los clientes que vuelvan a enviar su información.</p>
                        </div>
                    </div>
                </section>
            </div>
        </fieldset>

        <div class="settings-actions">
            <button type="submit" class="btn btn-primary" id="settings-save" disabled>
                <svg class="icon" aria-hidden="true"><use href="#i-check"></use></svg>
                <span>Guardar cambios</span>
            </button>
        </div>
    </form>

    <section class="card api-card" aria-labelledby="settings-api-title">
        <div class="card-header">
            <div>
                <h2 class="card-title" id="settings-api-title">URL de la API</h2>
                <p class="card-subtitle">Dirección que deben configurar los clientes RustDesk en «Servidor API».</p>
            </div>
        </div>
        <div class="card-body">
            <div class="api-url-row">
                <label class="sr-only" for="settings-api-url">URL de la API</label>
                <input class="input mono" id="settings-api-url" type="text" readonly value="">
                <button type="button" class="btn btn-secondary" id="settings-copy-url">
                    <svg class="icon" aria-hidden="true"><use href="#i-copy"></use></svg>
                    <span>Copiar URL</span>
                </button>
            </div>
            <ul class="api-guide">
                <li>Instala el cliente oficial de RustDesk en el equipo.</li>
                <li>Abre <strong>Ajustes → Red</strong> y pega la URL anterior en <strong>Servidor API</strong>.</li>
                <li>Deja vacíos <strong>Servidor ID</strong>, <strong>Servidor Relay</strong> y <strong>Key</strong>: los clientes seguirán usando los servidores públicos de RustDesk.</li>
                <li>Inicia sesión en el cliente con un usuario del panel para registrar el equipo y sincronizar la libreta.</li>
            </ul>
        </div>
    </section>
</div>
<?php $this->endSection(); ?>

<?php $this->section('scripts'); ?>
<?php $this->endSection(); ?>
