<?php $this->extend('layouts/auth'); ?>

<?php $this->section('content'); ?>
<?php
$old = static function (string $key, string $default = ''): string {
    if (! function_exists('old')) {
        return $default;
    }
    $value = old($key);

    return $value === null ? $default : (string) $value;
};
?>
<section class="auth-card auth-card-wide card" aria-labelledby="setup-title">
    <div class="auth-card-logo" aria-hidden="true">
        <svg viewBox="0 0 32 32" width="40" height="40" focusable="false"><rect width="32" height="32" rx="8" fill="#3b82f6"/><path d="M10 23V9h7a4 4 0 0 1 0 8h-7m7 0 4 6" stroke="#ffffff" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>
    </div>
    <h1 class="auth-title" id="setup-title">Configuración inicial</h1>
    <p class="auth-subtitle">Crea la cuenta de administrador y los datos básicos del panel.</p>

    <div class="alert alert-info" role="note">
        <svg class="icon" aria-hidden="true"><use href="#i-info"></use></svg>
        <div class="alert-body">
            <strong>Primer inicio.</strong> Este formulario solo está disponible mientras no exista ningún usuario en el panel.
        </div>
    </div>

    <?php if (! empty($error)): ?>
        <div class="alert alert-danger" role="alert">
            <svg class="icon" aria-hidden="true"><use href="#i-alert"></use></svg>
            <div class="alert-body"><?= esc((string) $error) ?></div>
        </div>
    <?php endif; ?>

    <form id="setup-form" class="form-stack" method="post" action="<?= esc(base_url('setup'), 'attr') ?>">
        <?= csrf_field() ?>

        <div class="field">
            <label for="setup-site-name">Nombre del sitio</label>
            <input class="input" id="setup-site-name" name="site_name" type="text"
                   value="<?= esc($old('site_name', 'RustPanel'), 'attr') ?>" required maxlength="120" autocomplete="off" autofocus>
            <p class="hint">Se muestra en el panel y en la barra de título.</p>
        </div>

        <div class="form-grid-2">
            <div class="field">
                <label for="setup-username">Usuario administrador</label>
                <input class="input" id="setup-username" name="username" type="text"
                       value="<?= esc($old('username'), 'attr') ?>" required maxlength="64"
                       autocapitalize="none" spellcheck="false" autocomplete="username" placeholder="admin">
            </div>
            <div class="field">
                <label for="setup-display-name">Nombre visible</label>
                <input class="input" id="setup-display-name" name="display_name" type="text"
                       value="<?= esc($old('display_name'), 'attr') ?>" required maxlength="128" autocomplete="name" placeholder="Administrador">
            </div>
        </div>

        <div class="field">
            <label for="setup-email">Correo electrónico</label>
            <input class="input" id="setup-email" name="email" type="email"
                   value="<?= esc($old('email'), 'attr') ?>" required maxlength="190" autocomplete="email" placeholder="admin@ejemplo.com">
        </div>

        <div class="form-grid-2">
            <div class="field">
                <label for="setup-password">Contraseña</label>
                <div class="password-field">
                    <input class="input" id="setup-password" name="password" type="password"
                           required minlength="10" autocomplete="new-password" placeholder="Mínimo 10 caracteres">
                    <button type="button" class="icon-btn password-toggle" data-toggle-password data-target="setup-password"
                            aria-label="Mostrar contraseña" aria-pressed="false">
                        <svg class="icon icon-eye" aria-hidden="true"><use href="#i-eye"></use></svg>
                        <svg class="icon icon-eye-off" aria-hidden="true"><use href="#i-eye-off"></use></svg>
                    </button>
                </div>
                <p class="hint">Mínimo 10 caracteres.</p>
            </div>
            <div class="field">
                <label for="setup-password-confirm">Repite la contraseña</label>
                <div class="password-field">
                    <input class="input" id="setup-password-confirm" name="password_confirm" type="password"
                           required minlength="10" autocomplete="new-password" placeholder="Repite la contraseña">
                    <button type="button" class="icon-btn password-toggle" data-toggle-password data-target="setup-password-confirm"
                            aria-label="Mostrar contraseña" aria-pressed="false">
                        <svg class="icon icon-eye" aria-hidden="true"><use href="#i-eye"></use></svg>
                        <svg class="icon icon-eye-off" aria-hidden="true"><use href="#i-eye-off"></use></svg>
                    </button>
                </div>
                <p class="hint">Debe coincidir con la contraseña anterior.</p>
            </div>
        </div>

        <button type="submit" class="btn btn-primary btn-block" id="setup-submit">
            <svg class="icon" aria-hidden="true"><use href="#i-check"></use></svg>
            <span>Crear administrador y continuar</span>
        </button>
    </form>

    <p class="auth-help">¿Ya está configurado el panel? <a class="alert-link" href="<?= esc(base_url('login'), 'attr') ?>">Iniciar sesión</a></p>
</section>
<?php $this->endSection(); ?>

<?php $this->section('scripts'); ?>
<?php $this->endSection(); ?>
