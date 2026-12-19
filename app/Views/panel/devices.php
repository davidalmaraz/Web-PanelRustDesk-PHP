<?php $this->extend('layouts/app'); ?>

<?php $this->section('content'); ?>
<div id="devices-root" class="page">
    <div class="page-header">
        <div>
            <h1 class="page-title">Equipos</h1>
            <p class="page-subtitle">Equipos RustDesk registrados en el panel.</p>
        </div>
        <div class="page-actions">
            <button type="button" class="btn btn-secondary" id="devices-import-ab">
                <svg class="icon" aria-hidden="true"><use href="#i-addressbook"></use></svg>
                <span>Importar a la libreta</span>
            </button>
            <button type="button" class="btn btn-secondary" id="devices-refresh">
                <svg class="icon" aria-hidden="true"><use href="#i-refresh"></use></svg>
                <span>Actualizar</span>
            </button>
        </div>
    </div>

    <div class="card devices-toolbar" role="search" aria-label="Filtros de equipos">
        <div class="search-field">
            <svg class="icon" aria-hidden="true"><use href="#i-search"></use></svg>
            <label class="sr-only" for="devices-q">Buscar equipos</label>
            <input type="search" id="devices-q" name="q" placeholder="Buscar por alias, ID, hostname o usuario…" autocomplete="off">
        </div>
        <div class="segmented" role="group" aria-label="Filtrar por estado">
            <button type="button" class="segmented-btn is-active" data-status="all" aria-pressed="true">Todos</button>
            <button type="button" class="segmented-btn" data-status="online" aria-pressed="false">En línea</button>
            <button type="button" class="segmented-btn" data-status="offline" aria-pressed="false">Fuera de línea</button>
        </div>
        <div class="toolbar-spacer"></div>
    </div>

    <section class="card" aria-labelledby="devices-table-title">
        <h2 class="sr-only" id="devices-table-title">Listado de equipos</h2>
        <div class="table-wrap" id="devices-table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Equipo</th>
                        <th scope="col">ID</th>
                        <th scope="col">Hostname</th>
                        <th scope="col">SO</th>
                        <th scope="col">Último visto</th>
                        <th scope="col">Estado</th>
                        <th scope="col"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php for ($i = 0; $i < 6; $i++): ?>
                        <tr class="skeleton-row" aria-hidden="true">
                            <td><span class="skeleton skeleton-text"></span><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
                            <td><span class="skeleton skeleton-text"></span></td>
                            <td><span class="skeleton skeleton-text"></span></td>
                            <td><span class="skeleton skeleton-text"></span></td>
                            <td><span class="skeleton skeleton-text"></span></td>
                            <td><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
                            <td><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
                        </tr>
                    <?php endfor; ?>
                </tbody>
            </table>
        </div>
        <div id="devices-pagination"></div>
    </section>
</div>
<?php $this->endSection(); ?>

<?php $this->section('scripts'); ?>
<?php $this->endSection(); ?>
