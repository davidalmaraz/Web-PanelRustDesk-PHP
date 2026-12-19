<?php
/**
 * Layout para login y configuración inicial.
 *
 * @var string      $siteName
 * @var string      $csrf
 * @var string|null $error
 * @var bool        $setupRequired
 * @var string      $locale
 * @var array       $locales
 */
$siteName = $siteName ?? 'RustPanel';
$csrf = $csrf ?? '';
$error = $error ?? null;
$setupRequired = ! empty($setupRequired);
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

$currentPath = trim(uri_string(), '/');
$page = str_ends_with($currentPath, 'setup') ? 'setup' : 'login';
$title = $page === 'setup' ? lang('Panel.setup_title') : lang('Panel.auth_login_title');
?>
<!doctype html>
<html lang="<?= esc($locale, 'attr') ?>" data-base="<?= esc(base_url(), 'attr') ?>" data-theme-default="<?= esc($themeDefault ?? 'dark', 'attr') ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= esc($title) ?> · <?= esc($siteName) ?></title>
    <meta name="description" content="<?= esc(lang('Panel.meta_description'), 'attr') ?>">
    <meta name="csrf-token" content="<?= esc($csrf, 'attr') ?>">
    <meta name="csrf-header" content="<?= esc('X-CSRF-TOKEN', 'attr') ?>">
    <meta name="theme-color" content="#0b1220">
    <meta name="color-scheme" content="dark light">
    <link rel="manifest" href="<?= esc(base_url('manifest.webmanifest'), 'attr') ?>">
    <link rel="icon" type="image/svg+xml" href="<?= esc(base_url('favicon.svg'), 'attr') ?>">
    <link rel="apple-touch-icon" href="<?= esc(base_url('assets/icons/icon-192.png'), 'attr') ?>">
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/app.css'), 'attr') ?>?v=<?= esc((string) (@filemtime(FCPATH . 'assets/css/app.css') ?: '1'), 'attr') ?>">
    <script src="<?= esc(base_url('assets/js/theme.js'), 'attr') ?>?v=<?= esc((string) (@filemtime(FCPATH . 'assets/js/theme.js') ?: '1'), 'attr') ?>"></script>
    <script src="<?= esc(base_url('i18n/' . $locale . '.js'), 'attr') ?>"></script>
    <script type="module" src="<?= esc(base_url('assets/js/app.js'), 'attr') ?>?v=<?= esc((string) (@filemtime(FCPATH . 'assets/js/app.js') ?: '1'), 'attr') ?>"></script>
</head>
<body class="auth-page" data-page="<?= esc($page, 'attr') ?>">
<svg xmlns="http://www.w3.org/2000/svg" class="svg-sprite" aria-hidden="true" focusable="false">
    <symbol id="i-alert" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4M12 17h.01"/></symbol>
    <symbol id="i-info" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></symbol>
    <symbol id="i-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m4 12 5 5L20 6"/></symbol>
    <symbol id="i-close" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m6 6 12 12M18 6 6 18"/></symbol>
    <symbol id="i-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/></symbol>
    <symbol id="i-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.8A8.5 8.5 0 1 1 11.2 3a6.6 6.6 0 0 0 9.8 9.8z"/></symbol>
    <symbol id="i-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></symbol>
    <symbol id="i-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3l18 18"/><path d="M10.6 5.2A10.9 10.9 0 0 1 12 5c6.4 0 10 7 10 7a17.6 17.6 0 0 1-3 3.9M6.7 6.7A17.4 17.4 0 0 0 2 12s3.6 7 10 7c1.7 0 3.2-.4 4.5-1"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></symbol>
    <symbol id="i-lock" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></symbol>
    <symbol id="i-user" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></symbol>
    <symbol id="i-shield" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></symbol>
    <symbol id="i-wifi-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m2 2 20 20"/><path d="M8.5 16.5a5 5 0 0 1 7 0"/><path d="M5 12.9a10 10 0 0 1 4-2.6"/><path d="M15 10.3a10 10 0 0 1 4 2.6"/><path d="M2 8.8a15 15 0 0 1 4.2-2.9M9.5 4.9A15 15 0 0 1 22 8.8"/><path d="M12 20h.01"/></symbol>
</svg>

<div class="offline-banner" id="offline-banner" role="status" aria-live="polite" hidden>
    <svg class="icon" aria-hidden="true"><use href="#i-wifi-off"></use></svg>
    <span><?= esc(lang('Panel.offline_banner_auth')) ?></span>
</div>

<header class="auth-top">
    <a class="brand brand-auth" href="<?= esc(base_url(), 'attr') ?>" aria-label="<?= esc($siteName, 'attr') ?>">
        <span class="brand-logo" aria-hidden="true">
            <svg viewBox="0 0 32 32" width="32" height="32" focusable="false"><rect width="32" height="32" rx="8" fill="#3b82f6"/><path d="M10 23V9h7a4 4 0 0 1 0 8h-7m7 0 4 6" stroke="#ffffff" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </span>
        <span class="brand-text">
            <strong><?= esc($siteName) ?></strong>
            <small><?= esc(lang('Panel.brand_tagline')) ?></small>
        </span>
    </a>
    <div class="auth-top-actions">
        <select class="select lang-select" id="lang-select" aria-label="<?= esc(lang('Panel.lang_select'), 'attr') ?>">
            <?php foreach ($locales as $code => $name): ?>
                <option value="<?= esc((string) $code, 'attr') ?>"<?= (string) $code === $locale ? ' selected' : '' ?>><?= esc((string) $name) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="button" class="icon-btn" id="theme-toggle" aria-label="<?= esc(lang('Panel.theme_toggle'), 'attr') ?>" title="<?= esc(lang('Panel.theme_toggle'), 'attr') ?>">
            <svg class="icon icon-when-dark" aria-hidden="true"><use href="#i-sun"></use></svg>
            <svg class="icon icon-when-light" aria-hidden="true"><use href="#i-moon"></use></svg>
        </button>
    </div>
</header>

<main class="auth-main" id="main-content">
    <?= $this->renderSection('content') ?>
</main>

<footer class="auth-footer">
    <p><?= esc(lang('Panel.auth_footer', ['site' => $siteName])) ?></p>
</footer>

<div id="toast-root" class="toast-root" aria-live="polite" aria-atomic="false"></div>
<div id="modal-root"></div>

<?= $this->renderSection('scripts') ?>
</body>
</html>
