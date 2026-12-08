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
            flash('error', 'Could not update care activity: ' . $e->getMessage());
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

$pageTitle = 'Care activities';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<style>
[data-reveal] {
    opacity: 0;
    transform: translateY(16px) scale(0.988);
    transition: opacity 0.5s cubic-bezier(0.22, 1, 0.36, 1), transform 0.5s cubic-bezier(0.22, 1, 0.36, 1);
    transition-delay: var(--reveal-delay, 0ms);
}
[data-reveal].is-visible {
    opacity: 1;
    transform: translateY(0) scale(1);
}

.care-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    flex-wrap: wrap;
    margin-bottom: 1.25rem;
}
.care-search {
    flex: 1;
    min-width: 220px;
    min-height: 42px;
    padding: 0.5rem 0.95rem;
    border-radius: 12px;
    border: 1px solid var(--line);
    background: var(--paper);
    color: var(--ink);
}
.care-pills {
    display: flex;
    gap: 0.4rem;
    flex-wrap: wrap;
}
.care-pill {
    min-height: 38px;
    padding: 0.35rem 0.85rem;
    border-radius: 999px;
    border: 1px solid var(--line);
    background: var(--paper);
    color: var(--ink);
    font-size: 0.82rem;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.16s ease;
}
.care-pill.is-active,
.care-pill:hover {
    background: var(--forest-800);
    border-color: var(--forest-800);
    color: #ffffff;
}
html[data-theme="dark"] .care-pill.is-active,
html[data-theme="dark"] .care-pill:hover {
    background: #2f7a50;
    border-color: #2f7a50;
}

.care-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 1.1rem;
}
.care-card {
    padding: 1.15rem 1.25rem;
    border-radius: 16px;
    border: 1px solid var(--line);
    display: flex;
    flex-direction: column;
    gap: 0.85rem;
    transition: transform 0.24s ease, box-shadow 0.24s ease, border-color 0.24s ease;
}
.care-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 12px 26px rgba(0, 0, 0, 0.12);
    border-color: rgba(47, 122, 80, 0.45);
}
.care-card.is-overdue {
    border-left: 4px solid #dc2626;
}
.care-card.is-completed {
    opacity: 0.82;
}
.care-card-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
}
.care-sow-box {
    display: flex;
    align-items: center;
    gap: 0.72rem;
    min-width: 0;
}
.care-avatar {
    width: 48px;
    height: 48px;
    border-radius: 13px;
    object-fit: cover;
    flex-shrink: 0;
    border: 2px solid var(--line);
    background: linear-gradient(135deg, #214e34, #367852);
    color: #ffffff;
    display: grid;
    place-items: center;
    font-weight: 800;
    font-size: 1.1rem;
}
.care-status-pill {
    padding: 0.25rem 0.65rem;
    border-radius: 999px;
    font-size: 0.74rem;
    font-weight: 800;
    white-space: nowrap;
}
.care-status-pill.overdue {
    background: rgba(220, 38, 38, 0.14);
    color: #dc2626;
}
html[data-theme="dark"] .care-status-pill.overdue {
    color: #f87171;
}
.care-status-pill.upcoming {
    background: rgba(234, 179, 8, 0.16);
    color: #b45309;
}
html[data-theme="dark"] .care-status-pill.upcoming {
    color: #facc15;
}
.care-status-pill.completed {
    background: rgba(34, 197, 94, 0.14);
    color: #166534;
}
html[data-theme="dark"] .care-status-pill.completed {
    color: #4ade80;
}

.care-task-banner {
    padding: 0.72rem 0.85rem;
    border-radius: 12px;
    background: var(--cream);
    border: 1px solid var(--line);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
}
html[data-theme="dark"] .care-task-banner {
    background: #121e18;
}
.care-card-actions {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    padding-top: 0.75rem;
    border-top: 1px solid var(--line);
}
</style>

<div class="dashboard-heading" data-reveal>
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
    <article class="stat-card card" data-reveal style="--reveal-delay:0ms;">
        <span class="stat-icon earth"><?= nav_icon('care') ?></span>
        <div><small>Upcoming</small><strong><?= $upcomingCount ?></strong><span>Scheduled care</span></div>
    </article>
    <article class="stat-card card <?= $overdueCount ? 'needs-attention' : '' ?>" data-reveal style="--reveal-delay:60ms;">
        <span class="stat-icon amber"><?= nav_icon('care') ?></span>
        <div><small>Overdue</small><strong><?= $overdueCount ?></strong><span><?= $overdueCount ? 'Needs attention' : 'All caught up' ?></span></div>
    </article>
    <article class="stat-card card" data-reveal style="--reveal-delay:120ms;">
        <span class="stat-icon light"><?= nav_icon('calendar') ?></span>
        <div><small>Completed</small><strong><?= $completedCount ?></strong><span>Finished records</span></div>
    </article>
</section>

<div class="care-toolbar" data-reveal>
    <input type="search" id="careSearch" class="care-search" placeholder="Search sow name, tag number, or activity type..." aria-label="Search care activities">
    <div class="care-pills" role="group" aria-label="Filter care activities">
        <button type="button" class="care-pill <?= $view === 'all' ? 'is-active' : '' ?>" data-care-filter="all">All (<?= count($careRows) ?>)</button>
        <button type="button" class="care-pill <?= $view === 'upcoming' ? 'is-active' : '' ?>" data-care-filter="upcoming">Upcoming (<?= $upcomingCount ?>)</button>
        <button type="button" class="care-pill <?= $view === 'overdue' ? 'is-active' : '' ?>" data-care-filter="overdue">Overdue (<?= $overdueCount ?>)</button>
        <button type="button" class="care-pill <?= $view === 'completed' ? 'is-active' : '' ?>" data-care-filter="completed">Completed (<?= $completedCount ?>)</button>
    </div>
</div>

<?php if (!$careRows): ?>
    <section class="card" style="padding:2.5rem 1.5rem;text-align:center;" data-reveal>
        <h2 style="margin:0 0 0.4rem;">No care activities scheduled yet</h2>
        <p style="color:var(--muted);margin-bottom:1.1rem;">Schedule vaccinations, iron shots, or health checkups for your sows.</p>
        <a class="button" href="<?= e(url('/care/create.php')) ?>">+ Schedule care activity</a>
    </section>
<?php else: ?>
    <section class="care-grid" id="careGrid">
        <?php foreach ($careRows as $idx => $act):
            $sow = $act['sow'];
            $isDone = !empty($act['completed_at']);
            $isOverdue = !$isDone && (($act['scheduled_date'] ?? '') < $today);
            $statusKey = $isDone ? 'completed' : ($isOverdue ? 'overdue' : 'upcoming');
            $statusLabel = $isDone ? 'Completed' : ($isOverdue ? 'Overdue' : 'Upcoming');
            $typeLabel = ucwords(str_replace('_', ' ', (string) ($act['activity_type'] ?? 'Care')));
            $searchHay = strtolower(($sow['name'] ?? '') . ' ' . ($sow['tag_number'] ?? '') . ' ' . $typeLabel . ' ' . ($act['notes'] ?? ''));
        ?>
            <article class="card care-card is-<?= $statusKey ?>" data-reveal data-status="<?= $statusKey ?>" data-search="<?= e($searchHay) ?>" style="--reveal-delay:<?= ($idx % 3) * 55 ?>ms;">
                <div class="care-card-head">
                    <a href="<?= e(url('/sows/view.php?id=' . rawurlencode((string) $sow['id']))) ?>" class="care-sow-box" style="text-decoration:none;color:inherit;">
                        <?php if (!empty($sow['photo_url'])): ?>
                            <img src="<?= e($sow['photo_url']) ?>" alt="<?= e($sow['name'] ?? 'Sow') ?>" class="care-avatar">
                        <?php else: ?>
                            <span class="care-avatar"><?= e(strtoupper(mb_substr((string) ($sow['name'] ?? 'S'), 0, 1))) ?></span>
                        <?php endif; ?>
                        <div style="min-width:0;">
                            <strong style="display:block;font-size:1.02rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= e($sow['name'] ?? 'Sow') ?></strong>
                            <small style="color:var(--muted);">Tag <?= e($sow['tag_number'] ?? '—') ?></small>
                        </div>
                    </a>
                    <span class="care-status-pill <?= $statusKey ?>"><?= $statusLabel ?></span>
                </div>

                <div class="care-task-banner">
                    <div>
                        <strong style="display:block;font-size:0.95rem;"><?= e($typeLabel) ?></strong>
                        <small style="color:var(--muted);">Scheduled <?= e(format_date((string) $act['scheduled_date'], 'M j, Y')) ?></small>
                    </div>
                </div>

                <?php if (!empty($act['notes'])): ?>
                    <p style="margin:0;font-size:0.84rem;color:var(--muted);line-height:1.45;">
                        📝 <?= e((string) $act['notes']) ?>
                    </p>
                <?php endif; ?>

                <div class="care-card-actions">
                    <form method="post" style="margin:0;" data-no-loading="true">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="toggle_complete">
                        <input type="hidden" name="activity_id" value="<?= e((string) $act['id']) ?>">
                        <input type="hidden" name="mark_done" value="<?= $isDone ? '0' : '1' ?>">
                        <button type="submit" class="button <?= $isDone ? 'button-secondary' : '' ?>" style="padding:0.36rem 0.78rem;font-size:0.8rem;">
                            <?= $isDone ? '↺ Reopen' : '✓ Mark complete' ?>
                        </button>
                    </form>

                    <a href="<?= e(url('/care/edit.php?id=' . rawurlencode((string) $act['id']))) ?>" class="button button-secondary" style="padding:0.36rem 0.78rem;font-size:0.8rem;">Edit</a>
                </div>
            </article>
        <?php endforeach; ?>
    </section>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('careSearch');
    const cards = Array.from(document.querySelectorAll('#careGrid .care-card'));
    let activeFilter = <?= json_encode(in_array($view, ['all', 'upcoming', 'overdue', 'completed'], true) ? $view : 'all') ?>;

    function applyFilter() {
        const q = (searchInput?.value || '').trim().toLowerCase();
        cards.forEach(card => {
            const st = card.getAttribute('data-status') || '';
            const hay = card.getAttribute('data-search') || '';
            const matchTab = activeFilter === 'all' || st === activeFilter;
            const matchText = q === '' || hay.includes(q);
            card.style.display = (matchTab && matchText) ? '' : 'none';
        });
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

    const revealEls = document.querySelectorAll('[data-reveal]');
    if ('IntersectionObserver' in window) {
        const obs = new IntersectionObserver(entries => {
            entries.forEach(e => e.target.classList.toggle('is-visible', e.isIntersecting));
        }, { threshold: 0.08 });
        revealEls.forEach(el => obs.observe(el));
    } else {
        revealEls.forEach(el => el.classList.add('is-visible'));
    }
});
</script>

<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>