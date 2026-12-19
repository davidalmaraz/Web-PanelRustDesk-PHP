<?php
/**
 * 404 del panel. Se sirve sin layout porque puede ocurrir sin sesión.
 *
 * @var string|null $message
 */
$message = $message ?? lang('Messages.notfound_text');
?>
<!doctype html>
<html lang="<?= esc($locale ?? 'es', 'attr') ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>404 · <?= esc(lang('Messages.notfound_title')) ?></title>
    <meta name="theme-color" content="#0b1220">
    <link rel="icon" type="image/svg+xml" href="<?= esc(base_url('favicon.svg'), 'attr') ?>">
    <style>
        :root {
            --bg: #0b1220;
            --surface: #111a2e;
            --border: rgba(255, 255, 255, .08);
            --text: #e6edf7;
            --muted: #93a4bd;
            --accent: #3b82f6;
        }
        @media (prefers-color-scheme: light) {
            :root {
                --bg: #f3f6fb;
                --surface: #ffffff;
                --border: rgba(15, 23, 42, .1);
                --text: #0f172a;
                --muted: #5b6b83;
            }
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px;
            background: var(--bg);
            color: var(--text);
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
        }
        .card {
            width: 100%;
            max-width: 440px;
            padding: 36px 32px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 18px;
            text-align: center;
            box-shadow: 0 24px 60px rgba(0, 0, 0, .25);
        }
        .logo { width: 56px; height: 56px; margin: 0 auto 18px; display: block; }
        .code {
            margin: 0;
            font-size: 64px;
            font-weight: 800;
            line-height: 1;
            letter-spacing: -.04em;
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        h1 { margin: 12px 0 8px; font-size: 22px; }
        p { margin: 0 0 24px; color: var(--muted); line-height: 1.6; }
        .actions { display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 42px;
            padding: 0 18px;
            border-radius: 10px;
            border: 1px solid var(--border);
            color: var(--text);
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
        }
        .btn-primary {
            background: var(--accent);
            border-color: transparent;
            color: #fff;
        }
        .btn:hover { filter: brightness(1.08); }
        .btn:focus-visible { outline: 3px solid rgba(59, 130, 246, .45); outline-offset: 2px; }
    </style>
</head>
<body>
    <main class="card">
        <svg class="logo" viewBox="0 0 32 32" aria-hidden="true" focusable="false">
            <rect width="32" height="32" rx="8" fill="#3b82f6"/>
            <path d="M10 23V9h7a4 4 0 0 1 0 8h-7m7 0 4 6" stroke="#fff" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <p class="code">404</p>
        <h1><?= esc(lang('Messages.notfound_title')) ?></h1>
        <p><?= esc($message) ?></p>
        <div class="actions">
            <a class="btn btn-primary" href="<?= esc(base_url('panel'), 'attr') ?>"><?= esc(lang('Messages.notfound_go_panel')) ?></a>
            <a class="btn" href="<?= esc(base_url('login'), 'attr') ?>"><?= esc(lang('Messages.notfound_login')) ?></a>
        </div>
    </main>
</body>
</html>
