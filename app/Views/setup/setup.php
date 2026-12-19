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
    <h1 class="auth-title" id="setup-title"><?= esc(lang('Panel.setup_title')) ?></h1>
    <p class="auth-subtitle"><?= esc(lang('Panel.setup_subtitle')) ?></p>

    <div class="alert alert-info" role="note">
        <svg class="icon" aria-hidden="true"><use href="#i-info"></use></svg>
        <div class="alert-body">
            <strong><?= esc(lang('Panel.setup_first_run_title')) ?></strong> <?= esc(lang('Panel.setup_first_run_text')) ?>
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
            <label for="setup-site-name"><?= esc(lang('Panel.common_site_name')) ?></label>
            <input class="input" id="setup-site-name" name="site_name" type="text"
                   value="<?= esc($old('site_name', 'RustPanel'), 'attr') ?>" required maxlength="120" autocomplete="off" autofocus>
            <p class="hint"><?= esc(lang('Panel.setup_site_name_hint')) ?></p>
        </div>

        <div class="form-grid-2">
            <div class="field">
                <label for="setup-username"><?= esc(lang('Panel.setup_admin_username')) ?></label>
                <input class="input" id="setup-username" name="username" type="text"
                       value="<?= esc($old('username'), 'attr') ?>" required maxlength="64"
                       autocapitalize="none" spellcheck="false" autocomplete="username" placeholder="admin">
            </div>
            <div class="field">
                <label for="setup-display-name"><?= esc(lang('Panel.common_display_name')) ?></label>
                <input class="input" id="setup-display-name" name="display_name" type="text"
                       value="<?= esc($old('display_name'), 'attr') ?>" required maxlength="128" autocomplete="name" placeholder="<?= esc(lang('Panel.setup_admin_display_placeholder'), 'attr') ?>">
            </div>
        </div>

        <div class="field">
            <label for="setup-email"><?= esc(lang('Panel.common_email')) ?></label>
            <input class="input" id="setup-email" name="email" type="email"
                   value="<?= esc($old('email'), 'attr') ?>" required maxlength="190" autocomplete="email" placeholder="<?= esc(lang('Panel.setup_email_placeholder'), 'attr') ?>">
        </div>

        <div class="form-grid-2">
            <div class="field">
                <label for="setup-password"><?= esc(lang('Panel.common_password')) ?></label>
                <div class="password-field">
                    <input class="input" id="setup-password" name="password" type="password"
                           required minlength="10" autocomplete="new-password" placeholder="<?= esc(lang('Panel.common_password_min_placeholder'), 'attr') ?>">
                    <button type="button" class="icon-btn password-toggle" data-toggle-password data-target="setup-password"
                            aria-label="<?= esc(lang('Panel.common_show_password'), 'attr') ?>" aria-pressed="false">
                        <svg class="icon icon-eye" aria-hidden="true"><use href="#i-eye"></use></svg>
                        <svg class="icon icon-eye-off" aria-hidden="true"><use href="#i-eye-off"></use></svg>
                    </button>
                </div>
                <p class="hint"><?= esc(lang('Panel.common_password_min_hint')) ?></p>
            </div>
            <div class="field">
                <label for="setup-password-confirm"><?= esc(lang('Panel.setup_password_repeat')) ?></label>
                <div class="password-field">
                    <input class="input" id="setup-password-confirm" name="password_confirm" type="password"
                           required minlength="10" autocomplete="new-password" placeholder="<?= esc(lang('Panel.setup_password_repeat_placeholder'), 'attr') ?>">
                    <button type="button" class="icon-btn password-toggle" data-toggle-password data-target="setup-password-confirm"
                            aria-label="<?= esc(lang('Panel.common_show_password'), 'attr') ?>" aria-pressed="false">
                        <svg class="icon icon-eye" aria-hidden="true"><use href="#i-eye"></use></svg>
                        <svg class="icon icon-eye-off" aria-hidden="true"><use href="#i-eye-off"></use></svg>
                    </button>
                </div>
                <p class="hint"><?= esc(lang('Panel.setup_password_repeat_hint')) ?></p>
            </div>
        </div>

        <button type="submit" class="btn btn-primary btn-block" id="setup-submit">
            <svg class="icon" aria-hidden="true"><use href="#i-check"></use></svg>
            <span><?= esc(lang('Panel.setup_submit')) ?></span>
        </button>
    </form>

    <p class="auth-help"><?= esc(lang('Panel.setup_already_configured')) ?> <a class="alert-link" href="<?= esc(base_url('login'), 'attr') ?>"><?= esc(lang('Panel.auth_login_title')) ?></a></p>
</section>
<?php $this->endSection(); ?>

<?php $this->section('scripts'); ?>
<?php $this->endSection(); ?>
