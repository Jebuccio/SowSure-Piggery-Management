<?php
declare(strict_types=1);

$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$navItems = [
    ['/dashboard.php', t('dashboard'), 'home'],
    ['/ai.php', 'SowSure AI', 'sparkle'],
    ['/sows/index.php', t('sows'), 'sow'],
    ['/breeding/index.php', t('breeding'), 'breeding'],
    ['/care/index.php', t('care'), 'care'],
    ['/schedule/index.php', t('schedule'), 'calendar'],
];

$renderNavIcon = static function (string $icon): string {
    if ($icon === 'sparkle') {
        return '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l1.9 5.8a2 2 0 0 0 1.3 1.3L21 12l-5.8 1.9a2 2 0 0 0-1.3 1.3L12 21l-1.9-5.8a2 2 0 0 0-1.3-1.3L3 12l5.8-1.9a2 2 0 0 0 1.3-1.3L12 3z"/></svg>';
    }
    return function_exists('nav_icon') ? nav_icon($icon) : '';
};
?>
<style>
.theme-toggle-sidebar {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    width: 100%;
    min-height: 40px;
    padding: 0.5rem 0.85rem;
    margin-bottom: 0.65rem;
    border-radius: 12px;
    border: 1px solid rgba(255, 255, 255, 0.22);
    background: rgba(255, 255, 255, 0.08);
    color: #eef4f0;
    font: inherit;
    font-size: 0.86rem;
    font-weight: 600;
    cursor: pointer;
    transition: background-color 0.18s ease, border-color 0.18s ease;
}
.theme-toggle-sidebar:hover {
    background: rgba(255, 255, 255, 0.15);
    border-color: rgba(255, 255, 255, 0.35);
}
.mobile-theme-pill {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.35rem;
    min-height: 36px;
    padding: 0.35rem 0.7rem;
    border-radius: 999px;
    border: 1px solid var(--line, rgba(128, 128, 128, 0.28));
    background: var(--paper, transparent);
    color: inherit;
    font: inherit;
    font-size: 0.8rem;
    font-weight: 600;
    cursor: pointer;
}
@media (max-width: 380px) {
    .mobile-theme-pill [data-theme-label] {
        display: none;
    }
}
</style>

<aside class="sidebar">
    <a class="brand brand-light" href="<?= e(url('/dashboard.php')) ?>">
        <span class="brand-mark">S</span>
        <span><strong>SowSure</strong><small>Smart piggery management</small></span>
    </a>
    <nav class="primary-nav" aria-label="Main navigation">
        <?php foreach ($navItems as [$href, $label, $icon]): ?>
            <?php $active = ($href === '/dashboard.php' || $href === '/ai.php') ? $currentPath === $href : str_starts_with($currentPath, dirname($href)); ?>
            <a href="<?= e(url($href)) ?>" class="<?= $active ? 'active' : '' ?>">
                <?= $renderNavIcon($icon) ?><span><?= e($label) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-account">
        <button type="button" class="theme-toggle-sidebar" data-theme-toggle aria-label="Toggle dark or light mode">
            <span data-theme-icon aria-hidden="true">🌙</span>
            <span data-theme-label>Dark mode</span>
        </button>
        <a href="<?= e(url('/profile.php')) ?>">
            <span class="avatar"><?= e(strtoupper(mb_substr($profile['full_name'] ?? 'U', 0, 1))) ?></span>
            <span><strong><?= e($profile['full_name'] ?? 'Your profile') ?></strong><small><?= e($profile['farm_name'] ?? '') ?></small></span>
        </a>
        <form method="post" action="<?= e(url('/logout.php')) ?>">
            <?= csrf_field() ?>
            <button class="text-button" type="submit">Sign out</button>
        </form>
    </div>
</aside>

<header class="mobile-header">
    <a class="brand" href="<?= e(url('/dashboard.php')) ?>">
        <span class="brand-mark">S</span><strong>SowSure</strong>
    </a>
    <div style="display:flex;align-items:center;gap:0.5rem;">
        <button type="button" class="mobile-theme-pill" data-theme-toggle aria-label="Toggle dark or light mode">
            <span data-theme-icon aria-hidden="true">🌙</span>
            <span data-theme-label>Dark</span>
        </button>
        <a class="avatar" href="<?= e(url('/profile.php')) ?>" aria-label="Open profile">
            <?= e(strtoupper(mb_substr($profile['full_name'] ?? 'U', 0, 1))) ?>
        </a>
        <form method="post" action="<?= e(url('/logout.php')) ?>" style="margin:0;">
            <?= csrf_field() ?>
            <button
                type="submit"
                title="Sign out"
                aria-label="Sign out"
                style="display:inline-grid;place-items:center;width:36px;height:36px;border-radius:50%;border:1px solid var(--line, rgba(128,128,128,0.28));background:var(--paper, transparent);color:inherit;cursor:pointer;padding:0;"
            >
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                    <polyline points="16 17 21 12 16 7"/>
                    <line x1="21" y1="12" x2="9" y2="12"/>
                </svg>
            </button>
        </form>
    </div>
</header>

<nav class="bottom-nav" aria-label="Mobile navigation">
    <?php foreach ($navItems as [$href, $label, $icon]): ?>
        <?php $active = ($href === '/dashboard.php' || $href === '/ai.php') ? $currentPath === $href : str_starts_with($currentPath, dirname($href)); ?>
        <a href="<?= e(url($href)) ?>" class="<?= $active ? 'active' : '' ?>">
            <?= $renderNavIcon($icon) ?><span><?= e($label) ?></span>
        </a>
    <?php endforeach; ?>
</nav>