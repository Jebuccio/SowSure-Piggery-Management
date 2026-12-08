<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_auth();

$userId = auth_user_id();
$token = access_token();
$today = manila_today();
$todayDate = new DateTimeImmutable($today);

$sows = [];
$breedingRows = [];

try {
    $sowsRaw = $supabase->select('sows', [
        'select' => 'id,name,tag_number,status,photo_url,archived_at',
        'owner_id' => 'eq.' . $userId,
        'order' => 'name.asc',
    ], $token);
    $sows = is_array($sowsRaw) ? $sowsRaw : [];
} catch (Throwable $e) {
    error_log('Breeding index sows fetch failed: ' . $e->getMessage());
}

$sowMap = [];
foreach ($sows as $s) {
    if (!empty($s['id'])) {
        $sowMap[$s['id']] = $s;
    }
}

try {
    $breedingRaw = $supabase->select('breeding_records', [
        'select' => 'id,sow_id,breeding_date,expected_farrowing_date,notes,created_at',
        'owner_id' => 'eq.' . $userId,
        'order' => 'expected_farrowing_date.asc',
    ], $token);

    if (is_array($breedingRaw)) {
        foreach ($breedingRaw as $row) {
            $sid = $row['sow_id'] ?? '';
            if ($sid !== '' && isset($sowMap[$sid])) {
                $row['sow'] = $sowMap[$sid];
                $breedingRows[] = $row;
            }
        }
    }
} catch (Throwable $e) {
    error_log('Breeding index records fetch failed: ' . $e->getMessage());
}

$dueSoonCount = 0;
$activeGestationCount = 0;
foreach ($breedingRows as $r) {
    $farrowDate = new DateTimeImmutable((string) $r['expected_farrowing_date']);
    $daysLeft = (int) $todayDate->diff($farrowDate)->format('%r%a');
    if ($daysLeft >= 0) {
        $activeGestationCount++;
        if ($daysLeft <= 14) {
            $dueSoonCount++;
        }
    }
}

$pageTitle = 'Breeding records';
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

.br-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    flex-wrap: wrap;
    margin-bottom: 1.25rem;
}
.br-search {
    flex: 1;
    min-width: 220px;
    min-height: 42px;
    padding: 0.5rem 0.95rem;
    border-radius: 12px;
    border: 1px solid var(--line);
    background: var(--paper);
    color: var(--ink);
}
.br-pills {
    display: flex;
    gap: 0.4rem;
    flex-wrap: wrap;
}
.br-pill {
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
.br-pill.is-active,
.br-pill:hover {
    background: var(--forest-800);
    border-color: var(--forest-800);
    color: #ffffff;
}
html[data-theme="dark"] .br-pill.is-active,
html[data-theme="dark"] .br-pill:hover {
    background: #2f7a50;
    border-color: #2f7a50;
}

.br-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(330px, 1fr));
    gap: 1.15rem;
}
.br-card {
    padding: 1.2rem 1.3rem;
    border-radius: 16px;
    border: 1px solid var(--line);
    display: flex;
    flex-direction: column;
    gap: 0.95rem;
    transition: transform 0.24s ease, box-shadow 0.24s ease, border-color 0.24s ease;
}
.br-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 12px 28px rgba(0, 0, 0, 0.12);
    border-color: rgba(47, 122, 80, 0.45);
}
.br-card-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
}
.br-sow-identity {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    min-width: 0;
}
.br-avatar {
    width: 52px;
    height: 52px;
    border-radius: 14px;
    object-fit: cover;
    flex-shrink: 0;
    border: 2px solid var(--line);
    background: linear-gradient(135deg, #214e34, #367852);
    color: #ffffff;
    display: grid;
    place-items: center;
    font-weight: 800;
    font-size: 1.15rem;
}
.br-countdown-badge {
    padding: 0.28rem 0.68rem;
    border-radius: 999px;
    font-size: 0.75rem;
    font-weight: 800;
    white-space: nowrap;
}
.br-countdown-badge.is-soon {
    background: rgba(234, 179, 8, 0.18);
    color: #b45309;
}
html[data-theme="dark"] .br-countdown-badge.is-soon {
    color: #facc15;
}
.br-countdown-badge.is-normal {
    background: rgba(34, 197, 94, 0.14);
    color: #166534;
}
html[data-theme="dark"] .br-countdown-badge.is-normal {
    color: #4ade80;
}
.br-countdown-badge.is-past {
    background: rgba(148, 163, 184, 0.18);
    color: var(--muted);
}

.br-dates-box {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.65rem;
    padding: 0.75rem 0.85rem;
    border-radius: 12px;
    background: var(--cream);
    border: 1px solid var(--line);
}
html[data-theme="dark"] .br-dates-box {
    background: #121e18;
}
.br-date-col small {
    display: block;
    font-size: 0.72rem;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--muted);
    margin-bottom: 0.15rem;
}
.br-date-col strong {
    font-size: 0.92rem;
    color: var(--ink);
}

.br-progress-wrap {
    display: flex;
    flex-direction: column;
    gap: 0.35rem;
}
.br-progress-labels {
    display: flex;
    justify-content: space-between;
    font-size: 0.76rem;
    color: var(--muted);
    font-weight: 600;
}
.br-progress-track {
    width: 100%;
    height: 8px;
    border-radius: 999px;
    background: var(--line);
    overflow: hidden;
}
.br-progress-fill {
    height: 100%;
    border-radius: 999px;
    background: linear-gradient(90deg, #214e34, #4ade80);
    transition: width 0.5s ease;
}

.br-card-footer {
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
        <span class="eyebrow">Breeding History</span>
        <h1>Breeding records</h1>
        <p>Every breeding stays in history; 114-day expected farrowing is tracked automatically.</p>
    </div>
    <div class="button-row">
        <a class="button" href="<?= e(url('/breeding/create.php')) ?>">+ Add breeding</a>
    </div>
</div>

<section class="stats-grid" style="margin-bottom:1.35rem;" aria-label="Breeding summary">
    <article class="stat-card card" data-reveal style="--reveal-delay:0ms;">
        <span class="stat-icon"><?= nav_icon('breeding') ?></span>
        <div><small>Total breedings</small><strong><?= count($breedingRows) ?></strong><span>Recorded matings</span></div>
    </article>
    <article class="stat-card card" data-reveal style="--reveal-delay:60ms;">
        <span class="stat-icon light"><?= nav_icon('sow') ?></span>
        <div><small>Active gestation</small><strong><?= $activeGestationCount ?></strong><span>Awaiting farrowing</span></div>
    </article>
    <article class="stat-card card" data-reveal style="--reveal-delay:120ms;">
        <span class="stat-icon amber"><?= nav_icon('calendar') ?></span>
        <div><small>Due within 14 days</small><strong><?= $dueSoonCount ?></strong><span>Prepare farrowing pen</span></div>
    </article>
</section>

<div class="br-toolbar" data-reveal>
    <input type="search" id="brSearch" class="br-search" placeholder="Search sow name, tag number, or notes..." aria-label="Search breeding records">
    <div class="br-pills" role="group" aria-label="Filter breeding records">
        <button type="button" class="br-pill is-active" data-br-filter="all">All (<?= count($breedingRows) ?>)</button>
        <button type="button" class="br-pill" data-br-filter="active">Gestating (<?= $activeGestationCount ?>)</button>
        <button type="button" class="br-pill" data-br-filter="soon">Due Soon (<?= $dueSoonCount ?>)</button>
    </div>
</div>

<?php if (!$breedingRows): ?>
    <section class="card" style="padding:2.5rem 1.5rem;text-align:center;" data-reveal>
        <h2 style="margin:0 0 0.4rem;">No breeding records yet</h2>
        <p style="color:var(--muted);margin-bottom:1.1rem;">Record your first sow mating to start the 114-day farrowing countdown.</p>
        <a class="button" href="<?= e(url('/breeding/create.php')) ?>">+ Add breeding record</a>
    </section>
<?php else: ?>
    <section class="br-grid" id="brGrid">
        <?php foreach ($breedingRows as $idx => $row):
            $sow = $row['sow'];
            $breedDate = new DateTimeImmutable((string) $row['breeding_date']);
            $farrowDate = new DateTimeImmutable((string) $row['expected_farrowing_date']);
            $daysElapsed = max(0, (int) $breedDate->diff($todayDate)->format('%r%a'));
            $daysLeft = (int) $todayDate->diff($farrowDate)->format('%r%a');
            $pct = min(100, max(4, (int) round(($daysElapsed / 114) * 100)));

            $filterTag = $daysLeft < 0 ? 'past' : ($daysLeft <= 14 ? 'soon active' : 'active');
            $badgeClass = $daysLeft < 0 ? 'is-past' : ($daysLeft <= 14 ? 'is-soon' : 'is-normal');
            $badgeText = $daysLeft < 0
                ? abs($daysLeft) . 'd ago'
                : ($daysLeft === 0 ? 'Due today!' : $daysLeft . ' days left');
            $searchHay = strtolower(($sow['name'] ?? '') . ' ' . ($sow['tag_number'] ?? '') . ' ' . ($row['notes'] ?? ''));
        ?>
            <article class="card br-card" data-reveal data-filter="<?= e($filterTag) ?>" data-search="<?= e($searchHay) ?>" style="--reveal-delay:<?= ($idx % 3) * 55 ?>ms;">
                <div class="br-card-top">
                    <a href="<?= e(url('/sows/view.php?id=' . rawurlencode((string) $sow['id']))) ?>" class="br-sow-identity" style="text-decoration:none;color:inherit;">
                        <?php if (!empty($sow['photo_url'])): ?>
                            <img src="<?= e($sow['photo_url']) ?>" alt="<?= e($sow['name'] ?? 'Sow') ?>" class="br-avatar">
                        <?php else: ?>
                            <span class="br-avatar"><?= e(strtoupper(mb_substr((string) ($sow['name'] ?? 'S'), 0, 1))) ?></span>
                        <?php endif; ?>
                        <div style="min-width:0;">
                            <strong style="display:block;font-size:1.05rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= e($sow['name'] ?? 'Sow') ?></strong>
                            <small style="color:var(--muted);">Tag <?= e($sow['tag_number'] ?? '—') ?></small>
                        </div>
                    </a>
                    <span class="br-countdown-badge <?= $badgeClass ?>"><?= e($badgeText) ?></span>
                </div>

                <div class="br-dates-box">
                    <div class="br-date-col">
                        <small>Breeding Date</small>
                        <strong><?= e(format_date((string) $row['breeding_date'], 'M j, Y')) ?></strong>
                    </div>
                    <div class="br-date-col">
                        <small>Expected Farrowing</small>
                        <strong><?= e(format_date((string) $row['expected_farrowing_date'], 'M j, Y')) ?></strong>
                    </div>
                </div>

                <div class="br-progress-wrap">
                    <div class="br-progress-labels">
                        <span>Day <?= min(114, $daysElapsed) ?> of 114</span>
                        <span><?= $pct ?>% complete</span>
                    </div>
                    <div class="br-progress-track">
                        <div class="br-progress-fill" style="width:<?= $pct ?>%;"></div>
                    </div>
                </div>

                <?php if (!empty($row['notes'])): ?>
                    <p style="margin:0;font-size:0.84rem;color:var(--muted);line-height:1.45;">
                        📝 <?= e((string) $row['notes']) ?>
                    </p>
                <?php endif; ?>

                <div class="br-card-footer">
                    <a href="<?= e(url('/sows/view.php?id=' . rawurlencode((string) $sow['id']))) ?>" class="button button-secondary" style="padding:0.35rem 0.78rem;font-size:0.8rem;">View sow</a>
                    <a href="<?= e(url('/breeding/edit.php?id=' . rawurlencode((string) $row['id']))) ?>" class="button button-secondary" style="padding:0.35rem 0.78rem;font-size:0.8rem;">Edit record</a>
                </div>
            </article>
        <?php endforeach; ?>
    </section>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('brSearch');
    const cards = Array.from(document.querySelectorAll('#brGrid .br-card'));
    let activeFilter = 'all';

    function applyFilter() {
        const q = (searchInput?.value || '').trim().toLowerCase();
        cards.forEach(card => {
            const tags = card.getAttribute('data-filter') || '';
            const hay = card.getAttribute('data-search') || '';
            const matchTab = activeFilter === 'all' || tags.includes(activeFilter);
            const matchText = q === '' || hay.includes(q);
            card.style.display = (matchTab && matchText) ? '' : 'none';
        });
    }

    searchInput?.addEventListener('input', applyFilter);
    document.querySelectorAll('[data-br-filter]').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('[data-br-filter]').forEach(x => x.classList.remove('is-active'));
            btn.classList.add('is-active');
            activeFilter = btn.getAttribute('data-br-filter') || 'all';
            applyFilter();
        });
    });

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