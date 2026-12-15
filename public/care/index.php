<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_auth();

$userId = auth_user_id();
$token = access_token();
$today = manila_today();
$view = (string) ($_GET['view'] ?? 'all');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $activityId = trim((string) ($_POST['activity_id'] ?? ''));

    if ($activityId !== '' && $action === 'toggle_complete') {
        try {
            $markDone = ($_POST['mark_done'] ?? '1') === '1';
            $supabase->update('care_activities', [
                'id' => 'eq.' . $activityId,
                'owner_id' => 'eq.' . $userId,
            ], [
                'completed_at' => $markDone ? gmdate('c') : null,
            ], $token);

            flash('success', $markDone ? 'Care activity marked as completed.' : 'Care activity reopened.');
            redirect('/care/index.php?view=' . rawurlencode($view));
        } catch (Throwable $e) {
            error_log('Care toggle complete failed: ' . $e->getMessage());
            flash('error', friendly_data_error($e, 'Could not update care activity.'));
            redirect('/care/index.php?view=' . rawurlencode($view));
        }
    }

    if ($activityId !== '' && $action === 'delete_activity') {
        try {
            $supabase->delete('care_activities', [
                'id' => 'eq.' . $activityId,
                'owner_id' => 'eq.' . $userId,
            ], $token);

            flash('success', 'Care activity deleted.');
            redirect('/care/index.php?view=' . rawurlencode($view));
        } catch (Throwable $e) {
            error_log('Care delete activity failed: ' . $e->getMessage());
            flash('error', friendly_data_error($e, 'Could not delete care activity.'));
            redirect('/care/index.php?view=' . rawurlencode($view));
        }
    }
}

$sows = [];
$careRows = [];

try {
    $sowsRaw = $supabase->select('sows', [
        'select' => 'id,name,tag_number,status,photo_url,archived_at',
        'owner_id' => 'eq.' . $userId,
        'order' => 'name.asc',
    ], $token);
    $sows = is_array($sowsRaw) ? $sowsRaw : [];
} catch (Throwable $e) {
    error_log('Care index sows fetch failed: ' . $e->getMessage());
}

$sowMap = [];
foreach ($sows as $s) {
    if (!empty($s['id'])) {
        $sowMap[$s['id']] = $s;
    }
}

try {
    $careRaw = $supabase->select('care_activities', [
        'select' => 'id,sow_id,activity_type,scheduled_date,completed_at,notes',
        'owner_id' => 'eq.' . $userId,
        'order' => 'scheduled_date.asc',
    ], $token);

    if (is_array($careRaw)) {
        foreach ($careRaw as $row) {
            $sid = $row['sow_id'] ?? '';
            if ($sid !== '' && isset($sowMap[$sid])) {
                $row['sow'] = $sowMap[$sid];
                $careRows[] = $row;
            }
        }
    }
} catch (Throwable $e) {
    error_log('Care index activities fetch failed: ' . $e->getMessage());
}

$upcomingCount = 0;
$overdueCount = 0;
$completedCount = 0;
foreach ($careRows as $c) {
    if (!empty($c['completed_at'])) {
        $completedCount++;
    } elseif (($c['scheduled_date'] ?? '') < $today) {
        $overdueCount++;
    } else {
        $upcomingCount++;
    }
}

$activityMeta = [
    'vaccination'  => ['label' => 'Vaccination',  'accent' => '#2f7a50'],
    'vitamins'     => ['label' => 'Vitamins',     'accent' => '#d97706'],
    'deworming'    => ['label' => 'Deworming',    'accent' => '#16a34a'],
    'health_check' => ['label' => 'Health check', 'accent' => '#0ea5e9'],
    'other'        => ['label' => 'Other care',   'accent' => '#e11d48'],
];

$pageTitle = 'Care activities';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<style>
@keyframes careCardRise {
    0% {
        opacity: 0;
        transform: translateY(18px) scale(0.985);
    }
    100% {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

.care-page-shell {
    position: relative;
    animation: careCardRise 0.5s cubic-bezier(0.22, 1, 0.36, 1) both;
}
.care-page-shell::before {
    content: "";
    position: fixed;
    inset: -18% -10% auto auto;
    width: 500px;
    height: 500px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(47, 122, 80, 0.14), transparent 70%);
    pointer-events: none;
    z-index: 0;
}
.care-page-inner {
    position: relative;
    z-index: 1;
}

.stats-grid .stat-card.card[data-href] {
    cursor: pointer;
    transition: transform 0.22s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.22s ease, border-color 0.22s ease;
}
.stats-grid .stat-card.card[data-href]:hover {
    transform: translateY(-3px);
    border-color: rgba(47, 122, 80, 0.55);
    box-shadow: 0 14px 28px rgba(0, 0, 0, 0.14);
}
.stats-grid .stat-card.card[data-href]:focus-visible {
    outline: 2px solid #2f7a50;
    outline-offset: 2px;
}
.stat-redirect-hint {
    display: inline-block;
    margin-top: 0.2rem;
    font-size: 0.72rem;
    font-weight: 700;
    color: #2f7a50;
}
html[data-theme="dark"] .stat-redirect-hint {
    color: #7ee0a6;
}

.care-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    flex-wrap: wrap;
    margin-bottom: 1.35rem;
    padding: 0.75rem 0.9rem;
    border-radius: 18px;
    border: 1px solid rgba(120, 165, 140, 0.22);
    background: rgba(255, 255, 255, 0.84);
    backdrop-filter: blur(12px);
}
html[data-theme="dark"] .care-toolbar {
    background: rgba(16, 29, 23, 0.78);
}
.care-search {
    flex: 1 1 230px;
    min-height: 40px;
    padding: 0.45rem 0.9rem;
    border-radius: 12px;
    border: 1px solid var(--line);
    background: var(--paper);
    color: var(--ink);
    font-size: 0.86rem;
    transition: border-color 0.2s ease, box-shadow 0.2s ease;
}
.care-search:focus {
    outline: none;
    border-color: #2f7a50;
    box-shadow: 0 0 0 3px rgba(47, 122, 80, 0.18);
}
.care-pills {
    display: flex;
    gap: 0.38rem;
    flex-wrap: wrap;
}
.care-pill {
    min-height: 36px;
    padding: 0.32rem 0.85rem;
    border-radius: 999px;
    border: 1px solid var(--line);
    background: var(--paper);
    color: var(--ink);
    font-size: 0.8rem;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.18s cubic-bezier(0.22, 1, 0.36, 1);
}
.care-pill:hover {
    border-color: rgba(47, 122, 80, 0.55);
    transform: translateY(-1px);
}
.care-pill.is-active {
    background: #2f7a50;
    border-color: #2f7a50;
    color: #ffffff;
    box-shadow: 0 4px 12px rgba(47, 122, 80, 0.28);
}

.care-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(330px, 1fr));
    gap: 1.25rem;
}
.care-card {
    border-radius: 22px;
    border: 1px solid rgba(120, 165, 140, 0.25);
    background: rgba(255, 255, 255, 0.9);
    backdrop-filter: blur(12px);
    overflow: hidden;
    display: flex;
    flex-direction: column;
    animation: careCardRise 0.48s cubic-bezier(0.22, 1, 0.36, 1) both;
    transition: transform 0.26s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.26s ease, border-color 0.26s ease;
}
html[data-theme="dark"] .care-card {
    background: rgba(16, 29, 23, 0.84);
}
.care-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 18px 36px rgba(0, 0, 0, 0.2);
    border-color: rgba(47, 122, 80, 0.55);
}
.care-card.is-overdue {
    border-left: 4px solid #ef4444;
}
.care-card.is-completed {
    opacity: 0.84;
}

.care-sow-hero {
    position: relative;
    height: 175px;
    background: linear-gradient(135deg, #1d4e34 0%, #0e2418 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}
.care-sow-hero img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform 0.45s cubic-bezier(0.22, 1, 0.36, 1);
}
.care-card:hover .care-sow-hero img {
    transform: scale(1.05);
}
.care-hero-scrim {
    position: absolute;
    inset: 0;
    background: linear-gradient(180deg, rgba(8, 18, 13, 0.08) 0%, rgba(8, 18, 13, 0.62) 100%);
    pointer-events: none;
}
.care-sow-fallback-letter {
    width: 72px;
    height: 72px;
    border-radius: 20px;
    background: rgba(255, 255, 255, 0.14);
    border: 1px solid rgba(255, 255, 255, 0.25);
    color: #ffffff;
    display: grid;
    place-items: center;
    font-size: 1.9rem;
    font-weight: 800;
    z-index: 1;
}
.care-status-overlay {
    position: absolute;
    top: 12px;
    right: 12px;
    z-index: 2;
    padding: 0.28rem 0.72rem;
    border-radius: 999px;
    font-size: 0.74rem;
    font-weight: 800;
    backdrop-filter: blur(8px);
}
.care-status-overlay.upcoming {
    background: rgba(245, 158, 11, 0.24);
    color: #fde68a;
    border: 1px solid rgba(253, 230, 138, 0.35);
}
.care-status-overlay.overdue {
    background: rgba(239, 68, 68, 0.26);
    color: #fecaca;
    border: 1px solid rgba(254, 202, 202, 0.35);
}
.care-status-overlay.completed {
    background: rgba(34, 197, 94, 0.24);
    color: #bbf7d0;
    border: 1px solid rgba(187, 247, 208, 0.35);
}

.care-card-body {
    padding: 1.15rem 1.25rem 1.2rem;
    display: flex;
    flex-direction: column;
    gap: 0.55rem;
    flex: 1;
}
.care-main-title-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
}
.care-main-title {
    margin: 0;
    font-size: 1.32rem;
    font-weight: 800;
    line-height: 1.2;
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
}
.care-type-dot {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    flex-shrink: 0;
}
.care-subtopic-sow {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    font-size: 1.02rem;
    font-weight: 700;
    color: var(--ink);
    text-decoration: none;
    line-height: 1.3;
}
.care-subtopic-sow:hover {
    text-decoration: underline;
    color: #52b07b;
}
.care-subtopic-tag {
    font-size: 0.88rem;
    font-weight: 600;
    color: var(--muted);
}
.care-meta-date {
    margin: 0.1rem 0 0;
    font-size: 0.84rem;
    color: var(--muted);
}
.care-notes-box {
    margin: 0.35rem 0 0;
    padding: 0.65rem 0.8rem;
    border-radius: 12px;
    background: var(--cream);
    border: 1px solid var(--line);
    font-size: 0.82rem;
    color: var(--muted);
    line-height: 1.42;
}
html[data-theme="dark"] .care-notes-box {
    background: rgba(11, 20, 16, 0.75);
}
.care-card-actions {
    margin-top: auto;
    padding-top: 0.85rem;
    margin-top: 0.65rem;
    border-top: 1px solid var(--line);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    flex-wrap: wrap;
}
.care-filter-empty {
    padding: 2rem 1.25rem;
    text-align: center;
    border-radius: 18px;
    border: 1px dashed var(--line);
    color: var(--muted);
    margin-top: 0.6rem;
}
</style>

<div class="care-page-shell">
    <div class="care-page-inner">
        <div class="dashboard-heading">
            <div>
                <span class="eyebrow">Herd Health &amp; Routine</span>
                <h1>Care activities</h1>
                <p>Track vaccinations, deworming, checkups, and daily care across your sows.</p>
            </div>
            <div class="button-row">
                <a class="button" href="<?= e(url('/care/create.php')) ?>">+ Schedule care</a>
            </div>
        </div>

        <section class="stats-grid" style="margin-bottom:1.35rem;" aria-label="Care summary">
            <article class="stat-card card" data-href="<?= e(url('/care/index.php?view=upcoming')) ?>" role="link" tabindex="0">
                <span class="stat-icon earth"><?= nav_icon('care') ?></span>
                <div>
                    <small>Upcoming</small>
                    <strong><?= $upcomingCount ?></strong>
                    <span>Scheduled care</span>
                    <span class="stat-redirect-hint">Filter upcoming &rarr;</span>
                </div>
            </article>
            <article class="stat-card card <?= $overdueCount ? 'needs-attention' : '' ?>" data-href="<?= e(url('/care/index.php?view=overdue')) ?>" role="link" tabindex="0">
                <span class="stat-icon amber"><?= nav_icon('care') ?></span>
                <div>
                    <small>Overdue</small>
                    <strong><?= $overdueCount ?></strong>
                    <span><?= $overdueCount ? 'Needs attention' : 'All caught up' ?></span>
                    <span class="stat-redirect-hint">Filter overdue &rarr;</span>
                </div>
            </article>
            <article class="stat-card card" data-href="<?= e(url('/care/index.php?view=completed')) ?>" role="link" tabindex="0">
                <span class="stat-icon light"><?= nav_icon('calendar') ?></span>
                <div>
                    <small>Completed</small>
                    <strong><?= $completedCount ?></strong>
                    <span>Finished records</span>
                    <span class="stat-redirect-hint">Filter completed &rarr;</span>
                </div>
            </article>
        </section>

        <div class="care-toolbar">
            <input type="search" id="careSearch" class="care-search" placeholder="Search sow name, tag number, or activity type..." aria-label="Search care activities">
            <div class="care-pills" role="group" aria-label="Filter care activities">
                <button type="button" class="care-pill <?= $view === 'all' ? 'is-active' : '' ?>" data-care-filter="all">All (<?= count($careRows) ?>)</button>
                <button type="button" class="care-pill <?= $view === 'upcoming' ? 'is-active' : '' ?>" data-care-filter="upcoming">Upcoming (<?= $upcomingCount ?>)</button>
                <button type="button" class="care-pill <?= $view === 'overdue' ? 'is-active' : '' ?>" data-care-filter="overdue">Overdue (<?= $overdueCount ?>)</button>
                <button type="button" class="care-pill <?= $view === 'completed' ? 'is-active' : '' ?>" data-care-filter="completed">Completed (<?= $completedCount ?>)</button>
            </div>
        </div>

        <?php if (!$careRows): ?>
            <section class="card" style="padding:2.6rem 1.5rem;text-align:center;border-radius:20px;">
                <h2 style="margin:0 0 0.4rem;">No care activities scheduled yet</h2>
                <p style="color:var(--muted);margin-bottom:1.15rem;">Schedule vaccinations, iron shots, or health checkups for your sows.</p>
                <a class="button" href="<?= e(url('/care/create.php')) ?>">+ Schedule care activity</a>
            </section>
        <?php else: ?>
            <section class="care-grid" id="careGrid">
                <?php foreach ($careRows as $idx => $act):
                    $sow = $act['sow'];
                    $sowName = (string) ($sow['name'] ?? 'Sow');
                    $sowTag = (string) ($sow['tag_number'] ?? '');
                    $sowPhoto = (string) ($sow['photo_url'] ?? '');

                    $isDone = !empty($act['completed_at']);
                    $isOverdue = !$isDone && (($act['scheduled_date'] ?? '') < $today);
                    $statusKey = $isDone ? 'completed' : ($isOverdue ? 'overdue' : 'upcoming');
                    $statusLabel = $isDone ? 'Completed' : ($isOverdue ? 'Overdue' : 'Upcoming');

                    $rawType = strtolower((string) ($act['activity_type'] ?? 'other'));
                    $typeLabel = $activityMeta[$rawType]['label'] ?? ucwords(str_replace('_', ' ', $rawType));
                    $typeAccent = $activityMeta[$rawType]['accent'] ?? '#2f7a50';
                    $searchHay = strtolower($sowName . ' ' . $sowTag . ' ' . $typeLabel . ' ' . ($act['notes'] ?? ''));
                ?>
                    <article class="care-card is-<?= $statusKey ?>"
                             data-care-card
                             data-status="<?= $statusKey ?>"
                             data-search="<?= e($searchHay) ?>"
                             style="animation-delay:<?= min($idx * 45, 270) ?>ms;">

                        <a href="<?= e(url('/sows/view.php?id=' . rawurlencode((string) $sow['id']))) ?>" class="care-sow-hero">
                            <?php if ($sowPhoto !== ''): ?>
                                <img src="<?= e($sowPhoto) ?>" alt="<?= e($sowName) ?>">
                            <?php else: ?>
                                <span class="care-sow-fallback-letter"><?= e(strtoupper(mb_substr($sowName, 0, 1))) ?></span>
                            <?php endif; ?>
                            <span class="care-hero-scrim"></span>
                            <span class="care-status-overlay <?= $statusKey ?>"><?= $statusLabel ?></span>
                        </a>

                        <div class="care-card-body">
                            <div class="care-main-title-row">
                                <h2 class="care-main-title">
                                    <span class="care-type-dot" style="background:<?= e($typeAccent) ?>;"></span>
                                    <span><?= e($typeLabel) ?></span>
                                </h2>
                                <a href="<?= e(url('/care/create.php?sow_id=' . rawurlencode((string) $sow['id']))) ?>" class="text-link" style="font-size:0.78rem;font-weight:700;white-space:nowrap;">
                                    + Schedule
                                </a>
                            </div>

                            <a href="<?= e(url('/sows/view.php?id=' . rawurlencode((string) $sow['id']))) ?>" class="care-subtopic-sow">
                                <span><?= e($sowName) ?></span>
                                <span class="care-subtopic-tag">· Tag <?= e($sowTag !== '' ? $sowTag : '—') ?></span>
                            </a>

                            <p class="care-meta-date">
                                Scheduled for <strong><?= e(format_date((string) $act['scheduled_date'], 'M j, Y')) ?></strong>
                            </p>

                            <?php if (!empty($act['notes'])): ?>
                                <p class="care-notes-box"><?= e((string) $act['notes']) ?></p>
                            <?php endif; ?>

                            <div class="care-card-actions">
                                <form method="post" style="margin:0;" data-no-loading="true">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle_complete">
                                    <input type="hidden" name="activity_id" value="<?= e((string) $act['id']) ?>">
                                    <input type="hidden" name="mark_done" value="<?= $isDone ? '0' : '1' ?>">
                                    <button type="submit" class="button <?= $isDone ? 'button-secondary' : '' ?>" style="padding:0.35rem 0.76rem;font-size:0.8rem;">
                                        <?= $isDone ? '↺ Reopen' : '✓ Mark complete' ?>
                                    </button>
                                </form>

                                <div style="display:flex;gap:0.4rem;align-items:center;">
                                    <a href="<?= e(url('/care/edit.php?id=' . rawurlencode((string) $act['id']))) ?>" class="button button-secondary" style="padding:0.35rem 0.76rem;font-size:0.8rem;">Edit</a>
                                    <form method="post" style="margin:0;" data-no-loading="true" onsubmit="return confirm('Delete this care activity?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_activity">
                                        <input type="hidden" name="activity_id" value="<?= e((string) $act['id']) ?>">
                                        <button type="submit" class="button button-danger" style="padding:0.35rem 0.72rem;font-size:0.8rem;">Delete</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </section>

            <div id="careFilterEmpty" class="care-filter-empty" style="display:none;">
                No care activities match your current filter or search.
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.stats-grid .stat-card.card[data-href]').forEach(function (card) {
        function go() {
            const href = card.getAttribute('data-href');
            if (href) window.location.href = href;
        }
        card.addEventListener('click', function (e) {
            if (e.target.closest('a, button, input, select, textarea, form')) return;
            go();
        });
        card.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                go();
            }
        });
    });

    const searchInput = document.getElementById('careSearch');
    const cards = Array.from(document.querySelectorAll('[data-care-card]'));
    const emptyState = document.getElementById('careFilterEmpty');
    let activeFilter = <?= json_encode(in_array($view, ['all', 'upcoming', 'overdue', 'completed'], true) ? $view : 'all') ?>;

    function applyFilter() {
        const q = (searchInput?.value || '').trim().toLowerCase();
        let visible = 0;
        cards.forEach(card => {
            const st = card.getAttribute('data-status') || '';
            const hay = card.getAttribute('data-search') || '';
            const matchTab = activeFilter === 'all' || st === activeFilter;
            const matchText = q === '' || hay.includes(q);
            const show = matchTab && matchText;
            card.style.display = show ? '' : 'none';
            if (show) visible++;
        });
        if (emptyState) {
            emptyState.style.display = visible === 0 ? '' : 'none';
        }
    }

    searchInput?.addEventListener('input', applyFilter);
    document.querySelectorAll('[data-care-filter]').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('[data-care-filter]').forEach(x => x.classList.remove('is-active'));
            btn.classList.add('is-active');
            activeFilter = btn.getAttribute('data-care-filter') || 'all';
            applyFilter();
        });
    });

    applyFilter();
});
</script>

<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>