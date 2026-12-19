<?php $this->extend('layouts/app'); ?>

<?php $this->section('content'); ?>
<div id="groups-root" class="page">
    <div class="page-header">
        <div>
            <h1 class="page-title">Grupos</h1>
            <p class="page-subtitle">Agrupa equipos de tu libreta y compártelos con otros usuarios de RustDesk.</p>
        </div>
        <div class="page-actions">
            <button type="button" class="btn btn-primary" id="groups-new">
                <svg class="icon" aria-hidden="true"><use href="#i-plus"></use></svg>
                <span>Nuevo grupo</span>
            </button>
        </div>
    </div>

    <section class="card" aria-labelledby="groups-table-title">
        <h2 class="sr-only" id="groups-table-title">Listado de grupos</h2>
        <div class="table-wrap" id="groups-table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Grupo</th>
                        <th scope="col">Equipos</th>
                        <th scope="col">Compartido con</th>
                        <th scope="col"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php for ($i = 0; $i < 5; $i++): ?>
                        <tr class="skeleton-row" aria-hidden="true">
                            <td><span class="skeleton skeleton-text"></span><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
                            <td><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
                            <td><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
                            <td><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
                        </tr>
                    <?php endfor; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?php $this->endSection(); ?>

<?php $this->section('scripts'); ?>
<?php $this->endSection(); ?>
