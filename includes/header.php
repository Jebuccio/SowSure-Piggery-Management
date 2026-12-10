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
                <span data-theme-label>Dark mode</span>
            </button>
            <a href="<?= e(url('/login.php')) ?>">Sign in</a>
            <a class="button button-small" href="<?= e(url('/register.php')) ?>">Create account</a>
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