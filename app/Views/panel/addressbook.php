<?php $this->extend('layouts/app'); ?>

<?php $this->section('content'); ?>
<div id="addressbook-root" class="page">
    <div class="page-header">
        <div>
            <h1 class="page-title">Libreta de direcciones</h1>
            <p class="page-subtitle">Equipos y etiquetas que se sincronizan con el cliente RustDesk.</p>
        </div>
        <div class="page-actions">
            <button type="button" class="btn btn-primary" id="ab-import">
                <svg class="icon" aria-hidden="true"><use href="#i-addressbook"></use></svg>
                <span>Importar equipos</span>
            </button>
            <button type="button" class="btn btn-secondary" id="ab-refresh">
                <svg class="icon" aria-hidden="true"><use href="#i-refresh"></use></svg>
                <span>Actualizar</span>
            </button>
        </div>
    </div>

    <section class="card ab-sync" aria-labelledby="ab-sync-title">
        <span class="ab-sync-icon" aria-hidden="true">
            <svg class="icon" aria-hidden="true"><use href="#i-addressbook"></use></svg>
        </span>
        <div class="ab-sync-body">
            <h2 class="ab-sync-title" id="ab-sync-title">Sincronización con el cliente</h2>
            <p class="ab-sync-text">
                La libreta se sincroniza automáticamente cuando inicias sesión en RustDesk con tu cuenta del panel.
                Los cambios que hagas aquí se aplicarán en el próximo ciclo de sincronización del cliente.
            </p>
        </div>
    </section>

    <section class="card tags-card" aria-labelledby="tags-title">
        <div class="card-header">
            <div>
                <h2 class="card-title" id="tags-title">Etiquetas</h2>
                <p class="card-subtitle">Crea etiquetas con color para clasificar los equipos de la libreta.</p>
            </div>
        </div>
        <div class="card-body">
            <form id="tag-add-form" class="tag-add-form">
                <div class="field">
                    <label for="tag-name">Nombre de la etiqueta</label>
                    <input class="input" id="tag-name" name="name" type="text" maxlength="64" required placeholder="Ej.: Oficina, Ventas, Producción">
                </div>
                <div class="field tag-color-field">
                    <label for="tag-color">Color</label>
                    <input class="color-input" id="tag-color" name="color" type="color" value="#1E88E5">
                </div>
                <button type="submit" class="btn btn-primary" id="tag-add-submit">
                    <svg class="icon" aria-hidden="true"><use href="#i-plus"></use></svg>
                    <span>Agregar etiqueta</span>
                </button>
            </form>
            <div id="tags-list" aria-live="polite">
                <div class="skeleton-row" aria-hidden="true">
                    <span class="skeleton skeleton-text"></span>
                    <span class="skeleton skeleton-text skeleton-text-sm"></span>
                </div>
            </div>
        </div>
    </section>

    <section class="card" aria-labelledby="peers-title">
        <div class="card-header">
            <div>
                <h2 class="card-title" id="peers-title">Equipos de la libreta</h2>
                <p class="card-subtitle">Alias, etiquetas y notas que verá el cliente RustDesk.</p>
            </div>
        </div>
        <div class="devices-toolbar" role="search" aria-label="Buscar en la libreta">
            <div class="search-field">
                <svg class="icon" aria-hidden="true"><use href="#i-search"></use></svg>
                <label class="sr-only" for="peers-q">Buscar equipos en la libreta</label>
                <input type="search" id="peers-q" name="q" placeholder="Buscar por alias, ID, hostname o etiqueta…" autocomplete="off">
            </div>
        </div>
        <div class="table-wrap" id="peers-table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Alias</th>
                        <th scope="col">ID</th>
                        <th scope="col">Hostname</th>
                        <th scope="col">Plataforma</th>
                        <th scope="col">Etiquetas</th>
                        <th scope="col">Nota</th>
                        <th scope="col"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php for ($i = 0; $i < 5; $i++): ?>
                        <tr class="skeleton-row" aria-hidden="true">
                            <td><span class="skeleton skeleton-text"></span><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
                            <td><span class="skeleton skeleton-text"></span></td>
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
        <div id="peers-pagination"></div>
    </section>
</div>
<?php $this->endSection(); ?>

<?php $this->section('scripts'); ?>
<?php $this->endSection(); ?>
