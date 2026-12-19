<?php $this->extend('layouts/app'); ?>

<?php $this->section('content'); ?>
<div id="dashboard-root" class="page">
    <div class="page-header">
        <div>
            <h1 class="page-title">Dashboard</h1>
            <p class="page-subtitle">Resumen del estado de los equipos y de la actividad reciente.</p>
        </div>
        <div class="page-actions">
            <button type="button" class="btn btn-secondary" id="dash-refresh">
                <svg class="icon" aria-hidden="true"><use href="#i-refresh"></use></svg>
                <span>Actualizar</span>
            </button>
        </div>
    </div>

    <div id="dash-error" hidden></div>

    <section class="stats-grid" id="stats-grid" aria-label="Estadísticas generales" aria-live="polite">
        <?php for ($i = 0; $i < 4; $i++): ?>
            <article class="stat-card card" aria-hidden="true">
                <div class="stat-head">
                    <span class="skeleton skeleton-circle"></span>
                    <span class="skeleton skeleton-text skeleton-text-sm"></span>
                </div>
                <span class="skeleton skeleton-value"></span>
                <span class="skeleton skeleton-text skeleton-text-sm"></span>
            </article>
        <?php endfor; ?>
    </section>

    <div class="dash-grid">
        <div class="dash-col">
            <section class="card" aria-labelledby="recent-devices-title">
                <div class="card-header">
                    <div>
                        <h2 class="card-title" id="recent-devices-title">Equipos recientes</h2>
                        <p class="card-subtitle">Últimos equipos que han enviado señal al panel.</p>
                    </div>
                    <a class="btn btn-ghost btn-sm" href="<?= esc(base_url('panel/devices'), 'attr') ?>">
                        <span>Ver todos</span>
                        <svg class="icon icon-sm" aria-hidden="true"><use href="#i-chevron-right"></use></svg>
                    </a>
                </div>
                <div class="card-body-flush" id="recent-devices">
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th scope="col">Equipo</th>
                                    <th scope="col">ID</th>
                                    <th scope="col">SO</th>
                                    <th scope="col">Estado</th>
                                    <th scope="col">Último visto</th>
                                    <th scope="col"><span class="sr-only">Acciones</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php for ($i = 0; $i < 4; $i++): ?>
                                    <tr class="skeleton-row" aria-hidden="true">
                                        <td><span class="skeleton skeleton-text"></span><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
                                        <td><span class="skeleton skeleton-text"></span></td>
                                        <td><span class="skeleton skeleton-text"></span></td>
                                        <td><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
                                        <td><span class="skeleton skeleton-text"></span></td>
                                        <td><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
                                    </tr>
                                <?php endfor; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <section class="card guide-card" aria-labelledby="guide-title">
                <div class="card-header">
                    <div>
                        <h2 class="card-title" id="guide-title">Conectar un cliente</h2>
                        <p class="card-subtitle">Configura RustDesk para que sincronice con este panel.</p>
                    </div>
                </div>
                <div class="card-body guide-body">
                    <ol class="steps">
                        <li>
                            <span class="step-num" aria-hidden="true">1</span>
                            <div>
                                <strong>Instala RustDesk</strong>
                                <p>Usa el cliente oficial en el equipo que quieras administrar.</p>
                            </div>
                        </li>
                        <li>
                            <span class="step-num" aria-hidden="true">2</span>
                            <div>
                                <strong>Configura el Servidor API</strong>
                                <p>Abre <em>Ajustes → Red</em> y pega la URL de la API. Deja <em>Servidor ID</em>, <em>Servidor Relay</em> y <em>Key</em> vacíos para seguir usando los servidores públicos de RustDesk.</p>
                                <div class="copy-field">
                                    <label class="sr-only" for="guide-api-url">URL de la API</label>
                                    <input class="input mono" id="guide-api-url" type="text" readonly value="">
                                    <button type="button" class="btn btn-secondary btn-sm" id="guide-copy-url">
                                        <svg class="icon icon-sm" aria-hidden="true"><use href="#i-copy"></use></svg>
                                        <span>Copiar URL</span>
                                    </button>
                                </div>
                            </div>
                        </li>
                        <li>
                            <span class="step-num" aria-hidden="true">3</span>
                            <div>
                                <strong>Inicia sesión</strong>
                                <p>Entra en el cliente con tu usuario del panel para registrar el equipo y sincronizar la libreta.</p>
                            </div>
                        </li>
                    </ol>
                    <div class="guide-actions">
                        <button type="button" class="btn btn-secondary btn-sm" id="guide-copy-instructions">
                            <svg class="icon icon-sm" aria-hidden="true"><use href="#i-copy"></use></svg>
                            <span>Copiar indicaciones</span>
                        </button>
                    </div>
                    <p class="hint guide-threshold">
                        Un equipo se marca como <strong>en línea</strong> si su último latido tiene menos de
                        <span id="guide-threshold">—</span>. Último latido recibido: <span id="guide-last-heartbeat">—</span>.
                    </p>
                </div>
            </section>
        </div>

        <aside class="dash-col">
            <section class="card" aria-labelledby="recent-audits-title">
                <div class="card-header">
                    <div>
                        <h2 class="card-title" id="recent-audits-title">Actividad reciente</h2>
                        <p class="card-subtitle">Últimos eventos de conexión y acciones.</p>
                    </div>
                    <a class="btn btn-ghost btn-sm" href="<?= esc(base_url('panel/audit'), 'attr') ?>">
                        <span>Ver todo</span>
                        <svg class="icon icon-sm" aria-hidden="true"><use href="#i-chevron-right"></use></svg>
                    </a>
                </div>
                <div class="card-body" id="recent-audits">
                    <?php for ($i = 0; $i < 4; $i++): ?>
                        <div class="feed-item" aria-hidden="true">
                            <span class="skeleton skeleton-circle"></span>
                            <div class="feed-content">
                                <span class="skeleton skeleton-text"></span>
                                <span class="skeleton skeleton-text skeleton-text-sm"></span>
                            </div>
                        </div>
                    <?php endfor; ?>
                </div>
            </section>
        </aside>
    </div>
</div>
<?php $this->endSection(); ?>

<?php $this->section('scripts'); ?>
<?php $this->endSection(); ?>
