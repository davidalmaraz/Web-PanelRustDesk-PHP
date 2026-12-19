<?php $this->extend('layouts/app'); ?>

<?php $this->section('content'); ?>
<div id="audit-root" class="page">
    <div class="page-header">
        <div>
            <h1 class="page-title">Auditoría</h1>
            <p class="page-subtitle">Historial de conexiones y acciones registradas por los clientes RustDesk.</p>
        </div>
    </div>

    <section class="card" aria-labelledby="audit-table-title">
        <h2 class="sr-only" id="audit-table-title">Registros de auditoría</h2>
        <div class="card-header audit-toolbar">
            <div class="tabs" role="tablist" aria-label="Tipo de registro">
                <button type="button" class="tab is-active" role="tab" id="tab-conn" aria-selected="true" aria-controls="audit-table-wrap" data-audit-type="conn">Conexiones</button>
                <button type="button" class="tab" role="tab" id="tab-action" aria-selected="false" aria-controls="audit-table-wrap" tabindex="-1" data-audit-type="action">Acciones</button>
            </div>
            <div class="audit-tools">
                <div class="search-field">
                    <svg class="icon" aria-hidden="true"><use href="#i-search"></use></svg>
                    <label class="sr-only" for="audit-q">Buscar en la auditoría</label>
                    <input type="search" id="audit-q" name="q" placeholder="Buscar por equipo, acción o IP…" autocomplete="off">
                </div>
                <button type="button" class="icon-btn" id="audit-refresh" aria-label="Actualizar registros" title="Actualizar">
                    <svg class="icon" aria-hidden="true"><use href="#i-refresh"></use></svg>
                </button>
            </div>
        </div>
        <div id="audit-table-wrap" role="tabpanel" aria-labelledby="tab-conn">
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col">Fecha</th>
                            <th scope="col">Equipo</th>
                            <th scope="col">Acción</th>
                            <th scope="col">IP</th>
                            <th scope="col">UUID</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php for ($i = 0; $i < 6; $i++): ?>
                            <tr class="skeleton-row" aria-hidden="true">
                                <td><span class="skeleton skeleton-text"></span><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
                                <td><span class="skeleton skeleton-text"></span></td>
                                <td><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
                                <td><span class="skeleton skeleton-text"></span></td>
                                <td><span class="skeleton skeleton-text"></span></td>
                            </tr>
                        <?php endfor; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div id="audit-pagination"></div>
    </section>
</div>
<?php $this->endSection(); ?>

<?php $this->section('scripts'); ?>
<?php $this->endSection(); ?>
