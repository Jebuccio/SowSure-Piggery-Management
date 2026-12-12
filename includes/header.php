<?php
declare(strict_types=1);

$pageTitle = $pageTitle ?? 'SowSure';
$bodyClass = $bodyClass ?? '';
$profile = is_authenticated() ? current_profile() : [];
$rawLang = (string) ($profile['preferred_language'] ?? 'en');
$activeLang = in_array($rawLang, ['en', 'tl', 'ceb'], true) ? $rawLang : 'en';
$flashMessages = pull_flash();
?>
<!doctype html>
<html lang="<?= e($activeLang) ?>" data-lang="<?= e($activeLang) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="SowSure sow breeding and care tracking system">
    <meta name="theme-color" content="#214e34">
    <link rel="icon" type="image/jpeg" href="<?= e(url('/assets/img/logo.jpeg')) ?>">
    <title><?= e($pageTitle) ?> · SowSure</title>
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('sowsure_theme');
                var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                var theme = (saved === 'dark' || saved === 'light') ? saved : (prefersDark ? 'dark' : 'light');
                document.documentElement.setAttribute('data-theme', theme);
            } catch (e) {}
        })();
    </script>
    <link rel="stylesheet" href="<?= e(url('/assets/css/app.css')) ?>">
    <script src="<?= e(url('/assets/js/app.js')) ?>" defer></script>
    <style>
        /* --- Global Responsive & Anti-Overflow Guardrails --- */
        *, *::before, *::after {
            box-sizing: border-box;
        }
        html, body {
            max-width: 100%;
            overflow-x: hidden;
            -webkit-text-size-adjust: 100%;
        }
        body {
            font-size: 16px;
            line-height: 1.55;
        }
        .button, button, a.button {
            white-space: nowrap;
            min-height: 44px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            font-weight: 700;
            border-radius: 12px;
            max-width: 100%;
        }
        .card, .dashboard-panel, .stat-card {
            min-width: 0;
            max-width: 100%;
            overflow-wrap: break-word;
            word-wrap: break-word;
        }

        /* --- Fix Public Header on 360px Mobile Viewports --- */
        .public-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            padding: 0.75rem 1rem !important;
            flex-wrap: nowrap;
        }
        .public-header .brand {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            min-width: 0;
            flex-shrink: 1;
        }
        .public-header .brand strong {
            font-size: 1.05rem;
            white-space: nowrap;
        }
        .public-header nav {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            flex-shrink: 0;
        }
        .public-header nav a {
            white-space: nowrap;
            font-size: 0.85rem;
            font-weight: 700;
            padding: 0.42rem 0.72rem;
            min-height: 38px;
        }
        .public-header .theme-toggle-btn {
            min-height: 38px;
            padding: 0.4rem 0.65rem;
            border-radius: 999px;
            white-space: nowrap;
            font-size: 0.82rem;
        }

        @media (max-width: 480px) {
            .public-header {
                padding: 0.65rem 0.75rem !important;
                gap: 0.35rem;
            }
            .public-header .brand small {
                display: none !important;
            }
            .public-header .brand-mark {
                width: 32px !important;
                height: 32px !important;
                flex-shrink: 0;
            }
            .public-header .theme-toggle-btn {
                width: 36px;
                height: 36px;
                padding: 0;
                justify-content: center;
            }
            .public-header .theme-toggle-btn [data-theme-label] {
                display: none !important;
            }
            .public-header nav a {
                font-size: 0.8rem;
                padding: 0.38rem 0.62rem;
            }
        }
    </style>
</head>
<body class="<?= e($bodyClass) ?>">
<a class="skip-link" href="#main-content">Skip to content</a>
<?php if (is_authenticated()): ?>
    <?php require __DIR__ . '/navigation.php'; ?>
<?php else: ?>
    <header class="public-header">
        <a class="brand" href="<?= e(url('/')) ?>" aria-label="SowSure home">
            <span class="brand-mark" aria-hidden="true" style="overflow:hidden;padding:0;">
                <img src="<?= e(url('/assets/img/logo.jpeg')) ?>" alt="SowSure" style="width:100%;height:100%;object-fit:cover;border-radius:50%;display:block;">
            </span>
            <span><strong>SowSure</strong><small>Smart piggery management</small></span>
        </a>
        <nav aria-label="Account navigation">
            <button type="button" class="theme-toggle-btn" data-theme-toggle aria-label="Toggle dark or light mode">
                <span data-theme-icon aria-hidden="true">🌙</span>
                <span data-theme-label>Dark</span>
            </button>
            <a href="<?= e(url('/login.php')) ?>">Sign in</a>
            <a class="button button-small" href="<?= e(url('/register.php')) ?>">Register</a>
        </nav>
    </header>
<?php endif; ?>
<div class="<?= is_authenticated() ? 'app-shell' : 'public-shell' ?>">
    <?php if (is_authenticated()): ?><div class="content-shell"><?php endif; ?>
    <?php foreach ($flashMessages as $type => $message): ?>
        <div class="flash flash-<?= e($type) ?>" role="status">
            <span><?= e($message) ?></span>
            <button type="button" data-dismiss aria-label="Dismiss message">&times;</button>
        </div>
    <?php endforeach; ?>
    <main id="main-content">