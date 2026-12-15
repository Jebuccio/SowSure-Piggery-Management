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
@keyframes breedIndexRise {
    0% { opacity: 0; transform: translateY(18px) scale(0.985); }
    100% { opacity: 1; transform: translateY(0) scale(1); }
}
.breed-index-shell {
    position: relative;
    animation: breedIndexRise 0.5s cubic-bezier(0.22, 1, 0.36, 1) both;
}
.breed-index-shell::before {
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
.breed-index-inner {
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

.br-toolbar {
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
html[data-theme="dark"] .br-toolbar { background: rgba(16, 29, 23, 0.78); }
.br-search {
    flex: 1 1 230px;
    min-height: 40px;
    padding: 0.45rem 0.9rem;
    border-radius: 12px;
    border: 1px solid var(--line);
    background: var(--paper);
    color: var(--ink);
    font-size: 0.86rem;
}
.br-pills {
    display: flex;
    gap: 0.38rem;
    flex-wrap: wrap;
}
.br-pill {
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
.br-pill:hover {
    border-color: rgba(47, 122, 80, 0.55);
    transform: translateY(-1px);
}
.br-pill.is-active {
    background: #2f7a50;
    border-color: #2f7a50;
    color: #ffffff;
    box-shadow: 0 4px 12px rgba(47, 122, 80, 0.28);
}

.br-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(330px, 1fr));
    gap: 1.25rem;
}
.br-card {
    border-radius: 22px;
    border: 1px solid rgba(120, 165, 140, 0.25);
    background: rgba(255, 255, 255, 0.9);
    backdrop-filter: blur(12px);
    overflow: hidden;
    display: flex;
    flex-direction: column;
    animation: breedIndexRise 0.48s cubic-bezier(0.22, 1, 0.36, 1) both;
    transition: transform 0.26s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.26s ease, border-color 0.26s ease;
}
html[data-theme="dark"] .br-card { background: rgba(16, 29, 23, 0.84); }
.br-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 18px 36px rgba(0, 0, 0, 0.2);
    border-color: rgba(47, 122, 80, 0.55);
}

.br-hero {
    position: relative;
    height: 175px;
    background: linear-gradient(135deg, #1d4e34 0%, #0e2418 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}
.br-hero img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform 0.45s cubic-bezier(0.22, 1, 0.36, 1);
}
.br-card:hover .br-hero img { transform: scale(1.05); }
.br-hero-scrim {
    position: absolute;
    inset: 0;
    background: linear-gradient(180deg, rgba(8, 18, 13, 0.08) 0%, rgba(8, 18, 13, 0.62) 100%);
    pointer-events: none;
}
.br-hero-letter {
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
.br-countdown-badge {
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
.br-countdown-badge.is-soon {
    background: rgba(245, 158, 11, 0.24);
    color: #fde68a;
    border: 1px solid rgba(253, 230, 138, 0.35);
}
.br-countdown-badge.is-normal {
    background: rgba(34, 197, 94, 0.24);
    color: #bbf7d0;
    border: 1px solid rgba(187, 247, 208, 0.35);
}
.br-countdown-badge.is-past {
    background: rgba(15, 23, 42, 0.65);
    color: #cbd5e1;
    border: 1px solid rgba(203, 213, 225, 0.25);
}

.br-card-body {
    padding: 1.15rem 1.25rem 1.2rem;
    display: flex;
    flex-direction: column;
    gap: 0.6rem;
    flex: 1;
}
.br-main-title {
    margin: 0;
    font-size: 1.28rem;
    font-weight: 800;
    line-height: 1.2;
}
.br-subtopic-sow {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    font-size: 1.02rem;
    font-weight: 700;
    color: var(--ink);
    text-decoration: none;
    line-height: 1.3;
}
.br-subtopic-sow:hover {
    text-decoration: underline;
    color: #52b07b;
}
.br-subtopic-tag {
    font-size: 0.88rem;
    font-weight: 600;
    color: var(--muted);
}

.br-dates-box {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.65rem;
    padding: 0.75rem 0.85rem;
    border-radius: 13px;
    background: var(--cream);
    border: 1px solid var(--line);
    margin-top: 0.15rem;
}
html[data-theme="dark"] .br-dates-box { background: rgba(11, 20, 16, 0.75); }
.br-date-col small {
    display: block;
    font-size: 0.7rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--muted);
    margin-bottom: 0.15rem;
}
.br-date-col strong {
    font-size: 0.9rem;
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
    margin-top: auto;
    padding-top: 0.8rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    border-top: 1px solid var(--line);
}
.br-filter-empty {
    padding: 2rem 1.25rem;
    text-align: center;
    border-radius: 18px;
    border: 1px dashed var(--line);
    color: var(--muted);
    margin-top: 0.6rem;
}
</style>

<div class="breed-index-shell">
    <div class="breed-index-inner">
        <div class="dashboard-heading">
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
            <article class="stat-card card" data-href="<?= e(url('/breeding/index.php')) ?>" role="link" tabindex="0">
                <span class="stat-icon"><?= nav_icon('breeding') ?></span>
                <div>
                    <small>Total breedings</small>
                    <strong><?= count($breedingRows) ?></strong>
                    <span>Recorded matings</span>
                    <span class="stat-redirect-hint">All breeding records &rarr;</span>
                </div>
            </article>
            <article class="stat-card card" data-href="<?= e(url('/schedule/index.php')) ?>" role="link" tabindex="0">
                <span class="stat-icon light"><?= nav_icon('sow') ?></span>
                <div>
                    <small>Active gestation</small>
                    <strong><?= $activeGestationCount ?></strong>
                    <span>Awaiting farrowing</span>
                    <span class="stat-redirect-hint">Open gestation schedule &rarr;</span>
                </div>
            </article>
            <article class="stat-card card" data-href="<?= e(url('/schedule/index.php')) ?>" role="link" tabindex="0">
                <span class="stat-icon amber"><?= nav_icon('calendar') ?></span>
                <div>
                    <small>Due within 14 days</small>
                    <strong><?= $dueSoonCount ?></strong>
                    <span>Prepare farrowing pen</span>
                    <span class="stat-redirect-hint">View farrowing calendar &rarr;</span>
                </div>
            </article>
        </section>

        <div class="br-toolbar">
            <input type="search" id="brSearch" class="br-search" placeholder="Search sow name, tag number, or notes..." aria-label="Search breeding records">
            <div class="br-pills" role="group" aria-label="Filter breeding records">
                <button type="button" class="br-pill is-active" data-br-filter="all">All (<?= count($breedingRows) ?>)</button>
                <button type="button" class="br-pill" data-br-filter="active">Gestating (<?= $activeGestationCount ?>)</button>
                <button type="button" class="br-pill" data-br-filter="soon">Due Soon (<?= $dueSoonCount ?>)</button>
            </div>
        </div>

        <?php if (!$breedingRows): ?>
            <section class="card" style="padding:2.5rem 1.5rem;text-align:center;border-radius:20px;">
                <h2 style="margin:0 0 0.4rem;">No breeding records yet</h2>
                <p style="color:var(--muted);margin-bottom:1.1rem;">Record your first sow mating to start the 114-day farrowing countdown.</p>
                <a class="button" href="<?= e(url('/breeding/create.php')) ?>">+ Add breeding record</a>
            </section>
        <?php else: ?>
            <section class="br-grid" id="brGrid">
                <?php foreach ($breedingRows as $idx => $row):
                    $sow = $row['sow'];
                    $sowName = (string) ($sow['name'] ?? 'Sow');
                    $sowTag = (string) ($sow['tag_number'] ?? '');
                    $sowPhoto = (string) ($sow['photo_url'] ?? '');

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
                    $mainHeadline = $daysLeft < 0
                        ? 'Past expected date'
                        : ($daysLeft === 0 ? 'Farrowing due today' : 'Due in ' . $daysLeft . ' days');
                    $searchHay = strtolower($sowName . ' ' . $sowTag . ' ' . ($row['notes'] ?? ''));
                ?>
                    <article class="br-card"
                             data-br-card
                             data-filter="<?= e($filterTag) ?>"
                             data-search="<?= e($searchHay) ?>"
                             style="animation-delay:<?= min($idx * 45, 270) ?>ms;">

                        <a href="<?= e(url('/sows/view.php?id=' . rawurlencode((string) $sow['id']))) ?>" class="br-hero">
                            <?php if ($sowPhoto !== ''): ?>
                                <img src="<?= e($sowPhoto) ?>" alt="<?= e($sowName) ?>">
                            <?php else: ?>
                                <span class="br-hero-letter"><?= e(strtoupper(mb_substr($sowName, 0, 1))) ?></span>
                            <?php endif; ?>
                            <span class="br-hero-scrim"></span>
                            <span class="br-countdown-badge <?= $badgeClass ?>"><?= e($badgeText) ?></span>
                        </a>

                        <div class="br-card-body">
                            <h2 class="br-main-title"><?= e($mainHeadline) ?></h2>

                            <a href="<?= e(url('/sows/view.php?id=' . rawurlencode((string) $sow['id']))) ?>" class="br-subtopic-sow">
                                <span><?= e($sowName) ?></span>
                                <span class="br-subtopic-tag">· Tag <?= e($sowTag !== '' ? $sowTag : '—') ?></span>
                            </a>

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
                                <p style="margin:0.15rem 0 0;font-size:0.83rem;color:var(--muted);line-height:1.45;">
                                    <?= e((string) $row['notes']) ?>
                                </p>
                            <?php endif; ?>

                            <div class="br-card-footer">
                                <a href="<?= e(url('/sows/view.php?id=' . rawurlencode((string) $sow['id']))) ?>" class="button button-secondary" style="padding:0.35rem 0.78rem;font-size:0.8rem;">View sow</a>
                                <a href="<?= e(url('/breeding/edit.php?id=' . rawurlencode((string) $row['id']))) ?>" class="button button-secondary" style="padding:0.35rem 0.78rem;font-size:0.8rem;">Edit record</a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </section>

            <div id="brFilterEmpty" class="br-filter-empty" style="display:none;">
                No breeding records match your current filter or search.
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

    const searchInput = document.getElementById('brSearch');
    const cards = Array.from(document.querySelectorAll('[data-br-card]'));
    const emptyEl = document.getElementById('brFilterEmpty');
    let activeFilter = 'all';

    function applyFilter() {
        const q = (searchInput?.value || '').trim().toLowerCase();
        let visible = 0;
        cards.forEach(card => {
            const tags = card.getAttribute('data-filter') || '';
            const hay = card.getAttribute('data-search') || '';
            const matchTab = activeFilter === 'all' || tags.includes(activeFilter);
            const matchText = q === '' || hay.includes(q);
            const show = matchTab && matchText;
            card.style.display = show ? '' : 'none';
            if (show) visible++;
        });
        if (emptyEl) emptyEl.style.display = visible === 0 ? '' : 'none';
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

    applyFilter();
});
</script>

<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>