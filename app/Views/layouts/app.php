<?php
/**
 * Layout principal del panel.
 *
 * @var string      $title
 * @var string      $active
 * @var array       $user
 * @var string      $siteName
 * @var string      $csrf
 * @var string      $csrfHeader
 * @var string      $locale
 * @var array       $locales
 */
$title = $title ?? 'Panel';
$active = $active ?? 'dashboard';
$user = is_array($user ?? null) ? $user : [];
$siteName = $siteName ?? 'RustPanel';
$csrf = $csrf ?? '';
$csrfHeader = $csrfHeader ?? 'X-CSRF-TOKEN';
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

$displayName = trim((string) ($user['display_name'] ?? ''));
if ($displayName === '') {
    $displayName = trim((string) ($user['username'] ?? ''));
}
if ($displayName === '') {
    $displayName = lang('Panel.common_user');
}
$username = (string) ($user['username'] ?? '');
$email = (string) ($user['email'] ?? '');
$isAdmin = ! empty($user['is_admin']);

$initials = '';
$words = preg_split('/\s+/u', $displayName) ?: [];
foreach (array_slice($words, 0, 2) as $word) {
    if ($word !== '') {
        $initials .= mb_strtoupper(mb_substr($word, 0, 1));
    }
}
if ($initials === '') {
    $initials = mb_strtoupper(mb_substr($username !== '' ? $username : 'U', 0, 1));
}

$navItems = [
    ['key' => 'dashboard', 'label' => lang('Panel.nav_dashboard'), 'icon' => 'dashboard', 'href' => base_url('panel')],
    ['key' => 'devices', 'label' => lang('Panel.nav_devices'), 'icon' => 'devices', 'href' => base_url('panel/devices')],
    ['key' => 'addressbook', 'label' => lang('Panel.nav_addressbook'), 'icon' => 'addressbook', 'href' => base_url('panel/addressbook')],
    ['key' => 'groups', 'label' => lang('Panel.nav_groups'), 'icon' => 'groups', 'href' => base_url('panel/groups')],
    ['key' => 'audit', 'label' => lang('Panel.nav_audit'), 'icon' => 'audit', 'href' => base_url('panel/audit')],
];
if ($isAdmin) {
    $navItems[] = ['key' => 'users', 'label' => lang('Panel.nav_users'), 'icon' => 'users', 'href' => base_url('panel/users')];
    $navItems[] = ['key' => 'settings', 'label' => lang('Panel.nav_settings'), 'icon' => 'settings', 'href' => base_url('panel/settings')];
}
?>
<!doctype html>
<html lang="<?= esc($locale, 'attr') ?>" data-base="<?= esc(base_url(), 'attr') ?>" data-theme-default="<?= esc($themeDefault ?? 'dark', 'attr') ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= esc($title) ?> · <?= esc($siteName) ?></title>
    <meta name="description" content="<?= esc(lang('Panel.meta_description'), 'attr') ?>">
    <meta name="csrf-token" content="<?= esc($csrf, 'attr') ?>">
    <meta name="csrf-header" content="<?= esc($csrfHeader, 'attr') ?>">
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
<body data-page="<?= esc($active, 'attr') ?>" data-user-id="<?= (int) ($user['id'] ?? 0) ?>" data-is-admin="<?= $isAdmin ? '1' : '0' ?>">
<svg xmlns="http://www.w3.org/2000/svg" class="svg-sprite" aria-hidden="true" focusable="false">
    <symbol id="i-dashboard" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></symbol>
    <symbol id="i-devices" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="13" rx="2"/><path d="M8 21h8M12 17v4"/></symbol>
    <symbol id="i-addressbook" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/><circle cx="12" cy="8" r="2"/><path d="M8.5 14.2c.8-1.5 2.1-2.2 3.5-2.2s2.7.7 3.5 2.2"/></symbol>
    <symbol id="i-groups" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="12" height="9" rx="2"/><rect x="9" y="12" width="12" height="9" rx="2"/></symbol>
    <symbol id="i-audit" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6M9 12h6M9 16h4"/></symbol>
    <symbol id="i-users" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></symbol>
    <symbol id="i-settings" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h.09a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51h.09a1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.09a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></symbol>
    <symbol id="i-search" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></symbol>
    <symbol id="i-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/></symbol>
    <symbol id="i-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.8A8.5 8.5 0 1 1 11.2 3a6.6 6.6 0 0 0 9.8 9.8z"/></symbol>
    <symbol id="i-install" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M4 21h16"/></symbol>
    <symbol id="i-menu" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6h16M4 12h16M4 18h16"/></symbol>
    <symbol id="i-close" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m6 6 12 12M18 6 6 18"/></symbol>
    <symbol id="i-logout" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5M21 12H9"/></symbol>
    <symbol id="i-copy" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></symbol>
    <symbol id="i-plus" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></symbol>
    <symbol id="i-trash" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6M10 11v6M14 11v6"/></symbol>
    <symbol id="i-edit" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></symbol>
    <symbol id="i-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></symbol>
    <symbol id="i-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3l18 18"/><path d="M10.6 5.2A10.9 10.9 0 0 1 12 5c6.4 0 10 7 10 7a17.6 17.6 0 0 1-3 3.9M6.7 6.7A17.4 17.4 0 0 0 2 12s3.6 7 10 7c1.7 0 3.2-.4 4.5-1"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></symbol>
    <symbol id="i-refresh" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-2.6-6.4"/><path d="M21 3v6h-6"/></symbol>
    <symbol id="i-chevron-left" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></symbol>
    <symbol id="i-chevron-right" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></symbol>
    <symbol id="i-chevron-down" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></symbol>
    <symbol id="i-tag" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L2 12V2h10l8.6 8.6a2 2 0 0 1 0 2.8z"/><circle cx="7.5" cy="7.5" r="1.5"/></symbol>
    <symbol id="i-key" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="7.5" cy="15.5" r="4.5"/><path d="m10.7 12.3 8.8-8.8M17 6l3 3M14 9l2 2"/></symbol>
    <symbol id="i-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m4 12 5 5L20 6"/></symbol>
    <symbol id="i-alert" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4M12 17h.01"/></symbol>
    <symbol id="i-info" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></symbol>
    <symbol id="i-wifi-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m2 2 20 20"/><path d="M8.5 16.5a5 5 0 0 1 7 0"/><path d="M5 12.9a10 10 0 0 1 4-2.6"/><path d="M15 10.3a10 10 0 0 1 4 2.6"/><path d="M2 8.8a15 15 0 0 1 4.2-2.9M9.5 4.9A15 15 0 0 1 22 8.8"/><path d="M12 20h.01"/></symbol>
    <symbol id="i-user" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></symbol>
    <symbol id="i-shield" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></symbol>
    <symbol id="i-clock" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></symbol>
    <symbol id="i-activity" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></symbol>
    <symbol id="i-cpu" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="6" width="12" height="12" rx="2"/><path d="M9 2v2M15 2v2M9 20v2M15 20v2M2 9h2M2 15h2M20 9h2M20 15h2"/></symbol>
    <symbol id="i-link" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.1 0l3-3a5 5 0 0 0-7.1-7.1l-1.5 1.5"/><path d="M14 11a5 5 0 0 0-7.1 0l-3 3a5 5 0 0 0 7.1 7.1l1.5-1.5"/></symbol>
    <symbol id="i-lock" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></symbol>
    <symbol id="i-external" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3h7v7M10 14 21 3"/><path d="M21 14v5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5"/></symbol>
</svg>

<div class="offline-banner" id="offline-banner" role="status" aria-live="polite" hidden>
    <svg class="icon" aria-hidden="true"><use href="#i-wifi-off"></use></svg>
    <span><?= esc(lang('Panel.offline_banner')) ?></span>
</div>

<a class="skip-link" href="#main-content"><?= esc(lang('Panel.skip_to_content')) ?></a>

<aside class="sidebar" id="sidebar" aria-label="<?= esc(lang('Panel.nav_main_aria'), 'attr') ?>">
    <a class="brand" href="<?= esc(base_url('panel'), 'attr') ?>" aria-label="<?= esc(lang('Panel.brand_home_aria', ['site' => $siteName]), 'attr') ?>">
        <span class="brand-logo" aria-hidden="true">
            <svg viewBox="0 0 32 32" width="32" height="32" focusable="false"><rect width="32" height="32" rx="8" fill="#3b82f6"/><path d="M10 23V9h7a4 4 0 0 1 0 8h-7m7 0 4 6" stroke="#ffffff" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </span>
        <span class="brand-text">
            <strong><?= esc($siteName) ?></strong>
            <small><?= esc(lang('Panel.brand_tagline')) ?></small>
        </span>
    </a>

    <nav class="sidebar-nav" aria-label="<?= esc(lang('Panel.nav_sections_aria'), 'attr') ?>">
        <p class="nav-section-label"><?= esc(lang('Panel.nav_section_management')) ?></p>
        <ul class="nav-list">
            <?php foreach ($navItems as $item): ?>
                <?php $isActive = $active === $item['key']; ?>
                <li>
                    <a class="nav-item<?= $isActive ? ' is-active' : '' ?>" href="<?= esc($item['href'], 'attr') ?>"<?= $isActive ? ' aria-current="page"' : '' ?>>
                        <svg class="icon" aria-hidden="true"><use href="#i-<?= esc($item['icon'], 'attr') ?>"></use></svg>
                        <span><?= esc($item['label']) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>

    <div class="sidebar-footer">
        <div class="sidebar-user">
            <span class="avatar avatar-sm" aria-hidden="true"><?= esc($initials) ?></span>
            <div class="sidebar-user-info">
                <span class="sidebar-user-name"><?= esc($displayName) ?></span>
                <span class="sidebar-user-role"><?= $isAdmin ? esc(lang('Panel.role_admin')) : esc(lang('Panel.role_user')) ?></span>
            </div>
        </div>
    </div>
</aside>

<div class="sidebar-overlay" id="sidebar-overlay" hidden></div>

<div class="app-shell">
    <header class="topbar" role="banner">
        <button type="button" class="icon-btn topbar-menu-btn" id="sidebar-toggle" aria-label="<?= esc(lang('Panel.menu_open_aria'), 'attr') ?>" aria-controls="sidebar" aria-expanded="false">
            <svg class="icon" aria-hidden="true"><use href="#i-menu"></use></svg>
        </button>

        <form class="global-search" id="global-search-form" role="search" method="get" action="<?= esc(base_url('panel/devices'), 'attr') ?>">
            <svg class="icon" aria-hidden="true"><use href="#i-search"></use></svg>
            <label class="sr-only" for="global-search-input"><?= esc(lang('Panel.common_search_devices')) ?></label>
            <input type="search" name="q" id="global-search-input" placeholder="<?= esc(lang('Panel.search_global_placeholder'), 'attr') ?>" autocomplete="off">
            <kbd class="global-search-kbd" aria-hidden="true">/</kbd>
        </form>

        <div class="topbar-actions">
            <button type="button" class="btn btn-secondary btn-sm install-btn" id="install-btn" hidden>
                <svg class="icon icon-sm" aria-hidden="true"><use href="#i-install"></use></svg>
                <span><?= esc(lang('Panel.pwa_install')) ?></span>
            </button>

            <select class="select lang-select" id="lang-select" aria-label="<?= esc(lang('Panel.lang_select'), 'attr') ?>">
                <?php foreach ($locales as $code => $name): ?>
                    <option value="<?= esc((string) $code, 'attr') ?>"<?= (string) $code === $locale ? ' selected' : '' ?>><?= esc((string) $name) ?></option>
                <?php endforeach; ?>
            </select>

            <button type="button" class="icon-btn" id="theme-toggle" aria-label="<?= esc(lang('Panel.theme_toggle'), 'attr') ?>" title="<?= esc(lang('Panel.theme_toggle'), 'attr') ?>">
                <svg class="icon icon-when-dark" aria-hidden="true"><use href="#i-sun"></use></svg>
                <svg class="icon icon-when-light" aria-hidden="true"><use href="#i-moon"></use></svg>
            </button>

            <div class="user-menu-wrap">
                <button type="button" class="user-menu-btn" id="user-menu-btn" aria-haspopup="menu" aria-expanded="false" aria-controls="user-menu">
                    <span class="avatar" aria-hidden="true"><?= esc($initials) ?></span>
                    <span class="user-menu-name"><?= esc($displayName) ?></span>
                    <svg class="icon icon-sm" aria-hidden="true"><use href="#i-chevron-down"></use></svg>
                </button>
                <div class="user-menu card" id="user-menu" role="menu" aria-label="<?= esc(lang('Panel.user_menu_aria'), 'attr') ?>" hidden>
                    <div class="user-menu-head">
                        <span class="avatar avatar-lg" aria-hidden="true"><?= esc($initials) ?></span>
                        <div class="user-menu-id">
                            <strong><?= esc($displayName) ?></strong>
                            <span class="user-menu-sub">@<?= esc($username) ?></span>
                            <?php if ($email !== ''): ?>
                                <span class="user-menu-sub"><?= esc($email) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <p class="user-menu-role">
                        <svg class="icon icon-sm" aria-hidden="true"><use href="#i-<?= $isAdmin ? 'shield' : 'user' ?>"></use></svg>
                        <?= $isAdmin ? esc(lang('Panel.role_admin')) : esc(lang('Panel.role_user')) ?>
                    </p>
                    <?php if ($isAdmin): ?>
                        <a class="menu-item" role="menuitem" href="<?= esc(base_url('panel/settings'), 'attr') ?>">
                            <svg class="icon icon-sm" aria-hidden="true"><use href="#i-settings"></use></svg>
                            <span><?= esc(lang('Panel.nav_settings')) ?></span>
                        </a>
                    <?php endif; ?>
                    <a class="menu-item menu-item-danger" role="menuitem" href="<?= esc(base_url('logout'), 'attr') ?>">
                        <svg class="icon icon-sm" aria-hidden="true"><use href="#i-logout"></use></svg>
                        <span><?= esc(lang('Panel.common_logout')) ?></span>
                    </a>
                </div>
            </div>
        </div>
    </header>

    <main class="content" id="main-content" tabindex="-1">
        <?= $this->renderSection('content') ?>
    </main>
</div>

<div id="toast-root" class="toast-root" aria-live="polite" aria-atomic="false"></div>
<div id="drawer-root"></div>
<div id="modal-root"></div>

<?= $this->renderSection('scripts') ?>
</body>
</html>
