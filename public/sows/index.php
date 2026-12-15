<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_auth();

$userId = auth_user_id();
$token = access_token();
$today = manila_today();
$todayDate = new DateTimeImmutable($today);
$view = ($_GET['view'] ?? 'active') === 'archived' ? 'archived' : 'active';

if (method_is('POST')) {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $targetSowId = trim((string) ($_POST['sow_id'] ?? ''));

    if ($targetSowId === '') {
        flash('error', 'Missing sow identifier.');
        redirect('/sows/index.php?view=' . rawurlencode($view));
    }

    try {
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
            redirect('/sows/index.php?view=' . rawurlencode($view));
        }

        if ($action === 'archive_sow') {
            $supabase->update('sows', [
                'id' => 'eq.' . $targetSowId,
                'owner_id' => 'eq.' . $userId,
            ], [
                'archived_at' => gmdate('c'),
            ], $token);

            flash('success', 'Sow moved to archive.');
            redirect('/sows/index.php?view=active');
        }

        if ($action === 'restore_sow') {
            $supabase->update('sows', [
                'id' => 'eq.' . $targetSowId,
                'owner_id' => 'eq.' . $userId,
            ], [
                'archived_at' => null,
            ], $token);

            flash('success', 'Sow restored to your active herd.');
            redirect('/sows/index.php?view=active');
        }

        if ($action === 'delete_sow') {
            $supabase->delete('sows', [
                'id' => 'eq.' . $targetSowId,
                'owner_id' => 'eq.' . $userId,
            ], $token);

            flash('success', 'Sow record permanently deleted.');
            redirect('/sows/index.php?view=' . rawurlencode($view));
        }
    } catch (Throwable $exception) {
        error_log('Sows index action failed (' . $action . '): ' . $exception->getMessage());
        flash('error', $exception->getMessage());
        redirect('/sows/index.php?view=' . rawurlencode($view));
    }
}

$activeSows = [];
$archivedSows = [];
$breedingRows = [];
$loadError = null;

try {
    $activeRaw = $supabase->select('sows', [
        'select' => 'id,name,tag_number,status,notes,photo_url,archived_at,created_at',
        'owner_id' => 'eq.' . $userId,
        'archived_at' => 'is.null',
        'order' => 'name.asc',
    ], $token);
    $activeSows = is_array($activeRaw) ? $activeRaw : [];

    $archivedRaw = $supabase->select('sows', [
        'select' => 'id,name,tag_number,status,notes,photo_url,archived_at,created_at',
        'owner_id' => 'eq.' . $userId,
        'archived_at' => 'not.is.null',
        'order' => 'archived_at.desc',
    ], $token);
    $archivedSows = is_array($archivedRaw) ? $archivedRaw : [];

    $breedingRaw = $supabase->select('breeding_records', [
        'select' => 'id,sow_id,breeding_date,expected_farrowing_date',
        'owner_id' => 'eq.' . $userId,
        'order' => 'breeding_date.desc',
    ], $token);
    $breedingRows = is_array($breedingRaw) ? $breedingRaw : [];
} catch (Throwable $exception) {
    error_log('Sows index load failed: ' . $exception->getMessage());
    $loadError = 'We could not load your sow records right now.';
}

$latestBreedingBySow = [];
foreach ($breedingRows as $b) {
    $sid = $b['sow_id'] ?? '';
    if ($sid !== '' && !isset($latestBreedingBySow[$sid])) {
        $latestBreedingBySow[$sid] = $b;
    }
}

$gestatingCount = 0;
$attentionCount = 0;
foreach ($activeSows as $s) {
    $st = strtolower((string) ($s['status'] ?? ''));
    if ($st === 'gestating' || isset($latestBreedingBySow[$s['id']])) {
        $gestatingCount++;
    }
    if (in_array($st, ['sick', 'isolated', 'quarantine', 'needs_attention'], true)) {
        $attentionCount++;
    }
}

$displayedSows = $view === 'archived' ? $archivedSows : $activeSows;

$pageTitle = 'Sow Management';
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
@media (prefers-reduced-motion: reduce) {
    [data-reveal] {
        opacity: 1 !important;
        transform: none !important;
        transition: none !important;
    }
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

.sow-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    flex-wrap: wrap;
    margin-bottom: 1.25rem;
}
.sow-search {
    flex: 1;
    min-width: 220px;
    min-height: 42px;
    padding: 0.5rem 0.95rem;
    border-radius: 12px;
    border: 1px solid var(--line);
    background: var(--paper);
    color: var(--ink);
}
.sow-filter-group {
    display: flex;
    align-items: center;
    gap: 0.45rem;
    flex-wrap: wrap;
}
.sow-pill {
    min-height: 38px;
    padding: 0.35rem 0.85rem;
    border-radius: 999px;
    border: 1px solid var(--line);
    background: var(--paper);
    color: var(--ink);
    font-size: 0.82rem;
    font-weight: 700;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    cursor: pointer;
    transition: all 0.16s ease;
}
.sow-pill.is-active,
.sow-pill:hover {
    background: var(--forest-800);
    border-color: var(--forest-800);
    color: #ffffff;
}
html[data-theme="dark"] .sow-pill.is-active,
html[data-theme="dark"] .sow-pill:hover {
    background: #2f7a50;
    border-color: #2f7a50;
}

.sow-directory-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(310px, 1fr));
    gap: 1.2rem;
}
.sow-profile-card {
    padding: 0;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    border-radius: 18px;
    border: 1px solid var(--line);
    transition: transform 0.25s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.25s ease, border-color 0.25s ease;
}
.sow-profile-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 14px 32px rgba(0, 0, 0, 0.14);
    border-color: rgba(47, 122, 80, 0.5);
}
.sow-cover {
    position: relative;
    width: 100%;
    height: 195px;
    background: linear-gradient(135deg, #e7e2d5 0%, #d4ccb9 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}
html[data-theme="dark"] .sow-cover {
    background: linear-gradient(135deg, #1d2e26 0%, #14211b 100%);
}
.sow-cover img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform 0.45s cubic-bezier(0.22, 1, 0.36, 1);
}
.sow-profile-card:hover .sow-cover img {
    transform: scale(1.04);
}
.sow-photo-trigger {
    cursor: pointer;
    padding: 0.38rem 0.78rem;
    font-size: 0.79rem;
    border-radius: 10px;
    background: rgba(255, 255, 255, 0.92);
    color: #14221b;
    backdrop-filter: blur(6px);
    border: 1px solid rgba(0, 0, 0, 0.14);
    box-shadow: 0 3px 12px rgba(0, 0, 0, 0.16);
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    font-weight: 600;
    transition: transform 0.15s ease, background-color 0.15s ease;
}
.sow-photo-trigger:hover {
    transform: translateY(-1px);
    background: #ffffff;
}
.sow-body {
    padding: 1.2rem 1.3rem;
    display: flex;
    flex-direction: column;
    gap: 0.85rem;
    flex: 1;
}
.sow-meta-strip {
    padding: 0.65rem 0.8rem;
    border-radius: 12px;
    background: var(--cream);
    border: 1px solid var(--line);
    font-size: 0.82rem;
    color: var(--muted);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
}
html[data-theme="dark"] .sow-meta-strip {
    background: #121e18;
}
.sow-card-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    padding-top: 0.8rem;
    border-top: 1px solid var(--line);
    margin-top: auto;
    flex-wrap: wrap;
}
</style>

<div class="dashboard-heading" data-reveal>
    <div>
        <span class="eyebrow">Herd Records</span>
        <h1>Sow management</h1>
        <p>Know your herd, track profile photos, and keep every record current.</p>
    </div>
    <div class="button-row">
        <a class="button" href="<?= e(url('/sows/create.php')) ?>">+ Add sow</a>
    </div>
</div>

<?php if ($loadError): ?><div class="form-alert" role="alert" style="margin-bottom:1rem;"><?= e($loadError) ?></div><?php endif; ?>

<section class="stats-grid" style="margin-bottom:1.35rem;" aria-label="Herd metrics">
    <article class="stat-card card" data-href="<?= e(url('/sows/index.php?view=active')) ?>" role="link" tabindex="0" data-reveal style="--reveal-delay:0ms;">
        <span class="stat-icon"><?= nav_icon('sow') ?></span>
        <div>
            <small>Active sows</small>
            <strong><?= count($activeSows) ?></strong>
            <span>In active herd</span>
            <span class="stat-redirect-hint">View active herd &rarr;</span>
        </div>
    </article>
    <article class="stat-card card" data-href="<?= e(url('/breeding/index.php')) ?>" role="link" tabindex="0" data-reveal style="--reveal-delay:60ms;">
        <span class="stat-icon light"><?= nav_icon('breeding') ?></span>
        <div>
            <small>Gestating / bred</small>
            <strong><?= $gestatingCount ?></strong>
            <span>With breeding records</span>
            <span class="stat-redirect-hint">Open breeding records &rarr;</span>
        </div>
    </article>
    <article class="stat-card card <?= $attentionCount ? 'needs-attention' : '' ?>" data-href="<?= e(url('/care/index.php?view=overdue')) ?>" role="link" tabindex="0" data-reveal style="--reveal-delay:120ms;">
        <span class="stat-icon amber"><?= nav_icon('care') ?></span>
        <div>
            <small>Needs attention</small>
            <strong><?= $attentionCount ?></strong>
            <span><?= $attentionCount ? 'Isolated or sick' : 'All healthy' ?></span>
            <span class="stat-redirect-hint">Check care tasks &rarr;</span>
        </div>
    </article>
    <article class="stat-card card" data-href="<?= e(url('/sows/index.php?view=archived')) ?>" role="link" tabindex="0" data-reveal style="--reveal-delay:180ms;">
        <span class="stat-icon earth"><?= nav_icon('calendar') ?></span>
        <div>
            <small>Archived</small>
            <strong><?= count($archivedSows) ?></strong>
            <span>Historical records</span>
            <span class="stat-redirect-hint">View archived sows &rarr;</span>
        </div>
    </article>
</section>

<div class="sow-toolbar" data-reveal>
    <input type="search" id="sowSearchInput" class="sow-search" placeholder="Search by sow name, tag number, or notes..." aria-label="Search by name or tag number">

    <div class="sow-filter-group">
        <a href="<?= e(url('/sows/index.php?view=active')) ?>" class="sow-pill <?= $view === 'active' ? 'is-active' : '' ?>">
            Active (<?= count($activeSows) ?>)
        </a>
        <a href="<?= e(url('/sows/index.php?view=archived')) ?>" class="sow-pill <?= $view === 'archived' ? 'is-active' : '' ?>">
            Archived (<?= count($archivedSows) ?>)
        </a>
        <select id="sowStatusSelect" aria-label="Filter by status" style="min-height:38px;padding:0.35rem 0.75rem;border-radius:999px;border:1px solid var(--line);background:var(--paper);color:var(--ink);font-size:0.82rem;font-weight:700;">
            <option value="all">All statuses</option>
            <option value="healthy">Healthy</option>
            <option value="gestating">Gestating</option>
            <option value="isolated">Isolated / Sick</option>
        </select>
    </div>
</div>

<?php if (!$displayedSows): ?>
    <section class="card" style="padding:2.6rem 1.5rem;text-align:center;" data-reveal>
        <h2 style="margin:0 0 0.4rem;"><?= $view === 'archived' ? 'No archived sows' : 'No active sows registered yet' ?></h2>
        <p style="color:var(--muted);margin-bottom:1.15rem;">
            <?= $view === 'archived' ? 'Archived sows you remove from active duty will appear here.' : 'Add your first sow to start tracking breeding dates, photos, and care schedules.' ?>
        </p>
        <?php if ($view === 'active'): ?>
            <a class="button" href="<?= e(url('/sows/create.php')) ?>">+ Add your first sow</a>
        <?php endif; ?>
    </section>
<?php else: ?>
    <section class="sow-directory-grid" id="sowDirectoryGrid">
        <?php foreach ($displayedSows as $idx => $sow):
            $sid = (string) $sow['id'];
            $statusRaw = strtolower((string) ($sow['status'] ?? 'healthy'));
            $latestBreed = $latestBreedingBySow[$sid] ?? null;
            $farrowBadge = '';
            if ($latestBreed && !empty($latestBreed['expected_farrowing_date'])) {
                $fDate = new DateTimeImmutable((string) $latestBreed['expected_farrowing_date']);
                $daysLeft = (int) $todayDate->diff($fDate)->format('%r%a');
                $farrowBadge = $daysLeft >= 0
                    ? 'Farrows ' . $fDate->format('M j') . ' (' . $daysLeft . 'd)'
                    : 'Bred ' . format_date((string) $latestBreed['breeding_date'], 'M j');
            }
            $searchHay = strtolower(($sow['name'] ?? '') . ' ' . ($sow['tag_number'] ?? '') . ' ' . ($sow['notes'] ?? ''));
        ?>
            <article class="card sow-profile-card" data-reveal data-status="<?= e($statusRaw) ?>" data-search="<?= e($searchHay) ?>" style="--reveal-delay:<?= ($idx % 3) * 60 ?>ms;">
                <div class="sow-cover">
                    <?php if (!empty($sow['photo_url'])): ?>
                        <img src="<?= e($sow['photo_url']) ?>" alt="<?= e($sow['name'] ?? 'Sow') ?>">
                    <?php else: ?>
                        <span class="animal-avatar large" style="width:76px;height:76px;font-size:1.95rem;">
                            <?= e(strtoupper(mb_substr((string) ($sow['name'] ?? 'S'), 0, 1))) ?>
                        </span>
                    <?php endif; ?>

                    <span class="status status-<?= e($statusRaw) ?>" style="position:absolute;top:12px;right:12px;box-shadow:0 2px 8px rgba(0,0,0,0.14);">
                        <?= e(ucfirst($statusRaw)) ?>
                    </span>

                    <form id="sow-idx-photo-form-<?= e($sid) ?>" method="post" enctype="multipart/form-data" style="position:absolute;bottom:12px;right:12px;margin:0;" data-no-loading="true">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="upload_sow_photo">
                        <input type="hidden" name="sow_id" value="<?= e($sid) ?>">
                        <input id="sow-idx-photo-input-<?= e($sid) ?>" class="sow-auto-photo-input" data-form-id="sow-idx-photo-form-<?= e($sid) ?>" type="file" name="sow_photo" accept="image/jpeg,image/png,image/webp" required style="display:none;">
                        <label for="sow-idx-photo-input-<?= e($sid) ?>" class="sow-photo-trigger">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                            <span><?= !empty($sow['photo_url']) ? 'Change photo' : 'Upload photo' ?></span>
                        </label>
                    </form>
                </div>

                <div class="sow-body">
                    <div>
                        <strong style="display:block;font-size:1.15rem;margin-bottom:0.15rem;"><?= e($sow['name'] ?? 'Unnamed Sow') ?></strong>
                        <small style="color:var(--muted);font-size:0.85rem;">Tag <?= e($sow['tag_number'] ?? '—') ?> · Added <?= e(format_date((string) ($sow['created_at'] ?? ''), 'M j, Y')) ?></small>
                    </div>

                    <div class="sow-meta-strip">
                        <span><?= $farrowBadge !== '' ? '📅 ' . e($farrowBadge) : 'No active breeding record' ?></span>
                        <a href="<?= e(url('/breeding/create.php?sow_id=' . rawurlencode($sid))) ?>" style="font-weight:700;font-size:0.78rem;">+ Breed</a>
                    </div>

                    <?php if (!empty($sow['notes'])): ?>
                        <p style="margin:0;font-size:0.84rem;color:var(--muted);line-height:1.45;">
                            <?= e((string) $sow['notes']) ?>
                        </p>
                    <?php endif; ?>

                    <div class="sow-card-footer">
                        <div style="display:flex;gap:0.45rem;align-items:center;">
                            <a class="button button-secondary" style="padding:0.4rem 0.82rem;font-size:0.82rem;" href="<?= e(url('/sows/view.php?id=' . rawurlencode($sid))) ?>">View profile</a>
                            <a class="button button-secondary" style="padding:0.4rem 0.82rem;font-size:0.82rem;" href="<?= e(url('/sows/edit.php?id=' . rawurlencode($sid))) ?>">Edit</a>
                        </div>

                        <div style="display:flex;gap:0.4rem;align-items:center;">
                            <?php if ($view === 'active'): ?>
                                <form method="post" style="margin:0;" onsubmit="return confirm('Move <?= e(addslashes((string) ($sow['name'] ?? 'this sow'))) ?> to archive?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="archive_sow">
                                    <input type="hidden" name="sow_id" value="<?= e($sid) ?>">
                                    <button type="submit" class="button button-secondary" style="padding:0.4rem 0.72rem;font-size:0.8rem;">Archive</button>
                                </form>
                            <?php else: ?>
                                <form method="post" style="margin:0;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="restore_sow">
                                    <input type="hidden" name="sow_id" value="<?= e($sid) ?>">
                                    <button type="submit" class="button button-secondary" style="padding:0.4rem 0.72rem;font-size:0.8rem;">Restore</button>
                                </form>
                                <form method="post" style="margin:0;" onsubmit="return confirm('Permanently delete <?= e(addslashes((string) ($sow['name'] ?? 'this sow'))) ?>? This cannot be undone.');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete_sow">
                                    <input type="hidden" name="sow_id" value="<?= e($sid) ?>">
                                    <button type="submit" class="button button-danger" style="padding:0.4rem 0.72rem;font-size:0.8rem;">Delete</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </section>
<?php endif; ?>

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

    // 1. Inline Photo Auto-Submit
    document.querySelectorAll('.sow-auto-photo-input').forEach(function (input) {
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

    // 2. Live Search & Status Filter
    const searchInput = document.getElementById('sowSearchInput');
    const statusSelect = document.getElementById('sowStatusSelect');
    const cards = Array.from(document.querySelectorAll('#sowDirectoryGrid .sow-profile-card'));

    function filterSows() {
        const q = (searchInput?.value || '').trim().toLowerCase();
        const st = statusSelect?.value || 'all';

        cards.forEach(card => {
            const hay = card.getAttribute('data-search') || '';
            const cardSt = card.getAttribute('data-status') || '';
            const matchText = q === '' || hay.includes(q);
            const matchStatus = st === 'all'
                || (st === 'isolated' && ['isolated', 'sick', 'quarantine', 'needs_attention'].includes(cardSt))
                || cardSt === st;
            card.style.display = (matchText && matchStatus) ? '' : 'none';
        });
    }

    searchInput?.addEventListener('input', filterSows);
    statusSelect?.addEventListener('change', filterSows);

    // 3. Bidirectional Fade-In / Fade-Out Scroll Reveal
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