<?php $this->extend('layouts/app'); ?>

<?php $this->section('content'); ?>
<div id="users-root" class="page">
    <div class="page-header">
        <div>
            <h1 class="page-title">Usuarios</h1>
            <p class="page-subtitle">Cuentas con acceso al panel y sesiones abiertas en clientes RustDesk.</p>
        </div>
        <div class="page-actions">
            <button type="button" class="btn btn-primary" id="user-new">
                <svg class="icon" aria-hidden="true"><use href="#i-plus"></use></svg>
                <span>Nuevo usuario</span>
            </button>
        </div>
    </div>

    <section class="card" aria-labelledby="users-table-title">
        <h2 class="sr-only" id="users-table-title">Listado de usuarios</h2>
        <div class="table-wrap" id="users-table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Usuario</th>
                        <th scope="col">Nombre</th>
                        <th scope="col">Email</th>
                        <th scope="col">Rol</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Último acceso</th>
                        <th scope="col"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php for ($i = 0; $i < 5; $i++): ?>
                        <tr class="skeleton-row" aria-hidden="true">
                            <td><span class="skeleton skeleton-text"></span><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
                            <td><span class="skeleton skeleton-text"></span></td>
                            <td><span class="skeleton skeleton-text"></span></td>
                            <td><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
                            <td><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
                            <td><span class="skeleton skeleton-text"></span></td>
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
