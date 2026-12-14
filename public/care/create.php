<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_auth();

$userId = auth_user_id();
$token = access_token();
$today = manila_today();

$activityOptions = [
    'vaccination'  => ['Vaccination', 'Preventive shots & immunity', '#2f7a50'],
    'vitamins'     => ['Vitamins', 'Iron, B-complex & supplements', '#d97706'],
    'deworming'    => ['Deworming', 'Parasite control & treatment', '#16a34a'],
    'health_check' => ['Health check', 'Routine vet & herd inspection', '#0ea5e9'],
    'other'        => ['Other care', 'Farrowing prep & special care', '#e11d48'],
];

$errors = [];
$values = [
    'sow_id'         => clean_text($_GET['sow_id'] ?? '', 64),
    'activity_type'  => 'vaccination',
    'scheduled_date' => $today,
    'notes'          => '',
    'after_save'     => 'list',
];

$sows = [];
try {
    $rows = $supabase->select(
        'sows',
        [
            'select'      => 'id,name,tag_number,status,notes,photo_url',
            'owner_id'    => 'eq.' . $userId,
            'archived_at' => 'is.null',
            'order'       => 'name.asc',
        ],
        $token
    );
    $sows = is_array($rows) ? $rows : [];
} catch (Throwable $exception) {
    error_log('Load sows for care schedule failed: ' . $exception->getMessage());
    $errors['form'] = friendly_data_error($exception, 'We could not load your registered sows.');
}

$sowMap = [];
foreach ($sows as $sow) {
    if (!empty($sow['id'])) {
        $sowMap[(string) $sow['id']] = $sow;
    }
}

if ($values['sow_id'] === '' && !empty($sows)) {
    $values['sow_id'] = (string) ($sows[0]['id'] ?? '');
}

if (method_is('POST')) {
    verify_csrf();

    $values['sow_id']         = clean_text($_POST['sow_id'] ?? '', 64);
    $values['activity_type']  = clean_text($_POST['activity_type'] ?? 'vaccination', 30);
    $values['scheduled_date'] = clean_text($_POST['scheduled_date'] ?? $today, 10);
    $values['notes']          = mb_substr(trim((string) ($_POST['notes'] ?? '')), 0, 1000);
    $values['after_save']     = ($_POST['after_save'] ?? 'list') === 'another' ? 'another' : 'list';

    if ($values['sow_id'] === '' || !isset($sowMap[$values['sow_id']])) {
        $errors['sow_id'] = 'Select a registered sow card to schedule care.';
    }
    if (!isset($activityOptions[$values['activity_type']])) {
        $errors['activity_type'] = 'Choose a valid care activity.';
    }
    if (!valid_iso_date($values['scheduled_date'])) {
        $errors['scheduled_date'] = 'Enter a valid scheduled date.';
    }

    if (!$errors) {
        try {
            $supabase->insert(
                'care_activities',
                [
                    'owner_id'       => $userId,
                    'sow_id'         => $values['sow_id'],
                    'activity_type'  => $values['activity_type'],
                    'scheduled_date' => $values['scheduled_date'],
                    'notes'          => $values['notes'] !== '' ? $values['notes'] : null,
                    'completed_at'   => null,
                ],
                $token
            );

            $sowName = (string) ($sowMap[$values['sow_id']]['name'] ?? 'sow');
            flash('success', 'Care activity scheduled for ' . $sowName . '.');

            if ($values['after_save'] === 'another') {
                redirect('/care/create.php?sow_id=' . rawurlencode($values['sow_id']));
            }
            redirect('/care/index.php');
        } catch (Throwable $exception) {
            error_log('Create care activity failed: ' . $exception->getMessage());
            $errors['form'] = friendly_data_error($exception, 'We could not schedule this care activity.');
        }
    }
}

$selectedSow = $sowMap[$values['sow_id']] ?? null;
$initSowName = $selectedSow ? (string) ($selectedSow['name'] ?? 'Sow') : 'Choose a sow';
$initSowTag = ($selectedSow && !empty($selectedSow['tag_number'])) ? 'Tag ' . (string) $selectedSow['tag_number'] : 'Tag —';
$initSowPhoto = ($selectedSow && !empty($selectedSow['photo_url'])) ? (string) $selectedSow['photo_url'] : '';
$initActLabel = $activityOptions[$values['activity_type']][0] ?? 'Vaccination';

$pageTitle = 'Schedule care activity';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<style>
@keyframes careOpenRise {
    0% {
        opacity: 0;
        transform: translateY(16px) scale(0.988);
    }
    100% {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}
@keyframes selectedPulse {
    0%, 100% {
        box-shadow: 0 0 0 0 rgba(47, 122, 80, 0.34);
    }
    50% {
        box-shadow: 0 0 0 6px rgba(47, 122, 80, 0);
    }
}

.care-open-layout {
    max-width: 1240px;
    margin: 0 auto;
    animation: careOpenRise 0.48s cubic-bezier(0.22, 1, 0.36, 1) both;
}
.care-open-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.65fr) minmax(300px, 0.85fr);
    gap: 1.75rem;
    align-items: start;
}
@media (max-width: 980px) {
    .care-open-grid {
        grid-template-columns: 1fr;
    }
}

.open-section {
    padding-top: 1.4rem;
    margin-top: 1.4rem;
    border-top: 1px solid var(--line);
}
.open-section:first-child {
    padding-top: 0;
    margin-top: 0;
    border-top: 0;
}
.open-section-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    flex-wrap: wrap;
    margin-bottom: 0.85rem;
}
.open-section-kicker {
    font-size: 0.76rem;
    font-weight: 800;
    letter-spacing: 0.09em;
    text-transform: uppercase;
    color: var(--earth);
}
html[data-theme="dark"] .open-section-kicker {
    color: #f3c494;
}
.open-selected-pill {
    padding: 0.25rem 0.72rem;
    border-radius: 999px;
    font-size: 0.78rem;
    font-weight: 800;
    background: rgba(47, 122, 80, 0.15);
    border: 1px solid rgba(47, 122, 80, 0.35);
    color: #1f6b43;
}
html[data-theme="dark"] .open-selected-pill {
    color: #6ee7b7;
}

.open-search-input {
    width: 100%;
    min-height: 42px;
    padding: 0.52rem 0.95rem;
    border-radius: 12px;
    border: 1px solid var(--line);
    background: var(--paper);
    color: var(--ink);
    font-size: 0.88rem;
    margin-bottom: 0.85rem;
    transition: border-color 0.2s ease, box-shadow 0.2s ease;
}
.open-search-input:focus {
    outline: none;
    border-color: #2f7a50;
    box-shadow: 0 0 0 3px rgba(47, 122, 80, 0.18);
}

.open-sow-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(215px, 1fr));
    gap: 0.85rem;
    max-height: 360px;
    overflow-y: auto;
    padding-right: 0.2rem;
}
.open-sow-card {
    position: relative;
    border-radius: 16px;
    border: 1.5px solid var(--line);
    background: var(--paper);
    overflow: hidden;
    cursor: pointer;
    display: flex;
    flex-direction: column;
    transition: transform 0.22s cubic-bezier(0.22, 1, 0.36, 1), border-color 0.2s ease, box-shadow 0.22s ease;
}
html[data-theme="dark"] .open-sow-card {
    background: #14221b;
}
.open-sow-card:hover {
    transform: translateY(-3px);
    border-color: rgba(47, 122, 80, 0.55);
    box-shadow: 0 12px 24px rgba(0, 0, 0, 0.16);
}
.open-sow-card.is-selected {
    border-color: #2f7a50;
    background: rgba(47, 122, 80, 0.14);
    animation: selectedPulse 2.4s infinite;
}
.open-sow-card input[type="radio"] {
    position: absolute;
    opacity: 0;
    pointer-events: none;
}
.open-sow-media {
    position: relative;
    height: 112px;
    background: linear-gradient(135deg, #214e34 0%, #0f2419 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}
.open-sow-media img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.38s ease;
}
.open-sow-card:hover .open-sow-media img {
    transform: scale(1.05);
}
.open-sow-body {
    padding: 0.78rem 0.88rem;
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
    flex: 1;
}
.open-sow-foot {
    margin-top: auto;
    padding-top: 0.5rem;
    border-top: 1px solid var(--line);
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 0.75rem;
}
.open-sow-state {
    font-weight: 800;
    color: var(--muted);
}
.open-sow-card.is-selected .open-sow-state {
    color: #2f7a50;
}
html[data-theme="dark"] .open-sow-card.is-selected .open-sow-state {
    color: #6ee7b7;
}

.open-routine-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 0.75rem;
}
.open-routine-tile {
    position: relative;
    display: flex;
    align-items: flex-start;
    gap: 0.65rem;
    padding: 0.85rem 0.9rem;
    border-radius: 15px;
    border: 1.5px solid var(--line);
    background: var(--paper);
    cursor: pointer;
    transition: transform 0.2s ease, border-color 0.2s ease, background 0.2s ease;
}
html[data-theme="dark"] .open-routine-tile {
    background: #14221b;
}
.open-routine-tile:hover {
    transform: translateY(-2px);
    border-color: rgba(47, 122, 80, 0.5);
}
.open-routine-tile input[type="radio"] {
    position: absolute;
    opacity: 0;
    pointer-events: none;
}
.open-routine-tile.is-selected {
    border-color: #2f7a50;
    background: rgba(47, 122, 80, 0.14);
}
.open-routine-dot {
    width: 11px;
    height: 11px;
    border-radius: 50%;
    margin-top: 0.28rem;
    flex-shrink: 0;
}

.open-flow-group {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.45rem;
    padding: 0.28rem;
    border-radius: 12px;
    border: 1px solid var(--line);
    background: var(--cream);
}
html[data-theme="dark"] .open-flow-group {
    background: #101b16;
}
.open-flow-btn {
    position: relative;
    text-align: center;
    padding: 0.5rem 0.65rem;
    border-radius: 9px;
    font-size: 0.8rem;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.18s ease;
}
.open-flow-btn input[type="radio"] {
    position: absolute;
    opacity: 0;
    pointer-events: none;
}
.open-flow-btn.is-active {
    background: #2f7a50;
    color: #ffffff;
}

.open-preview-card {
    position: sticky;
    top: 1.5rem;
    border-radius: 20px;
    overflow: hidden;
    border: 1px solid var(--line);
    background: var(--paper);
    box-shadow: 0 14px 32px rgba(0, 0, 0, 0.14);
}
html[data-theme="dark"] .open-preview-card {
    background: #14221b;
}
.open-preview-hero {
    position: relative;
    height: 175px;
    background: linear-gradient(135deg, #1d4e34 0%, #0d2318 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}
.open-preview-hero img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.open-preview-badge {
    position: absolute;
    top: 12px;
    right: 12px;
    padding: 0.26rem 0.7rem;
    border-radius: 999px;
    font-size: 0.74rem;
    font-weight: 800;
    background: rgba(13, 25, 19, 0.78);
    color: #86efac;
    border: 1px solid rgba(134, 239, 172, 0.3);
}
.open-preview-badge.is-overdue {
    color: #fca5a5;
    border-color: rgba(252, 165, 165, 0.35);
}
</style>

<div class="care-open-layout">
    <a class="back-link" href="<?= e(url('/care/index.php')) ?>">&larr; Back to care activities</a>

    <div class="page-heading" style="margin-bottom:1.4rem;">
        <div>
            <span class="eyebrow">Herd Care Schedule</span>
            <h1>Schedule care activity</h1>
            <p>Select a sow, pick a care routine, and set the schedule date.</p>
        </div>
        <div class="button-row">
            <a class="button button-secondary" href="<?= e(url('/sows/create.php')) ?>">+ Register sow</a>
        </div>
    </div>

    <div class="care-open-grid">
        <div>
            <?php if (!empty($errors['form'])): ?>
                <div class="form-alert" role="alert"><?= e($errors['form']) ?></div>
            <?php endif; ?>

            <form method="post" class="stack-form" style="gap:0;" novalidate>
                <?= csrf_field() ?>

                <!-- 1. Registered Sows -->
                <div class="open-section">
                    <div class="open-section-head">
                        <span class="open-section-kicker">1. Registered Sows</span>
                        <span class="open-selected-pill" id="openSelectedSowBadge"><?= e($initSowName) ?></span>
                    </div>

                    <?php if (!$sows): ?>
                        <p style="margin:0;color:var(--muted);">
                            No active sows found. <a class="text-link" href="<?= e(url('/sows/create.php')) ?>">+ Add a sow</a> first.
                        </p>
                    <?php else: ?>
                        <input type="search" id="openSowSearch" class="open-search-input" placeholder="Search registered sows by name, tag, or status...">

                        <div class="open-sow-grid" id="openSowGrid">
                            <?php foreach ($sows as $sow):
                                $sid = (string) ($sow['id'] ?? '');
                                $sname = (string) ($sow['name'] ?? 'Sow');
                                $stag = (string) ($sow['tag_number'] ?? '');
                                $sstatus = strtolower((string) ($sow['status'] ?? 'healthy'));
                                $sphoto = (string) ($sow['photo_url'] ?? '');
                                $isPicked = $values['sow_id'] === $sid;
                                $hay = strtolower($sname . ' ' . $stag . ' ' . $sstatus);
                            ?>
                                <label class="open-sow-card <?= $isPicked ? 'is-selected' : '' ?>" data-open-sow data-search="<?= e($hay) ?>">
                                    <input type="radio"
                                           name="sow_id"
                                           value="<?= e($sid) ?>"
                                           data-name="<?= e($sname) ?>"
                                           data-tag="<?= e($stag !== '' ? 'Tag ' . $stag : 'Tag —') ?>"
                                           data-photo="<?= e($sphoto) ?>"
                                           <?= $isPicked ? 'checked' : '' ?>>

                                    <div class="open-sow-media">
                                        <?php if ($sphoto !== ''): ?>
                                            <img src="<?= e($sphoto) ?>" alt="<?= e($sname) ?>">
                                        <?php else: ?>
                                            <span class="animal-avatar" style="width:48px;height:48px;font-size:1.2rem;">
                                                <?= e(strtoupper(mb_substr($sname, 0, 1))) ?>
                                            </span>
                                        <?php endif; ?>
                                        <span class="status status-<?= e($sstatus) ?>" style="position:absolute;top:8px;right:8px;font-size:0.7rem;">
                                            <?= e(ucfirst($sstatus)) ?>
                                        </span>
                                    </div>

                                    <div class="open-sow-body">
                                        <strong style="font-size:0.96rem;"><?= e($sname) ?></strong>
                                        <small style="color:var(--muted);font-size:0.78rem;">Tag <?= e($stag !== '' ? $stag : '—') ?></small>
                                        <div class="open-sow-foot">
                                            <span class="open-sow-state" data-open-sow-state><?= $isPicked ? '● Selected' : '○ Pick sow' ?></span>
                                            <span style="display:flex;gap:0.45rem;">
                                                <a href="<?= e(url('/sows/edit.php?id=' . rawurlencode($sid))) ?>" class="text-link" onclick="event.stopPropagation();">Edit</a>
                                                <a href="<?= e(url('/sows/view.php?id=' . rawurlencode($sid))) ?>" class="text-link" onclick="event.stopPropagation();">View</a>
                                            </span>
                                        </div>
                                    </div>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($errors['sow_id'])): ?>
                        <small class="field-error" style="display:block;margin-top:0.35rem;"><?= e($errors['sow_id']) ?></small>
                    <?php endif; ?>
                </div>

                <!-- 2. Care Routine -->
                <div class="open-section">
                    <div class="open-section-head">
                        <span class="open-section-kicker">2. Care Activity Type</span>
                    </div>

                    <div class="open-routine-grid">
                        <?php foreach ($activityOptions as $key => [$label, $desc, $dotColor]):
                            $checked = $values['activity_type'] === $key;
                        ?>
                            <label class="open-routine-tile <?= $checked ? 'is-selected' : '' ?>" data-open-routine>
                                <input type="radio" name="activity_type" value="<?= e($key) ?>" data-label="<?= e($label) ?>" <?= $checked ? 'checked' : '' ?>>
                                <span class="open-routine-dot" style="background:<?= e($dotColor) ?>;"></span>
                                <span style="display:grid;gap:0.12rem;">
                                    <strong style="font-size:0.9rem;"><?= e($label) ?></strong>
                                    <small style="font-size:0.74rem;color:var(--muted);line-height:1.35;"><?= e($desc) ?></small>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <?php if (!empty($errors['activity_type'])): ?>
                        <small class="field-error" style="display:block;margin-top:0.35rem;"><?= e($errors['activity_type']) ?></small>
                    <?php endif; ?>
                </div>

                <!-- 3. Date, After Saving & Notes -->
                <div class="open-section">
                    <div class="open-section-head">
                        <span class="open-section-kicker">3. Date, Notes &amp; After Saving</span>
                    </div>

                    <div class="form-grid" style="margin-bottom:1rem;">
                        <div>
                            <label for="openCareDate">Scheduled date <span class="req-badge">*</span></label>
                            <input id="openCareDate" type="date" name="scheduled_date" value="<?= e($values['scheduled_date']) ?>" required>
                            <?php if (!empty($errors['scheduled_date'])): ?>
                                <small class="field-error" style="display:block;margin-top:0.3rem;"><?= e($errors['scheduled_date']) ?></small>
                            <?php endif; ?>
                        </div>

                        <div>
                            <label style="display:block;margin-bottom:0.35rem;">After saving</label>
                            <div class="open-flow-group">
                                <label class="open-flow-btn <?= $values['after_save'] === 'list' ? 'is-active' : '' ?>" data-open-flow>
                                    <input type="radio" name="after_save" value="list" <?= $values['after_save'] === 'list' ? 'checked' : '' ?>>
                                    <span>Care List</span>
                                </label>
                                <label class="open-flow-btn <?= $values['after_save'] === 'another' ? 'is-active' : '' ?>" data-open-flow>
                                    <input type="radio" name="after_save" value="another" <?= $values['after_save'] === 'another' ? 'checked' : '' ?>>
                                    <span>Schedule Another</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label for="openCareNotes">Care notes <small style="font-weight:400;color:var(--muted);">(optional)</small></label>
                        <textarea id="openCareNotes" name="notes" rows="3" maxlength="1000" placeholder="Dosage, batch number, or reminders..."><?= e($values['notes']) ?></textarea>
                    </div>
                </div>

                <div class="form-actions" style="border-top:1px solid var(--line);padding-top:1.2rem;margin-top:1.35rem;">
                    <button class="button" type="submit">Save care schedule</button>
                    <a class="button button-secondary" href="<?= e(url('/care/index.php')) ?>">Cancel</a>
                </div>
            </form>
        </div>

        <!-- Live Preview -->
        <aside class="open-preview-card" aria-label="Live schedule preview">
            <div class="open-preview-hero">
                <img id="openPreviewImg" src="<?= e($initSowPhoto) ?>" alt="Sow preview" style="display:<?= $initSowPhoto !== '' ? 'block' : 'none' ?>;">
                <span id="openPreviewAvatar" class="animal-avatar large" style="display:<?= $initSowPhoto !== '' ? 'none' : 'grid' ?>;width:72px;height:72px;font-size:1.85rem;">
                    <?= e(strtoupper(mb_substr($initSowName, 0, 1))) ?>
                </span>
                <span id="openPreviewBadge" class="open-preview-badge <?= $values['scheduled_date'] < $today ? 'is-overdue' : '' ?>">
                    <?= e($values['scheduled_date'] < $today ? 'Overdue' : 'Upcoming') ?>
                </span>
            </div>

            <div style="padding:1.2rem 1.3rem;">
                <small style="display:block;font-size:0.72rem;font-weight:800;letter-spacing:0.08em;text-transform:uppercase;color:var(--muted);">
                    Live Schedule Preview
                </small>
                <h2 id="openPreviewActivity" style="margin:0.2rem 0 0.25rem;font-size:1.3rem;"><?= e($initActLabel) ?></h2>
                <p id="openPreviewSow" style="margin:0 0 0.2rem;font-size:0.9rem;">
                    <strong><?= e($initSowName) ?></strong> · <span style="color:var(--muted);"><?= e($initSowTag) ?></span>
                </p>
                <p id="openPreviewDate" style="margin:0 0 0.75rem;font-size:0.82rem;color:var(--muted);">
                    Scheduled for <?= e($values['scheduled_date']) ?>
                </p>
                <div style="padding:0.7rem 0.85rem;border-radius:12px;background:var(--cream);border:1px solid var(--line);font-size:0.82rem;color:var(--muted);">
                    <span id="openPreviewNotes"><?= $values['notes'] !== '' ? e($values['notes']) : 'No care notes added yet.' ?></span>
                </div>
            </div>
        </aside>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const sowCards = Array.from(document.querySelectorAll('[data-open-sow]'));
    const routineTiles = Array.from(document.querySelectorAll('[data-open-routine]'));
    const flowBtns = Array.from(document.querySelectorAll('[data-open-flow]'));
    const searchInput = document.getElementById('openSowSearch');
    const dateInput = document.getElementById('openCareDate');
    const notesInput = document.getElementById('openCareNotes');
    const todayStr = <?= json_encode($today) ?>;

    const selectedSowBadge = document.getElementById('openSelectedSowBadge');
    const previewActivity = document.getElementById('openPreviewActivity');
    const previewSow = document.getElementById('openPreviewSow');
    const previewDate = document.getElementById('openPreviewDate');
    const previewNotes = document.getElementById('openPreviewNotes');
    const previewAvatar = document.getElementById('openPreviewAvatar');
    const previewImg = document.getElementById('openPreviewImg');
    const previewBadge = document.getElementById('openPreviewBadge');

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function syncOpenUI() {
        const checkedSow = document.querySelector('input[name="sow_id"]:checked');
        const sowName = checkedSow ? (checkedSow.getAttribute('data-name') || 'Sow') : 'Choose a sow';
        const sowTag = checkedSow ? (checkedSow.getAttribute('data-tag') || 'Tag —') : 'Tag —';
        const sowPhoto = checkedSow ? (checkedSow.getAttribute('data-photo') || '') : '';

        sowCards.forEach(card => {
            const input = card.querySelector('input[type="radio"]');
            const picked = Boolean(input && input.checked);
            card.classList.toggle('is-selected', picked);
            const stateEl = card.querySelector('[data-open-sow-state]');
            if (stateEl) stateEl.textContent = picked ? '● Selected' : '○ Pick sow';
        });
        if (selectedSowBadge) selectedSowBadge.textContent = sowName;

        const checkedRoutine = document.querySelector('input[name="activity_type"]:checked');
        const routineLabel = checkedRoutine ? (checkedRoutine.getAttribute('data-label') || 'Vaccination') : 'Vaccination';

        routineTiles.forEach(tile => {
            const input = tile.querySelector('input[type="radio"]');
            tile.classList.toggle('is-selected', Boolean(input && input.checked));
        });

        flowBtns.forEach(btn => {
            const input = btn.querySelector('input[type="radio"]');
            btn.classList.toggle('is-active', Boolean(input && input.checked));
        });

        const schedDate = dateInput?.value || todayStr;
        const notesVal = (notesInput?.value || '').trim();

        previewActivity.textContent = routineLabel;
        previewSow.innerHTML = '<strong>' + escapeHtml(sowName) + '</strong> · <span style="color:var(--muted);">' + escapeHtml(sowTag) + '</span>';
        previewDate.textContent = 'Scheduled for ' + schedDate;
        previewNotes.textContent = notesVal || 'No care notes added yet.';

        const isOverdue = schedDate < todayStr;
        previewBadge.textContent = isOverdue ? 'Overdue' : 'Upcoming';
        previewBadge.classList.toggle('is-overdue', isOverdue);

        if (sowPhoto) {
            previewImg.src = sowPhoto;
            previewImg.style.display = 'block';
            previewAvatar.style.display = 'none';
        } else {
            previewImg.src = '';
            previewImg.style.display = 'none';
            previewAvatar.style.display = 'grid';
            previewAvatar.textContent = (sowName ? sowName.charAt(0) : 'S').toUpperCase();
        }
    }

    sowCards.forEach(card => card.querySelector('input[type="radio"]')?.addEventListener('change', syncOpenUI));
    routineTiles.forEach(tile => tile.querySelector('input[type="radio"]')?.addEventListener('change', syncOpenUI));
    flowBtns.forEach(btn => btn.querySelector('input[type="radio"]')?.addEventListener('change', syncOpenUI));

    searchInput?.addEventListener('input', function () {
        const q = (searchInput.value || '').trim().toLowerCase();
        sowCards.forEach(card => {
            const hay = card.getAttribute('data-search') || '';
            card.style.display = (q === '' || hay.includes(q)) ? '' : 'none';
        });
    });

    dateInput?.addEventListener('input', syncOpenUI);
    notesInput?.addEventListener('input', syncOpenUI);

    syncOpenUI();
});
</script>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>