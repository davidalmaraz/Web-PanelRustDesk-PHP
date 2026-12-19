<?php $this->extend('layouts/auth'); ?>

<?php $this->section('content'); ?>
<?php
$oldUsername = function_exists('old') ? (string) (old('username') ?? '') : '';
?>
<section class="auth-card card" aria-labelledby="login-title">
    <div class="auth-card-logo" aria-hidden="true">
        <svg viewBox="0 0 32 32" width="40" height="40" focusable="false"><rect width="32" height="32" rx="8" fill="#3b82f6"/><path d="M10 23V9h7a4 4 0 0 1 0 8h-7m7 0 4 6" stroke="#ffffff" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>
    </div>
    <h1 class="auth-title" id="login-title">Iniciar sesión</h1>
    <p class="auth-subtitle">Accede al panel de administración de <?= esc($siteName ?? 'RustPanel') ?>.</p>

    <?php if (! empty($error)): ?>
        <div class="alert alert-danger" role="alert">
            <svg class="icon" aria-hidden="true"><use href="#i-alert"></use></svg>
            <div class="alert-body"><?= esc((string) $error) ?></div>
        </div>
    <?php endif; ?>

    <?php if (! empty($setupRequired)): ?>
        <div class="alert alert-info" role="status">
            <svg class="icon" aria-hidden="true"><use href="#i-info"></use></svg>
            <div class="alert-body">
                Todavía no hay usuarios configurados.
                <a class="alert-link" href="<?= esc(base_url('setup'), 'attr') ?>">Ir a la configuración inicial</a>
            </div>
        </div>
    <?php endif; ?>

    <form id="login-form" class="form-stack" method="post" action="<?= esc(base_url('login'), 'attr') ?>">
        <?= csrf_field() ?>

        <div class="field">
            <label for="login-username">Usuario</label>
            <div class="input-icon-wrap">
                <svg class="icon input-icon" aria-hidden="true"><use href="#i-user"></use></svg>
                <input class="input input-with-icon" id="login-username" name="username" type="text"
                       value="<?= esc($oldUsername, 'attr') ?>" autocomplete="username" required maxlength="64"
                       placeholder="tu_usuario" autofocus>
            </div>
        </div>

        <div class="field">
            <label for="login-password">Contraseña</label>
            <div class="password-field input-icon-wrap">
                <svg class="icon input-icon" aria-hidden="true"><use href="#i-lock"></use></svg>
                <input class="input input-with-icon input-with-icon-action" id="login-password" name="password" type="password"
                       autocomplete="current-password" required placeholder="Tu contraseña">
                <button type="button" class="icon-btn password-toggle" data-toggle-password data-target="login-password"
                        aria-label="Mostrar contraseña" aria-pressed="false">
                    <svg class="icon icon-eye" aria-hidden="true"><use href="#i-eye"></use></svg>
                    <svg class="icon icon-eye-off" aria-hidden="true"><use href="#i-eye-off"></use></svg>
                </button>
            </div>
        </div>

        <button type="submit" class="btn btn-primary btn-block" id="login-submit">
            <svg class="icon" aria-hidden="true"><use href="#i-shield"></use></svg>
            <span>Entrar</span>
        </button>
    </form>

    <p class="auth-help">¿Problemas para acceder? Contacta con un administrador del panel.</p>
</section>
<?php $this->endSection(); ?>

<?php $this->section('scripts'); ?>
<?php $this->endSection(); ?>
