<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_auth();

$userId = auth_user_id();
$token = access_token();
$today = manila_today();
$activityId = clean_text($_GET['id'] ?? $_POST['id'] ?? '', 64);

if ($activityId === '') {
    flash('error', 'Missing care activity ID.');
    redirect('/care/index.php');
}

$activityOptions = [
    'vaccination'  => ['Vaccination', 'Preventive shots & immunity', '#2f7a50'],
    'vitamins'     => ['Vitamins', 'Iron, B-complex & supplements', '#d97706'],
    'deworming'    => ['Deworming', 'Parasite control & treatment', '#16a34a'],
    'health_check' => ['Health check', 'Routine vet & herd inspection', '#0ea5e9'],
    'other'        => ['Other care', 'Farrowing prep & special care', '#e11d48'],
];

$activity = null;
$sows = [];
$errors = [];

try {
    $actRows = $supabase->select(
        'care_activities',
        [
            'select'   => 'id,sow_id,activity_type,scheduled_date,completed_at,notes',
            'id'       => 'eq.' . $activityId,
            'owner_id' => 'eq.' . $userId,
            'limit'    => 1,
        ],
        $token
    );
    $activity = is_array($actRows) && !empty($actRows[0]) ? $actRows[0] : null;

    $sowRows = $supabase->select(
        'sows',
        [
            'select'      => 'id,name,tag_number,status,notes,photo_url',
            'owner_id'    => 'eq.' . $userId,
            'archived_at' => 'is.null',
            'order'       => 'name.asc',
        ],
        $token
    );
    $sows = is_array($sowRows) ? $sowRows : [];
} catch (Throwable $exception) {
    error_log('Load care edit failed: ' . $exception->getMessage());
    flash('error', friendly_data_error($exception, 'We could not load this care activity.'));
    redirect('/care/index.php');
}

if ($activity === null) {
    flash('error', 'Care activity not found.');
    redirect('/care/index.php');
}

$sowMap = [];
foreach ($sows as $sow) {
    if (!empty($sow['id'])) {
        $sowMap[(string) $sow['id']] = $sow;
    }
}

$values = [
    'sow_id'         => (string) ($activity['sow_id'] ?? ''),
    'activity_type'  => (string) ($activity['activity_type'] ?? 'vaccination'),
    'scheduled_date' => (string) ($activity['scheduled_date'] ?? $today),
    'notes'          => (string) ($activity['notes'] ?? ''),
    'completed'      => !empty($activity['completed_at']),
];

if (method_is('POST')) {
    verify_csrf();

    $values['sow_id']         = clean_text($_POST['sow_id'] ?? '', 64);
    $values['activity_type']  = clean_text($_POST['activity_type'] ?? 'vaccination', 30);
    $values['scheduled_date'] = clean_text($_POST['scheduled_date'] ?? $today, 10);
    $values['notes']          = mb_substr(trim((string) ($_POST['notes'] ?? '')), 0, 1000);
    $values['completed']      = !empty($_POST['completed']);

    if ($values['sow_id'] === '' || !isset($sowMap[$values['sow_id']])) {
        $errors['sow_id'] = 'Select a registered sow card to assign this activity.';
    }
    if (!isset($activityOptions[$values['activity_type']])) {
        $errors['activity_type'] = 'Choose a valid care routine.';
    }
    if (!valid_iso_date($values['scheduled_date'])) {
        $errors['scheduled_date'] = 'Enter a valid scheduled date.';
    }

    if (!$errors) {
        try {
            $completedAt = $values['completed']
                ? (!empty($activity['completed_at']) ? (string) $activity['completed_at'] : gmdate('c'))
                : null;

            $supabase->update(
                'care_activities',
                [
                    'id'       => 'eq.' . $activityId,
                    'owner_id' => 'eq.' . $userId,
                ],
                [
                    'sow_id'         => $values['sow_id'],
                    'activity_type'  => $values['activity_type'],
                    'scheduled_date' => $values['scheduled_date'],
                    'notes'          => $values['notes'] !== '' ? $values['notes'] : null,
                    'completed_at'   => $completedAt,
                ],
                $token
            );

            flash('success', 'Care activity updated.');
            redirect('/care/index.php');
        } catch (Throwable $exception) {
            error_log('Update care activity failed: ' . $exception->getMessage());
            $errors['form'] = friendly_data_error($exception, 'We could not update this care activity.');
        }
    }
}

$selectedSow = $sowMap[$values['sow_id']] ?? null;
$initSowName = $selectedSow ? (string) ($selectedSow['name'] ?? 'Sow') : 'Choose a sow';
$initSowTag = ($selectedSow && !empty($selectedSow['tag_number'])) ? 'Tag ' . (string) $selectedSow['tag_number'] : 'Tag —';
$initSowPhoto = ($selectedSow && !empty($selectedSow['photo_url'])) ? (string) $selectedSow['photo_url'] : '';
$initActLabel = $activityOptions[$values['activity_type']][0] ?? 'Vaccination';

$pageTitle = 'Edit care activity';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<style>
@keyframes careEditRise {
    0% {
        opacity: 0;
        transform: translateY(18px) scale(0.985);
    }
    100% {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

.care-edit-shell {
    position: relative;
    max-width: 1200px;
    margin: 0 auto;
    animation: careEditRise 0.5s cubic-bezier(0.22, 1, 0.36, 1) both;
}
.care-edit-shell::before {
    content: "";
    position: fixed;
    inset: -18% -10% auto auto;
    width: 500px;
    height: 500px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(47, 122, 80, 0.13), transparent 70%);
    pointer-events: none;
    z-index: 0;
}
.care-edit-grid {
    position: relative;
    z-index: 1;
    display: grid;
    grid-template-columns: minmax(0, 1.55fr) minmax(310px, 0.85fr);
    gap: 1.5rem;
    align-items: start;
}
@media (max-width: 960px) {
    .care-edit-grid {
        grid-template-columns: 1fr;
    }
}
.edit-glass-card {
    border-radius: 22px;
    border: 1px solid rgba(120, 165, 140, 0.24);
    background: rgba(255, 255, 255, 0.88);
    backdrop-filter: blur(14px);
    box-shadow: 0 18px 42px rgba(9, 24, 17, 0.08);
    padding: clamp(1.35rem, 3vw, 2rem);
}
html[data-theme="dark"] .edit-glass-card {
    background: rgba(16, 29, 23, 0.82);
    border-color: rgba(82, 176, 123, 0.22);
    box-shadow: 0 22px 48px rgba(0, 0, 0, 0.36);
}
.edit-step {
    padding-top: 1.35rem;
    margin-top: 1.35rem;
    border-top: 1px solid var(--line);
}
.edit-step:first-of-type {
    padding-top: 0;
    margin-top: 0;
    border-top: 0;
}
.edit-step-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    flex-wrap: wrap;
    margin-bottom: 0.9rem;
}
.edit-step-label {
    font-size: 0.75rem;
    font-weight: 800;
    letter-spacing: 0.09em;
    text-transform: uppercase;
    color: var(--earth);
}
html[data-theme="dark"] .edit-step-label {
    color: #f3c494;
}
.edit-picked-pill {
    padding: 0.26rem 0.75rem;
    border-radius: 999px;
    font-size: 0.78rem;
    font-weight: 800;
    background: rgba(47, 122, 80, 0.16);
    border: 1px solid rgba(47, 122, 80, 0.35);
    color: #1f6b43;
}
html[data-theme="dark"] .edit-picked-pill {
    color: #6ee7b7;
}

.edit-sow-box {
    border-radius: 18px;
    border: 1px solid var(--line);
    background: var(--cream);
    padding: 0.9rem;
}
html[data-theme="dark"] .edit-sow-box {
    background: rgba(11, 20, 16, 0.72);
}
.edit-sow-search {
    width: 100%;
    min-height: 40px;
    padding: 0.5rem 0.9rem;
    border-radius: 12px;
    border: 1px solid var(--line);
    background: var(--paper);
    color: var(--ink);
    font-size: 0.86rem;
    margin-bottom: 0.8rem;
}
.edit-sow-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(210px, 1fr));
    gap: 0.75rem;
    max-height: 320px;
    overflow-y: auto;
}
.edit-sow-card {
    position: relative;
    border-radius: 15px;
    border: 1.5px solid var(--line);
    background: var(--paper);
    overflow: hidden;
    cursor: pointer;
    display: flex;
    flex-direction: column;
    transition: transform 0.22s cubic-bezier(0.22, 1, 0.36, 1), border-color 0.2s ease, box-shadow 0.22s ease;
}
html[data-theme="dark"] .edit-sow-card {
    background: #15241d;
}
.edit-sow-card:hover {
    transform: translateY(-3px);
    border-color: rgba(47, 122, 80, 0.5);
}
.edit-sow-card.is-selected {
    border-color: #2f7a50;
    background: rgba(47, 122, 80, 0.16);
    box-shadow: 0 8px 20px rgba(47, 122, 80, 0.16);
}
.edit-sow-card input[type="radio"] {
    position: absolute;
    opacity: 0;
    pointer-events: none;
}
.edit-sow-media {
    position: relative;
    height: 98px;
    background: linear-gradient(135deg, #214e34 0%, #11291c 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}
.edit-sow-media img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.35s ease;
}
.edit-sow-card:hover .edit-sow-media img {
    transform: scale(1.05);
}
.edit-sow-body {
    padding: 0.72rem 0.85rem;
}

.edit-routine-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 0.7rem;
}
.edit-routine-tile {
    position: relative;
    display: flex;
    align-items: flex-start;
    gap: 0.65rem;
    padding: 0.8rem 0.9rem;
    border-radius: 14px;
    border: 1.5px solid var(--line);
    background: var(--cream);
    cursor: pointer;
    transition: transform 0.2s ease, border-color 0.2s ease, background 0.2s ease;
}
html[data-theme="dark"] .edit-routine-tile {
    background: #122019;
}
.edit-routine-tile input[type="radio"] {
    position: absolute;
    opacity: 0;
    pointer-events: none;
}
.edit-routine-tile.is-selected {
    border-color: #2f7a50;
    background: rgba(47, 122, 80, 0.15);
}
.edit-dot {
    width: 11px;
    height: 11px;
    border-radius: 50%;
    margin-top: 0.28rem;
    flex-shrink: 0;
}

.edit-preview-aside {
    position: sticky;
    top: 1.5rem;
    border-radius: 22px;
    overflow: hidden;
    border: 1px solid rgba(120, 165, 140, 0.26);
    background: rgba(255, 255, 255, 0.9);
    backdrop-filter: blur(14px);
    box-shadow: 0 20px 44px rgba(0, 0, 0, 0.14);
}
html[data-theme="dark"] .edit-preview-aside {
    background: rgba(17, 31, 24, 0.88);
}
.edit-preview-hero {
    position: relative;
    height: 170px;
    background: linear-gradient(135deg, #1b4932 0%, #0d2419 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}
.edit-preview-hero img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.edit-preview-pill {
    position: absolute;
    top: 12px;
    right: 12px;
    padding: 0.28rem 0.72rem;
    border-radius: 999px;
    font-size: 0.74rem;
    font-weight: 800;
    background: rgba(16, 29, 23, 0.78);
    color: #86efac;
    border: 1px solid rgba(134, 239, 172, 0.28);
}
.edit-preview-pill.is-overdue {
    color: #fca5a5;
    border-color: rgba(252, 165, 165, 0.35);
}
.edit-preview-pill.is-done {
    color: #6ee7b7;
}
</style>

<div class="care-edit-shell">
    <a class="back-link" href="<?= e(url('/care/index.php')) ?>">&larr; Back to care activities</a>

    <div class="page-heading" style="margin-bottom:1.5rem;">
        <div>
            <span class="eyebrow">Herd Care Studio</span>
            <h1>Edit care activity</h1>
            <p>Update the sow, care routine, schedule date, or completion status.</p>
        </div>
    </div>

    <div class="care-edit-grid">
        <section class="edit-glass-card">
            <?php if (!empty($errors['form'])): ?>
                <div class="form-alert" role="alert"><?= e($errors['form']) ?></div>
            <?php endif; ?>

            <form method="post" class="stack-form" style="gap:0;" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= e($activityId) ?>">

                <!-- 1. Sow -->
                <div class="edit-step">
                    <div class="edit-step-head">
                        <span class="edit-step-label">01 · Registered Sows</span>
                        <span class="edit-picked-pill" id="editPickedBadge"><?= e($initSowName) ?></span>
                    </div>

                    <div class="edit-sow-box">
                        <input type="search" id="editSowSearch" class="edit-sow-search" placeholder="Search registered sows by name or tag...">
                        <div class="edit-sow-grid" id="editSowGrid">
                            <?php foreach ($sows as $sow):
                                $sid = (string) ($sow['id'] ?? '');
                                $sname = (string) ($sow['name'] ?? 'Sow');
                                $stag = (string) ($sow['tag_number'] ?? '');
                                $sphoto = (string) ($sow['photo_url'] ?? '');
                                $isPicked = $values['sow_id'] === $sid;
                                $hay = strtolower($sname . ' ' . $stag);
                            ?>
                                <label class="edit-sow-card <?= $isPicked ? 'is-selected' : '' ?>" data-edit-sow data-search="<?= e($hay) ?>">
                                    <input type="radio"
                                           name="sow_id"
                                           value="<?= e($sid) ?>"
                                           data-name="<?= e($sname) ?>"
                                           data-tag="<?= e($stag !== '' ? 'Tag ' . $stag : 'Tag —') ?>"
                                           data-photo="<?= e($sphoto) ?>"
                                           <?= $isPicked ? 'checked' : '' ?>>
                                    <div class="edit-sow-media">
                                        <?php if ($sphoto !== ''): ?>
                                            <img src="<?= e($sphoto) ?>" alt="<?= e($sname) ?>">
                                        <?php else: ?>
                                            <span class="animal-avatar" style="width:46px;height:46px;font-size:1.15rem;">
                                                <?= e(strtoupper(mb_substr($sname, 0, 1))) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="edit-sow-body">
                                        <strong style="display:block;font-size:0.92rem;"><?= e($sname) ?></strong>
                                        <small style="color:var(--muted);font-size:0.76rem;">Tag <?= e($stag !== '' ? $stag : '—') ?></small>
                                    </div>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php if (!empty($errors['sow_id'])): ?>
                        <small class="field-error" style="display:block;margin-top:0.35rem;"><?= e($errors['sow_id']) ?></small>
                    <?php endif; ?>
                </div>

                <!-- 2. Care Routine -->
                <div class="edit-step">
                    <div class="edit-step-head">
                        <span class="edit-step-label">02 · Care Routine</span>
                    </div>
                    <div class="edit-routine-grid">
                        <?php foreach ($activityOptions as $key => [$label, $desc, $dotColor]):
                            $checked = $values['activity_type'] === $key;
                        ?>
                            <label class="edit-routine-tile <?= $checked ? 'is-selected' : '' ?>" data-edit-routine>
                                <input type="radio" name="activity_type" value="<?= e($key) ?>" data-label="<?= e($label) ?>" <?= $checked ? 'checked' : '' ?>>
                                <span class="edit-dot" style="background:<?= e($dotColor) ?>;"></span>
                                <span style="display:grid;gap:0.12rem;">
                                    <strong style="font-size:0.88rem;"><?= e($label) ?></strong>
                                    <small style="font-size:0.73rem;color:var(--muted);line-height:1.35;"><?= e($desc) ?></small>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <?php if (!empty($errors['activity_type'])): ?>
                        <small class="field-error" style="display:block;margin-top:0.35rem;"><?= e($errors['activity_type']) ?></small>
                    <?php endif; ?>
                </div>

                <!-- 3. Date, Status & Notes -->
                <div class="edit-step">
                    <div class="edit-step-head">
                        <span class="edit-step-label">03 · Schedule &amp; Notes</span>
                    </div>

                    <div class="form-grid" style="margin-bottom:1rem;">
                        <div>
                            <label for="editCareDate">Scheduled date</label>
                            <input id="editCareDate" type="date" name="scheduled_date" value="<?= e($values['scheduled_date']) ?>" required>
                            <?php if (!empty($errors['scheduled_date'])): ?>
                                <small class="field-error" style="display:block;margin-top:0.3rem;"><?= e($errors['scheduled_date']) ?></small>
                            <?php endif; ?>
                        </div>

                        <div style="display:flex;align-items:flex-end;">
                            <label style="display:inline-flex;align-items:center;gap:0.5rem;padding:0.65rem 0.85rem;border-radius:12px;border:1px solid var(--line);background:var(--cream);width:100%;cursor:pointer;margin:0;">
                                <input id="editCareCompleted" type="checkbox" name="completed" value="1" <?= $values['completed'] ? 'checked' : '' ?>>
                                <span style="font-size:0.85rem;font-weight:700;">Mark as completed</span>
                            </label>
                        </div>
                    </div>

                    <div>
                        <label for="editCareNotes">Care notes <small style="font-weight:400;color:var(--muted);">(optional)</small></label>
                        <textarea id="editCareNotes" name="notes" rows="3" maxlength="1000"><?= e($values['notes']) ?></textarea>
                    </div>
                </div>

                <div class="form-actions" style="border-top:1px solid var(--line);padding-top:1.25rem;margin-top:1.35rem;">
                    <button class="button" type="submit">Save changes</button>
                    <a class="button button-secondary" href="<?= e(url('/care/index.php')) ?>">Cancel</a>
                </div>
            </form>
        </section>

        <!-- Live Preview -->
        <aside class="edit-preview-aside" aria-label="Live care schedule preview">
            <div class="edit-preview-hero">
                <img id="editPreviewImg" src="<?= e($initSowPhoto) ?>" alt="Sow preview" style="display:<?= $initSowPhoto !== '' ? 'block' : 'none' ?>;">
                <span id="editPreviewAvatar" class="animal-avatar large" style="display:<?= $initSowPhoto !== '' ? 'none' : 'grid' ?>;width:72px;height:72px;font-size:1.85rem;">
                    <?= e(strtoupper(mb_substr($initSowName, 0, 1))) ?>
                </span>
                <span id="editPreviewPill" class="edit-preview-pill">
                    <?= $values['completed'] ? 'Completed' : ($values['scheduled_date'] < $today ? 'Overdue' : 'Upcoming') ?>
                </span>
            </div>

            <div style="padding:1.25rem 1.35rem;">
                <small style="display:block;font-size:0.72rem;font-weight:800;letter-spacing:0.08em;text-transform:uppercase;color:var(--muted);">
                    Updated Schedule Preview
                </small>
                <h2 id="editPreviewActivity" style="margin:0.2rem 0 0.25rem;font-size:1.32rem;"><?= e($initActLabel) ?></h2>
                <p id="editPreviewSow" style="margin:0 0 0.2rem;font-size:0.9rem;">
                    <strong><?= e($initSowName) ?></strong> · <span style="color:var(--muted);"><?= e($initSowTag) ?></span>
                </p>
                <p id="editPreviewDate" style="margin:0 0 0.8rem;font-size:0.82rem;color:var(--muted);">
                    Scheduled for <?= e($values['scheduled_date']) ?>
                </p>
                <div style="padding:0.75rem 0.85rem;border-radius:12px;background:var(--cream);border:1px solid var(--line);font-size:0.82rem;color:var(--muted);">
                    <span id="editPreviewNotes"><?= $values['notes'] !== '' ? e($values['notes']) : 'No care notes added yet.' ?></span>
                </div>
            </div>
        </aside>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const sowCards = Array.from(document.querySelectorAll('[data-edit-sow]'));
    const routineTiles = Array.from(document.querySelectorAll('[data-edit-routine]'));
    const searchInput = document.getElementById('editSowSearch');
    const dateInput = document.getElementById('editCareDate');
    const doneInput = document.getElementById('editCareCompleted');
    const notesInput = document.getElementById('editCareNotes');
    const todayStr = <?= json_encode($today) ?>;

    const pickedBadge = document.getElementById('editPickedBadge');
    const previewActivity = document.getElementById('editPreviewActivity');
    const previewSow = document.getElementById('editPreviewSow');
    const previewDate = document.getElementById('editPreviewDate');
    const previewNotes = document.getElementById('editPreviewNotes');
    const previewAvatar = document.getElementById('editPreviewAvatar');
    const previewImg = document.getElementById('editPreviewImg');
    const previewPill = document.getElementById('editPreviewPill');

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function syncEditUI() {
        const checkedSow = document.querySelector('input[name="sow_id"]:checked');
        const sowName = checkedSow ? (checkedSow.getAttribute('data-name') || 'Sow') : 'Choose a sow';
        const sowTag = checkedSow ? (checkedSow.getAttribute('data-tag') || 'Tag —') : 'Tag —';
        const sowPhoto = checkedSow ? (checkedSow.getAttribute('data-photo') || '') : '';

        sowCards.forEach(card => {
            const input = card.querySelector('input[type="radio"]');
            card.classList.toggle('is-selected', Boolean(input && input.checked));
        });
        if (pickedBadge) pickedBadge.textContent = sowName;

        const checkedRoutine = document.querySelector('input[name="activity_type"]:checked');
        const routineLabel = checkedRoutine ? (checkedRoutine.getAttribute('data-label') || 'Vaccination') : 'Vaccination';

        routineTiles.forEach(tile => {
            const input = tile.querySelector('input[type="radio"]');
            tile.classList.toggle('is-selected', Boolean(input && input.checked));
        });

        const schedDate = dateInput?.value || todayStr;
        const notesVal = (notesInput?.value || '').trim();
        const isDone = Boolean(doneInput && doneInput.checked);

        previewActivity.textContent = routineLabel;
        previewSow.innerHTML = '<strong>' + escapeHtml(sowName) + '</strong> · <span style="color:var(--muted);">' + escapeHtml(sowTag) + '</span>';
        previewDate.textContent = 'Scheduled for ' + schedDate;
        previewNotes.textContent = notesVal || 'No care notes added yet.';

        previewPill.classList.remove('is-overdue', 'is-done');
        if (isDone) {
            previewPill.textContent = 'Completed';
            previewPill.classList.add('is-done');
        } else if (schedDate < todayStr) {
            previewPill.textContent = 'Overdue';
            previewPill.classList.add('is-overdue');
        } else {
            previewPill.textContent = 'Upcoming';
        }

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

    sowCards.forEach(card => card.querySelector('input[type="radio"]')?.addEventListener('change', syncEditUI));
    routineTiles.forEach(tile => tile.querySelector('input[type="radio"]')?.addEventListener('change', syncEditUI));
    searchInput?.addEventListener('input', function () {
        const q = (searchInput.value || '').trim().toLowerCase();
        sowCards.forEach(card => {
            const hay = card.getAttribute('data-search') || '';
            card.style.display = (q === '' || hay.includes(q)) ? '' : 'none';
        });
    });
    dateInput?.addEventListener('input', syncEditUI);
    doneInput?.addEventListener('change', syncEditUI);
    notesInput?.addEventListener('input', syncEditUI);

    syncEditUI();
});
</script>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>