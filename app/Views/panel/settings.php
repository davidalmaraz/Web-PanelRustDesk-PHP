<?php $this->extend('layouts/app'); ?>

<?php $this->section('content'); ?>
<?php
$locale = isset($locale) && is_string($locale) && $locale !== '' ? $locale : 'es';
$locales = isset($locales) && is_array($locales) && $locales ? $locales : [
    'es' => 'Español',
    'en' => 'English',
    'zh' => '简体中文',
    'ru' => 'Русский',
    'pt' => 'Português',
    'fr' => 'Français',
    'de' => 'Deutsch',
];
?>
<div id="settings-root" class="page">
    <div class="page-header">
        <div>
            <h1 class="page-title"><?= esc(lang('Panel.set_title')) ?></h1>
            <p class="page-subtitle"><?= esc(lang('Panel.set_subtitle')) ?></p>
        </div>
    </div>

    <div class="alert alert-danger" id="settings-alert" role="alert" hidden>
        <svg class="icon" aria-hidden="true"><use href="#i-alert"></use></svg>
        <div class="alert-body">
            <span id="settings-alert-text"><?= esc(lang('Panel.set_load_error')) ?></span>
            <button type="button" class="btn btn-secondary btn-sm" id="settings-retry"><?= esc(lang('Panel.common_retry')) ?></button>
        </div>
    </div>

    <form id="settings-form" class="settings-form" aria-label="<?= esc(lang('Panel.set_form_aria'), 'attr') ?>">
        <fieldset class="settings-fieldset" id="settings-fieldset" disabled>
            <div class="settings-grid">
                <section class="card settings-card" aria-labelledby="settings-general-title">
                    <div class="card-header">
                        <div>
                            <h2 class="card-title" id="settings-general-title"><?= esc(lang('Panel.set_general_title')) ?></h2>
                            <p class="card-subtitle"><?= esc(lang('Panel.set_general_subtitle')) ?></p>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="field">
                            <label for="set-site-name"><?= esc(lang('Panel.common_site_name')) ?></label>
                            <input class="input" id="set-site-name" name="site_name" type="text" required maxlength="120" autocomplete="off">
                        </div>
                        <div class="field">
                            <label for="set-public-url"><?= esc(lang('Panel.set_public_url')) ?></label>
                            <input class="input" id="set-public-url" name="public_url" type="url" maxlength="255" placeholder="<?= esc(lang('Panel.set_public_url_placeholder'), 'attr') ?>" autocomplete="off">
                            <p class="hint"><?= esc(lang('Panel.set_public_url_hint')) ?></p>
                        </div>
                        <div class="field">
                            <label for="set-theme-default"><?= esc(lang('Panel.set_theme_default')) ?></label>
                            <select class="select" id="set-theme-default" name="theme_default">
                                <option value="dark"><?= esc(lang('Panel.set_theme_dark')) ?></option>
                                <option value="light"><?= esc(lang('Panel.set_theme_light')) ?></option>
                            </select>
                            <p class="hint"><?= esc(lang('Panel.set_theme_default_hint')) ?></p>
                        </div>
                        <div class="field">
                            <label for="set-default-language"><?= esc(lang('Panel.set_default_language')) ?></label>
                            <select class="select" id="set-default-language" name="default_language">
                                <?php foreach ($locales as $code => $name): ?>
                                    <option value="<?= esc((string) $code, 'attr') ?>"<?= (string) $code === $locale ? ' selected' : '' ?>><?= esc((string) $name) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <p class="hint"><?= esc(lang('Panel.set_default_language_hint')) ?></p>
                        </div>
                    </div>
                </section>

                <section class="card settings-card" aria-labelledby="settings-devices-title">
                    <div class="card-header">
                        <div>
                            <h2 class="card-title" id="settings-devices-title"><?= esc(lang('Panel.set_devices_title')) ?></h2>
                            <p class="card-subtitle"><?= esc(lang('Panel.set_devices_subtitle')) ?></p>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="field">
                            <label for="set-threshold"><?= esc(lang('Panel.set_threshold_label')) ?></label>
                            <input class="input" id="set-threshold" name="online_threshold_seconds" type="number" min="30" step="10" required>
                            <p class="hint"><?= esc(lang('Panel.set_threshold_hint')) ?></p>
                        </div>
                        <div class="field">
                            <label for="set-retention"><?= esc(lang('Panel.set_retention_label')) ?></label>
                            <input class="input" id="set-retention" name="audit_retention_days" type="number" min="1" step="1" required>
                            <p class="hint"><?= esc(lang('Panel.set_retention_hint')) ?></p>
                        </div>
                        <div class="field">
                            <label for="set-sysinfo"><?= esc(lang('Panel.set_sysinfo_label')) ?></label>
                            <input class="input" id="set-sysinfo" name="sysinfo_version" type="number" min="1" step="1" required>
                            <p class="hint"><?= esc(lang('Panel.set_sysinfo_hint')) ?></p>
                        </div>
                    </div>
                </section>
            </div>
        </fieldset>

        <div class="settings-actions">
            <button type="submit" class="btn btn-primary" id="settings-save" disabled>
                <svg class="icon" aria-hidden="true"><use href="#i-check"></use></svg>
                <span><?= esc(lang('Panel.common_save')) ?></span>
            </button>
        </div>
    </form>

    <section class="card api-card" aria-labelledby="settings-api-title">
        <div class="card-header">
            <div>
                <h2 class="card-title" id="settings-api-title"><?= esc(lang('Panel.common_api_url')) ?></h2>
                <p class="card-subtitle"><?= esc(lang('Panel.set_api_subtitle')) ?></p>
            </div>
        </div>
        <div class="card-body">
            <div class="api-url-row">
                <label class="sr-only" for="settings-api-url"><?= esc(lang('Panel.common_api_url')) ?></label>
                <input class="input mono" id="settings-api-url" type="text" readonly value="">
                <button type="button" class="btn btn-secondary" id="settings-copy-url">
                    <svg class="icon" aria-hidden="true"><use href="#i-copy"></use></svg>
                    <span><?= esc(lang('Panel.common_copy_url')) ?></span>
                </button>
            </div>
            <ul class="api-guide">
                <li><?= esc(lang('Panel.set_api_guide_1')) ?></li>
                <li><?= lang('Panel.set_api_guide_2') ?></li>
                <li><?= lang('Panel.set_api_guide_3') ?></li>
                <li><?= esc(lang('Panel.set_api_guide_4')) ?></li>
            </ul>
        </div>
    </section>
</div>
<?php $this->endSection(); ?>

<?php $this->section('scripts'); ?>
<?php $this->endSection(); ?>
