<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/bootstrap.php';
require_auth();

$today = manila_today();
$dataError = null;
$sows = [];
$archivedSows = [];
$breedingRows = [];
$careRows = [];

$userId = auth_user_id();
$token = access_token();
$herdView = ($_GET['view'] ?? 'active') === 'active' ? 'active' : 'archived';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $targetSowId = trim((string) ($_POST['sow_id'] ?? ''));

    if ($targetSowId === '') {
        flash('error', 'Missing sow identifier.');
        redirect('/dashboard.php');
    }

    try {
        if ($action === 'delete_sow') {
            $supabase->delete('sows', [
                'id' => 'eq.' . $targetSowId,
                'owner_id' => 'eq.' . $userId,
            ], $token);

            flash('success', 'Sow record permanently deleted.');
            redirect('/dashboard.php?view=' . rawurlencode($herdView));
        }

        if ($action === 'restore_sow') {
            $supabase->update('sows', [
                'id' => 'eq.' . $targetSowId,
                'owner_id' => 'eq.' . $userId,
            ], [
                'archived_at' => null,
            ], $token);

            flash('success', 'Sow restored to your active herd.');
            redirect('/dashboard.php?view=active');
        }

        if ($action === 'upload_sow_photo') {
            if (!isset($_FILES['sow_photo']) || ($_FILES['sow_photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                throw new RuntimeException('Please choose a valid image file to upload.');
            }

            $file = $_FILES['sow_photo'];
            if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
                throw new RuntimeException('Image must be 5 MB or smaller.');
            }

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = (string) $finfo->file($file['tmp_name']);
            $allowedMimes = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
            ];

            if (!isset($allowedMimes[$mimeType])) {
                throw new RuntimeException('Only JPG, PNG, or WEBP images are supported.');
            }

            $ext = $allowedMimes[$mimeType];
            $objectPath = $userId . '/' . $targetSowId . '_' . time() . '.' . $ext;
            $publicUrl = $supabase->uploadStorageFile(
                'sow-photos',
                $objectPath,
                $file['tmp_name'],
                $mimeType,
                $token
            );

            $supabase->update('sows', [
                'id' => 'eq.' . $targetSowId,
                'owner_id' => 'eq.' . $userId,
            ], [
                'photo_url' => $publicUrl,
            ], $token);

            flash('success', 'Sow photo updated successfully.');
            redirect('/dashboard.php?view=' . rawurlencode($herdView));
        }
    } catch (Throwable $exception) {
        error_log('Dashboard sow action failed (' . $action . '): ' . $exception->getMessage());
        flash('error', $exception->getMessage());
        redirect('/dashboard.php?view=' . rawurlencode($herdView));
    }
}

try {
    $sowsRaw = $supabase->select('sows', [
        'select' => 'id,name,tag_number,status,photo_url,archived_at',
        'owner_id' => 'eq.' . $userId,
        'archived_at' => 'is.null',
        'order' => 'name.asc',
    ], $token);
    $sows = is_array($sowsRaw) ? $sowsRaw : [];
} catch (Throwable $exception) {
    error_log('Dashboard sows failed: ' . $exception->getMessage());
    $sows = [];
}

try {
    $archivedRaw = $supabase->select('sows', [
        'select' => 'id,name,tag_number,status,photo_url,archived_at',
        'owner_id' => 'eq.' . $userId,
        'archived_at' => 'not.is.null',
        'order' => 'archived_at.desc',
    ], $token);
    $archivedSows = is_array($archivedRaw) ? $archivedRaw : [];
} catch (Throwable $exception) {
    error_log('Dashboard archived sows failed: ' . $exception->getMessage());
    $archivedSows = [];
}

$sowMap = [];
foreach ($sows as $sow) {
    if (!empty($sow['id'])) {
        $sowMap[$sow['id']] = $sow;
    }
}

try {
    $breedingRaw = $supabase->select('breeding_records', [
        'select' => 'id,sow_id,breeding_date,expected_farrowing_date',
        'owner_id' => 'eq.' . $userId,
        'order' => 'breeding_date.desc',
    ], $token);

    if (is_array($breedingRaw)) {
        foreach ($breedingRaw as $record) {
            $sowId = $record['sow_id'] ?? null;
            if ($sowId && isset($sowMap[$sowId])) {
                $record['sows'] = $sowMap[$sowId];
                $breedingRows[] = $record;
            }
        }
    }
} catch (Throwable $exception) {
    error_log('Dashboard breeding failed: ' . $exception->getMessage());
    $breedingRows = [];
}

try {
    $careRaw = $supabase->select('care_activities', [
        'select' => 'id,sow_id,activity_type,scheduled_date,completed_at',
        'owner_id' => 'eq.' . $userId,
        'order' => 'scheduled_date.asc',
    ], $token);

    if (is_array($careRaw)) {
        foreach ($careRaw as $activity) {
            $sowId = $activity['sow_id'] ?? null;
            if ($sowId && isset($sowMap[$sowId])) {
                $activity['sows'] = $sowMap[$sowId];
                $careRows[] = $activity;
            }
        }
    }
} catch (Throwable $exception) {
    error_log('Dashboard care failed: ' . $exception->getMessage());
    $careRows = [];
}

$latestBySow = [];
foreach ($breedingRows as $record) {
    if (($record['sows']['archived_at'] ?? null) === null && !isset($latestBySow[$record['sow_id']])) {
        $latestBySow[$record['sow_id']] = $record;
    }
}
$upcomingFarrowing = array_values($latestBySow);
usort($upcomingFarrowing, static fn (array $a, array $b): int => strcmp($a['expected_farrowing_date'], $b['expected_farrowing_date']));
$upcomingFarrowing = array_slice($upcomingFarrowing, 0, 5);

$upcomingCare = array_values(array_filter($careRows, static fn (array $a): bool =>
    ($a['scheduled_date'] ?? '') >= $today && empty($a['completed_at']) && ($a['sows']['archived_at'] ?? null) === null
));
$upcomingCare = array_slice($upcomingCare, 0, 5);

$overdueCare = array_values(array_filter($careRows, static fn (array $a): bool =>
    ($a['scheduled_date'] ?? '') < $today && empty($a['completed_at']) && ($a['sows']['archived_at'] ?? null) === null
));

try {
    $profile = current_profile();
} catch (Throwable $exception) {
    $profile = ['full_name' => 'Farm User', 'farm_name' => 'My Farm'];
}

$hour = (int) (new DateTimeImmutable('now', new DateTimeZone('Asia/Manila')))->format('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
$firstName = explode(' ', trim((string) ($profile['full_name'] ?? 'there')))[0];
$displayedSows = $herdView === 'archived' ? $archivedSows : $sows;

$pageTitle = 'Dashboard';
require dirname(__DIR__) . '/includes/header.php';
?>
<style>
[data-reveal] {
    opacity: 0;
    transform: translateY(18px) scale(0.985);
    transition:
        opacity 0.55s cubic-bezier(0.22, 1, 0.36, 1),
        transform 0.55s cubic-bezier(0.22, 1, 0.36, 1);
    transition-delay: var(--reveal-delay, 0ms);
    will-change: opacity, transform;
}
[data-reveal].is-visible {
    opacity: 1;
    transform: translateY(0) scale(1);
}
@media (prefers-reduced-motion: reduce) {
    [data-reveal] {
        opacity: 1 !important;
        transform: none !important;
        transition: none !important;
    }
}

/* --- Responsive Header & Button Safety --- */
.dashboard-heading {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 1rem;
    flex-wrap: wrap;
    margin-bottom: 1.25rem;
}
.dashboard-heading h1 {
    font-size: clamp(1.5rem, 4.2vw, 2.05rem);
    line-height: 1.18;
    margin: 0.2rem 0 0.35rem;
}
.dashboard-heading p {
    font-size: 0.96rem;
    line-height: 1.45;
    opacity: 0.86;
    margin: 0;
}
.dashboard-heading .button-row {
    display: flex;
    gap: 0.6rem;
    flex-wrap: wrap;
}
.dashboard-heading .button-row .button {
    min-height: 44px;
    padding: 0.55rem 1rem;
    font-size: 0.9rem;
    white-space: nowrap;
}

/* --- AI Launcher Card --- */
.ai-launcher-card {
    position: relative;
    padding: 1.15rem 1.25rem;
    margin-bottom: 1.35rem;
    border-radius: 18px;
    border: 1px solid var(--line);
    background: linear-gradient(145deg, var(--paper) 0%, var(--cream) 100%);
    box-shadow: var(--shadow);
    overflow: hidden;
    transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
}
.ai-launcher-card:hover {
    border-color: rgba(47, 122, 80, 0.45);
    box-shadow: 0 14px 32px rgba(23, 61, 41, 0.12);
}
html[data-theme="dark"] .ai-launcher-card {
    background: linear-gradient(145deg, #1a2a22 0%, #121e18 100%);
    border-color: #2c4639;
}
html[data-theme="dark"] .ai-launcher-card:hover {
    border-color: #4ade80;
    box-shadow: 0 14px 34px rgba(0, 0, 0, 0.45);
}
.ai-launcher-card::after {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, #214e34, #4ade80, #eab308, #214e34);
    background-size: 250% 100%;
    animation: ai-launcher-shimmer 6s linear infinite;
}
@keyframes ai-launcher-shimmer {
    0% { background-position: 0% 50%; }
    100% { background-position: 250% 50%; }
}

.ai-launcher-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.65rem;
    flex-wrap: wrap;
    margin-bottom: 0.8rem;
}
.ai-launcher-brand {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex-wrap: wrap;
    min-width: 0;
}
.ai-launcher-title {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    font-size: 0.88rem;
    font-weight: 800;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: var(--forest-900);
    white-space: nowrap;
}
html[data-theme="dark"] .ai-launcher-title {
    color: #eef6f1;
}
.ai-launcher-logo {
    width: 24px;
    height: 24px;
    border-radius: 50%;
    object-fit: cover;
    display: block;
    flex-shrink: 0;
    border: 1px solid rgba(47, 122, 80, 0.35);
}
.ai-live-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0.2rem 0.6rem;
    border-radius: 999px;
    font-size: 0.73rem;
    font-weight: 700;
    white-space: nowrap;
    background: rgba(34, 197, 94, 0.14);
    color: #166534;
}
html[data-theme="dark"] .ai-live-pill {
    background: rgba(74, 222, 128, 0.15);
    color: #4ade80;
}
.ai-live-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: #22c55e;
    box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.22);
    animation: ai-dot-pulse 2s infinite;
}
@keyframes ai-dot-pulse {
    0%, 100% { transform: scale(1); opacity: 1; }
    50% { transform: scale(1.25); opacity: 0.7; }
}

.ai-launcher-form {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.34rem 0.38rem 0.34rem 0.85rem;
    border-radius: 14px;
    border: 1.5px solid var(--line);
    background: var(--paper);
    transition: border-color 0.2s ease, box-shadow 0.2s ease;
}
.ai-launcher-form:focus-within {
    border-color: #2f7a50;
    box-shadow: 0 0 0 3px rgba(47, 122, 80, 0.16);
}
html[data-theme="dark"] .ai-launcher-form {
    background: #0e1813;
    border-color: #2f4b3e;
}
html[data-theme="dark"] .ai-launcher-form:focus-within {
    border-color: #4ade80;
    box-shadow: 0 0 0 3px rgba(74, 222, 128, 0.15);
}
.ai-launcher-form input {
    flex: 1;
    min-width: 0;
    border: 0 !important;
    background: transparent !important;
    box-shadow: none !important;
    outline: none !important;
    min-height: 40px;
    padding: 0.3rem 0 !important;
    font-size: 0.94rem;
    color: var(--ink);
}
.ai-launcher-submit {
    min-height: 40px;
    padding: 0 0.95rem;
    border-radius: 11px;
    border: 0;
    background: linear-gradient(135deg, #214e34, #2e6b48);
    color: #ffffff;
    font-weight: 700;
    font-size: 0.86rem;
    display: inline-flex;
    align-items: center;
    gap: 0.38rem;
    cursor: pointer;
    white-space: nowrap;
    flex-shrink: 0;
    transition: transform 0.16s ease, box-shadow 0.16s ease;
}
.ai-launcher-submit:hover {
    transform: translateY(-1px);
    box-shadow: 0 6px 16px rgba(33, 78, 52, 0.32);
}

.ai-launcher-chips {
    display: flex;
    align-items: center;
    gap: 0.45rem;
    flex-wrap: wrap;
    margin-top: 0.75rem;
}
.ai-chip-link {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0.36rem 0.76rem;
    border-radius: 999px;
    border: 1px solid var(--line);
    background: var(--paper);
    color: var(--ink);
    font-size: 0.8rem;
    font-weight: 600;
    text-decoration: none;
    white-space: nowrap;
    transition: transform 0.16s ease, border-color 0.16s ease, background-color 0.16s ease;
}
.ai-chip-link:hover {
    transform: translateY(-1px);
    border-color: #2f7a50;
    background: var(--forest-50);
}
html[data-theme="dark"] .ai-chip-link {
    background: #17271f;
    border-color: #2e483b;
    color: #e4efe8;
}
html[data-theme="dark"] .ai-chip-link:hover {
    border-color: #4ade80;
    background: #20362b;
}

/* --- Stats & Quick Actions Responsiveness --- */
.stats-grid .stat-card,
.dashboard-grid .dashboard-panel,
.action-grid a {
    min-width: 0;
    transition: transform 0.24s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.24s ease, border-color 0.24s ease;
}
.stats-grid .stat-card:hover,
.action-grid a:hover {
    transform: translateY(-3px);
    box-shadow: 0 12px 26px rgba(18, 50, 34, 0.1);
}
.stat-card small {
    font-size: 0.82rem;
    line-height: 1.25;
}
.stat-card strong {
    font-size: 1.65rem;
    line-height: 1.15;
}
.stat-card span {
    font-size: 0.8rem;
    line-height: 1.3;
}

.quick-actions {
    margin-bottom: 1.4rem;
}
.action-grid a {
    min-height: 58px;
    padding: 0.85rem 1rem;
}
.action-grid a strong {
    display: block;
    font-size: 0.94rem;
    line-height: 1.25;
}
.action-grid a small {
    display: block;
    font-size: 0.8rem;
    line-height: 1.3;
    opacity: 0.8;
}

/* --- Herd Directory Cards --- */
.herd-card-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(min(100%, 275px), 1fr));
    gap: 1.05rem;
    margin-top: 1.05rem;
}
.herd-card {
    padding: 0;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    border: 1px solid var(--line);
    border-radius: 16px;
    min-width: 0;
    transition: transform 0.26s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.26s ease, border-color 0.26s ease;
}
.herd-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 14px 30px rgba(0, 0, 0, 0.14);
    border-color: rgba(47, 122, 80, 0.45);
}
.herd-card-media {
    position: relative;
    width: 100%;
    height: 180px;
    background: linear-gradient(135deg, #e7e2d5 0%, #d4ccb9 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}
html[data-theme="dark"] .herd-card-media {
    background: linear-gradient(135deg, #1d2e26 0%, #14211b 100%);
}
.herd-card-media img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform 0.45s cubic-bezier(0.22, 1, 0.36, 1);
}
.herd-card:hover .herd-card-media img {
    transform: scale(1.04);
}
.herd-photo-btn {
    cursor: pointer;
    padding: 0.38rem 0.75rem;
    font-size: 0.79rem;
    border-radius: 10px;
    background: rgba(255, 255, 255, 0.94);
    color: #14221b;
    backdrop-filter: blur(6px);
    border: 1px solid rgba(0, 0, 0, 0.14);
    box-shadow: 0 3px 12px rgba(0, 0, 0, 0.16);
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    font-weight: 700;
    white-space: nowrap;
    transition: transform 0.15s ease, background-color 0.15s ease;
}
.herd-photo-btn:hover {
    transform: translateY(-1px);
    background: #ffffff;
}
.herd-card-footer {
    display: flex;
    gap: 0.5rem;
    align-items: center;
    justify-content: space-between;
    border-top: 1px solid var(--line);
    padding-top: 0.8rem;
}
.herd-card-footer .button {
    min-height: 40px;
    white-space: nowrap;
}

/* --- Mobile Breakpoint (Phones <= 768px & Narrow 360px) --- */
@media (max-width: 768px) {
    .dashboard-heading .button-row {
        width: 100%;
        display: grid;
        grid-template-columns: 1fr 1fr;
    }
    .dashboard-heading .button-row .button {
        width: 100%;
        padding: 0.5rem 0.65rem;
        font-size: 0.88rem;
    }
    .ai-launcher-card {
        padding: 1rem;
    }
    .ai-launcher-chips {
        flex-wrap: nowrap;
        overflow-x: auto;
        padding-bottom: 0.25rem;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
    }
    .ai-launcher-chips::-webkit-scrollbar {
        display: none;
    }
    .stats-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        gap: 0.65rem !important;
    }
    .stats-grid .stat-card {
        padding: 0.85rem !important;
    }
    .action-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        gap: 0.65rem !important;
    }
    .action-grid a {
        padding: 0.75rem 0.8rem;
    }
    .herd-filter-tabs {
        width: 100%;
        display: grid !important;
        grid-template-columns: 1fr 1fr;
    }
    .herd-filter-tabs .button {
        width: 100%;
        justify-content: center;
        padding: 0.45rem 0.6rem;
        font-size: 0.84rem;
    }
}

@media (max-width: 380px) {
    .stats-grid .stat-icon {
        display: none;
    }
    .action-grid a small {
        display: none;
    }
}
</style>

<div class="dashboard-heading" data-reveal>
    <div>
        <span class="eyebrow"><?= e(format_date($today, 'l, F j')) ?></span>
        <h1><?= e($greeting) ?>, <?= e($firstName) ?>.</h1>
        <p><?= e($profile['farm_name'] ?? 'Your farm') ?> · Here is what needs your attention.</p>
    </div>
    <div class="button-row">
        <a class="button button-secondary" href="<?= e(url('/sows/create.php')) ?>">+ Add sow</a>
        <a class="button" href="<?= e(url('/care/create.php')) ?>">+ Schedule care</a>
    </div>
</div>

<?php if ($dataError): ?><div class="form-alert" role="alert" style="margin-bottom:1rem;"><?= e($dataError) ?></div><?php endif; ?>

<section class="stats-grid" aria-label="Farm summary">
    <article class="stat-card card" data-reveal style="--reveal-delay: 0ms;">
        <span class="stat-icon"><?= nav_icon('sow') ?></span>
        <div><small>Active sows</small><strong><?= count($sows) ?></strong><span>Current herd records</span></div>
    </article>
    <article class="stat-card card" data-reveal style="--reveal-delay: 60ms;">
        <span class="stat-icon light"><?= nav_icon('calendar') ?></span>
        <div><small>Upcoming farrowing</small><strong><?= count($upcomingFarrowing) ?></strong><span>Latest relevant records</span></div>
    </article>
    <article class="stat-card card" data-reveal style="--reveal-delay: 120ms;">
        <span class="stat-icon earth"><?= nav_icon('care') ?></span>
        <div><small>Upcoming care</small><strong><?= count($upcomingCare) ?></strong><span>Incomplete activities</span></div>
    </article>
    <article class="stat-card card <?= $overdueCare ? 'needs-attention' : '' ?>" data-reveal style="--reveal-delay: 180ms;">
        <span class="stat-icon amber"><?= nav_icon('care') ?></span>
        <div><small>Overdue care</small><strong><?= count($overdueCare) ?></strong><span><?= $overdueCare ? 'Needs attention' : 'Nothing overdue' ?></span></div>
    </article>
</section>

<section class="quick-actions" data-reveal style="--reveal-delay: 40ms;">
    <div class="section-heading"><div><span class="eyebrow">Shortcuts</span><h2>Quick actions</h2></div></div>
    <div class="action-grid">
        <a href="<?= e(url('/sows/create.php')) ?>"><?= nav_icon('sow') ?><span><strong>Add a sow</strong><small>Create a herd record</small></span></a>
        <a href="<?= e(url('/breeding/create.php')) ?>"><?= nav_icon('breeding') ?><span><strong>Record breeding</strong><small>Calculate farrowing</small></span></a>
        <a href="<?= e(url('/care/create.php')) ?>"><?= nav_icon('care') ?><span><strong>Schedule care</strong><small>Plan the next activity</small></span></a>
        <a href="<?= e(url('/schedule/index.php')) ?>"><?= nav_icon('calendar') ?><span><strong>Open schedule</strong><small>Review gestation dates</small></span></a>
    </div>
</section>

<section class="card ai-launcher-card" data-reveal style="--reveal-delay: 60ms;" aria-label="SowSure AI Quick Launcher">
    <div class="ai-launcher-top">
        <div class="ai-launcher-brand">
            <span class="ai-launcher-title">
                <img src="<?= e(url('/assets/img/logo.jpeg')) ?>" alt="SowSure AI" class="ai-launcher-logo">
                <span>SowSure AI Copilot</span>
            </span>
            <span class="ai-live-pill">
                <span class="ai-live-dot" aria-hidden="true"></span>
                <span>Live Herd Connected</span>
            </span>
        </div>
        <a href="<?= e(url('/ai.php')) ?>" class="button button-secondary" style="min-height: 36px; padding: 0.35rem 0.8rem; font-size: 0.82rem; border-radius: 10px; white-space: nowrap;">
            Open Full Workspace →
        </a>
    </div>

    <form action="<?= e(url('/ai.php')) ?>" method="get" data-no-loading="true" class="ai-launcher-form">
        <input
            type="text"
            name="q"
            required
            placeholder="Ask SowSure AI anything in English, Tagalog, or Bisaya..."
            aria-label="Ask SowSure AI"
            autocomplete="off"
        >
        <button type="submit" class="ai-launcher-submit">
            <span>Ask AI ➤</span>
        </button>
    </form>

    <div class="ai-launcher-chips">
        <a href="<?= e(url('/ai.php')) ?>?q=<?= urlencode('Give me a daily farm briefing for my active sows and upcoming farrowing dates.') ?>" class="ai-chip-link">
            ✨ Daily farm briefing
        </a>
        <a href="<?= e(url('/ai.php')) ?>?q=<?= urlencode('What is the 114-day farrowing preparation checklist for my pregnant sow?') ?>" class="ai-chip-link">
            📅 114-day farrowing prep
        </a>
        <a href="<?= e(url('/ai.php')) ?>?q=<?= urlencode('Ano ang tamang isolation at unang pag-aalaga kapag may lagnat o matamlay ang inahin?') ?>" class="ai-chip-link">
            🩺 Isolated sow checklist
        </a>
        <a href="<?= e(url('/ai.php')) ?>?q=<?= urlencode('Give me a practical gestation feeding and vaccination schedule for sows.') ?>" class="ai-chip-link">
            🌾 Gestation care routine
        </a>
    </div>
</section>

<?php if ($overdueCare): ?>
<section class="overdue-panel card" data-reveal>
    <div><span class="alert-mark">!</span><div><span class="eyebrow">Action needed</span><h2><?= count($overdueCare) ?> overdue <?= count($overdueCare) === 1 ? 'activity' : 'activities' ?></h2><p>Review incomplete care and mark finished work as complete.</p></div></div>
    <a class="button button-warm" href="<?= e(url('/care/index.php?view=overdue')) ?>">View care</a>
</section>
<?php endif; ?>

<section class="dashboard-grid">
    <article class="card dashboard-panel" data-reveal style="--reveal-delay: 40ms;">
        <div class="section-heading"><div><span class="eyebrow">Gestation</span><h2>Upcoming farrowing</h2></div><a href="<?= e(url('/schedule/index.php')) ?>">View schedule</a></div>
        <?php if (!$upcomingFarrowing): ?>
            <div class="mini-empty"><p>No upcoming farrowing dates.</p><a href="<?= e(url('/breeding/create.php')) ?>">Record breeding</a></div>
        <?php else: ?>
            <div class="dashboard-list">
            <?php foreach ($upcomingFarrowing as $record): $sow = $record['sows'] ?? []; $days = (int) (new DateTimeImmutable($today))->diff(new DateTimeImmutable($record['expected_farrowing_date']))->format('%a'); ?>
                <a href="<?= e(url('/sows/view.php?id=' . rawurlencode($record['sow_id']))) ?>">
                    <span class="date-tile"><strong><?= e((new DateTimeImmutable($record['expected_farrowing_date']))->format('d')) ?></strong><small><?= e((new DateTimeImmutable($record['expected_farrowing_date']))->format('M')) ?></small></span>
                    <span><strong><?= e($sow['name'] ?? 'Sow') ?></strong><small>Tag <?= e($sow['tag_number'] ?? '—') ?> · <?= $days ?> days away</small></span><span class="chevron">›</span>
                </a>
            <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </article>
    <article class="card dashboard-panel" data-reveal style="--reveal-delay: 100ms;">
        <div class="section-heading"><div><span class="eyebrow">Care agenda</span><h2>Coming up</h2></div><a href="<?= e(url('/care/index.php')) ?>">View care</a></div>
        <?php if (!$upcomingCare): ?>
            <div class="mini-empty"><p>No upcoming care scheduled.</p><a href="<?= e(url('/care/create.php')) ?>">Schedule an activity</a></div>
        <?php else: ?>
            <div class="dashboard-list">
            <?php foreach ($upcomingCare as $activity): $sow = $activity['sows'] ?? []; ?>
                <a href="<?= e(url('/care/edit.php?id=' . rawurlencode($activity['id']))) ?>">
                    <span class="date-tile earth"><strong><?= e((new DateTimeImmutable($activity['scheduled_date']))->format('d')) ?></strong><small><?= e((new DateTimeImmutable($activity['scheduled_date']))->format('M')) ?></small></span>
                    <span><strong><?= e(ucwords(str_replace('_', ' ', $activity['activity_type']))) ?></strong><small><?= e($sow['name'] ?? 'Sow') ?> · Tag <?= e($sow['tag_number'] ?? '—') ?></small></span><span class="chevron">›</span>
                </a>
            <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </article>
</section>

<section class="card dashboard-panel" style="margin-top:1.5rem;" data-reveal aria-label="Herd overview">
    <div class="section-heading" style="flex-wrap:wrap;gap:0.75rem;">
        <div>
            <span class="eyebrow">Herd Directory</span>
            <h2><?= $herdView === 'archived' ? 'Archived (' . count($archivedSows) . ')' : 'Active (' . count($sows) . ')' ?></h2>
        </div>
        <div class="button-row herd-filter-tabs">
            <a class="button <?= $herdView === 'active' ? '' : 'button-secondary' ?>" href="<?= e(url('/dashboard.php?view=active')) ?>">Active (<?= count($sows) ?>)</a>
            <a class="button <?= $herdView === 'archived' ? '' : 'button-secondary' ?>" href="<?= e(url('/dashboard.php?view=archived')) ?>">Archived (<?= count($archivedSows) ?>)</a>
        </div>
    </div>

    <?php if (!$displayedSows): ?>
        <div class="mini-empty">
            <p><?= $herdView === 'archived' ? 'No archived sows in history.' : 'No active sows registered yet.' ?></p>
            <?php if ($herdView === 'active'): ?><a href="<?= e(url('/sows/create.php')) ?>">Add a sow</a><?php endif; ?>
        </div>
    <?php else: ?>
        <div class="herd-card-grid">
            <?php foreach ($displayedSows as $idx => $sow): $sid = (string) $sow['id']; ?>
                <article class="card herd-card" data-reveal style="--reveal-delay: <?= ($idx % 3) * 65 ?>ms;">
                    <div class="herd-card-media">
                        <?php if (!empty($sow['photo_url'])): ?>
                            <img src="<?= e($sow['photo_url']) ?>" alt="<?= e($sow['name'] ?? 'Sow') ?>">
                        <?php else: ?>
                            <span class="animal-avatar large" style="width:72px;height:72px;font-size:1.85rem;"><?= e(strtoupper(mb_substr((string) ($sow['name'] ?? 'S'), 0, 1))) ?></span>
                        <?php endif; ?>

                        <span class="status status-<?= e((string) ($sow['status'] ?? 'healthy')) ?>" style="position:absolute;top:12px;right:12px;box-shadow:0 2px 8px rgba(0,0,0,0.14);">
                            <?= e(ucfirst((string) ($sow['status'] ?? 'active'))) ?>
                        </span>

                        <form id="dash-photo-form-<?= e($sid) ?>" method="post" enctype="multipart/form-data" style="position:absolute;bottom:12px;right:12px;margin:0;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="upload_sow_photo">
                            <input type="hidden" name="sow_id" value="<?= e($sid) ?>">
                            <input id="dash-photo-input-<?= e($sid) ?>" class="dash-auto-photo-input" data-form-id="dash-photo-form-<?= e($sid) ?>" type="file" name="sow_photo" accept="image/jpeg,image/png,image/webp" required style="display:none;">
                            <label for="dash-photo-input-<?= e($sid) ?>" class="herd-photo-btn">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                                <span><?= !empty($sow['photo_url']) ? 'Change photo' : 'Upload photo' ?></span>
                            </label>
                        </form>
                    </div>

                    <div style="padding:1.1rem 1.15rem;display:flex;flex-direction:column;gap:0.8rem;">
                        <div>
                            <strong style="display:block;font-size:1.08rem;margin-bottom:0.15rem;"><?= e($sow['name'] ?? 'Unnamed Sow') ?></strong>
                            <small style="display:block;opacity:0.78;font-size:0.86rem;">Tag <?= e($sow['tag_number'] ?? '—') ?></small>
                        </div>

                        <div class="herd-card-footer">
                            <a class="button button-secondary" style="flex:1;padding:0.42rem 0.75rem;font-size:0.84rem;" href="<?= e(url('/sows/view.php?id=' . rawurlencode($sid))) ?>">View details</a>

                            <div style="display:flex;gap:0.4rem;align-items:center;flex-shrink:0;">
                                <?php if ($herdView === 'archived'): ?>
                                    <form method="post" style="margin:0;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="restore_sow">
                                        <input type="hidden" name="sow_id" value="<?= e($sid) ?>">
                                        <button type="submit" class="button button-secondary" style="padding:0.42rem 0.75rem;font-size:0.84rem;">Restore</button>
                                    </form>
                                <?php endif; ?>

                                <form method="post" style="margin:0;" onsubmit="return confirm('Permanently delete <?= e(addslashes((string) ($sow['name'] ?? 'this sow'))) ?> and all linked records? This cannot be undone.');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete_sow">
                                    <input type="hidden" name="sow_id" value="<?= e($sid) ?>">
                                    <button type="submit" class="button button-danger" title="Delete permanently" aria-label="Delete permanently" style="min-width:40px;padding:0.42rem 0.65rem;font-size:0.9rem;">🗑</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.dash-auto-photo-input').forEach(function (input) {
        input.addEventListener('change', function () {
            if (!input.files || !input.files[0]) return;
            const formId = input.getAttribute('data-form-id');
            const form = formId ? document.getElementById(formId) : null;
            if (form) {
                const labelText = form.querySelector('label span');
                if (labelText) labelText.textContent = 'Uploading...';
                form.submit();
            }
        });
    });

    const revealEls = document.querySelectorAll('[data-reveal]');
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                } else {
                    entry.target.classList.remove('is-visible');
                }
            });
        }, {
            threshold: 0.08,
            rootMargin: '0px 0px -30px 0px'
        });

        revealEls.forEach(function (el) {
            observer.observe(el);
        });
    } else {
        revealEls.forEach(function (el) {
            el.classList.add('is-visible');
        });
    }
});
</script>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>