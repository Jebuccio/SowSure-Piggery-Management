<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_auth();

$userId = auth_user_id();
$token = access_token();
$today = manila_today();

$sows = [];
try {
    $rawSows = $supabase->select(
        'sows',
        [
            'select'      => 'id,name,tag_number,status,photo_url',
            'owner_id'    => 'eq.' . $userId,
            'archived_at' => 'is.null',
            'order'       => 'name.asc',
        ],
        $token
    );
    $sows = is_array($rawSows) ? $rawSows : [];
} catch (Throwable $exception) {
    error_log('Load sows for breeding failed: ' . $exception->getMessage());
    $sows = [];
}

$sowMap = [];
foreach ($sows as $s) {
    if (!empty($s['id'])) {
        $sowMap[(string) $s['id']] = $s;
    }
}

$selectedSow = clean_text($_GET['sow_id'] ?? '', 64);
if ($selectedSow === '' && !empty($sows)) {
    $selectedSow = (string) ($sows[0]['id'] ?? '');
}

$errors = [];
$values = [
    'sow_id'        => $selectedSow,
    'breeding_date' => $today,
    'notes'         => '',
];

if (method_is('POST')) {
    verify_csrf();
    $values['sow_id']        = clean_text($_POST['sow_id'] ?? '', 64);
    $values['breeding_date'] = clean_text($_POST['breeding_date'] ?? '', 10);
    $values['notes']         = mb_substr(trim((string) ($_POST['notes'] ?? '')), 0, 2000);

    if ($values['sow_id'] === '' || !isset($sowMap[$values['sow_id']])) {
        $errors['sow_id'] = 'Choose one of your active sows.';
    }
    if (!valid_iso_date($values['breeding_date'])) {
        $errors['breeding_date'] = 'Enter a valid breeding date.';
    }

    if (!$errors) {
        try {
            $supabase->insert(
                'breeding_records',
                [
                    'owner_id'      => $userId,
                    'sow_id'        => $values['sow_id'],
                    'breeding_date' => $values['breeding_date'],
                    'notes'         => $values['notes'] !== '' ? $values['notes'] : null,
                ],
                $token
            );
            flash('success', 'Breeding saved. Expected farrowing: ' . format_date(expected_farrowing_date($values['breeding_date'])) . '.');
            redirect('/sows/view.php?id=' . rawurlencode($values['sow_id']));
        } catch (Throwable $exception) {
            error_log('Create breeding failed: ' . $exception->getMessage());
            $errors['form'] = friendly_data_error($exception, 'We could not save this breeding record.');
        }
    }
}

$activeSow = $sowMap[$values['sow_id']] ?? null;
$initName = $activeSow ? (string) ($activeSow['name'] ?? 'Sow') : 'Choose a sow';
$initTag = ($activeSow && !empty($activeSow['tag_number'])) ? 'Tag ' . (string) $activeSow['tag_number'] : 'Tag —';
$initPhoto = ($activeSow && !empty($activeSow['photo_url'])) ? (string) $activeSow['photo_url'] : '';
$initFarrowIso = valid_iso_date($values['breeding_date']) ? expected_farrowing_date($values['breeding_date']) : '';
$initFarrowFmt = $initFarrowIso !== '' ? format_date($initFarrowIso, 'M j, Y') : 'Choose a date';

$pageTitle = 'Add breeding record';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<style>
@keyframes breedRise {
    0% { opacity: 0; transform: translateY(16px) scale(0.988); }
    100% { opacity: 1; transform: translateY(0) scale(1); }
}
.breed-create-shell {
    max-width: 1240px;
    margin: 0 auto;
    animation: breedRise 0.48s cubic-bezier(0.22, 1, 0.36, 1) both;
}
.breed-create-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.65fr) minmax(300px, 0.85fr);
    gap: 1.75rem;
    align-items: start;
}
@media (max-width: 980px) {
    .breed-create-grid { grid-template-columns: 1fr; }
}
.breed-step {
    padding-top: 1.35rem;
    margin-top: 1.35rem;
    border-top: 1px solid var(--line);
}
.breed-step:first-child {
    padding-top: 0;
    margin-top: 0;
    border-top: 0;
}
.breed-step-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    margin-bottom: 0.85rem;
}
.breed-step-kicker {
    font-size: 0.76rem;
    font-weight: 800;
    letter-spacing: 0.09em;
    text-transform: uppercase;
    color: var(--earth);
}
html[data-theme="dark"] .breed-step-kicker { color: #f3c494; }
.breed-picked-pill {
    padding: 0.25rem 0.72rem;
    border-radius: 999px;
    font-size: 0.78rem;
    font-weight: 800;
    background: rgba(47, 122, 80, 0.15);
    border: 1px solid rgba(47, 122, 80, 0.35);
    color: #1f6b43;
}
html[data-theme="dark"] .breed-picked-pill { color: #6ee7b7; }
.breed-sow-search {
    width: 100%;
    min-height: 42px;
    padding: 0.52rem 0.95rem;
    border-radius: 12px;
    border: 1px solid var(--line);
    background: var(--paper);
    color: var(--ink);
    font-size: 0.88rem;
    margin-bottom: 0.85rem;
}
.breed-sow-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(215px, 1fr));
    gap: 0.85rem;
    max-height: 350px;
    overflow-y: auto;
    padding-right: 0.2rem;
}
.breed-sow-card {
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
html[data-theme="dark"] .breed-sow-card { background: #14221b; }
.breed-sow-card:hover {
    transform: translateY(-3px);
    border-color: rgba(47, 122, 80, 0.55);
    box-shadow: 0 12px 24px rgba(0, 0, 0, 0.16);
}
.breed-sow-card.is-selected {
    border-color: #2f7a50;
    background: rgba(47, 122, 80, 0.14);
    box-shadow: 0 8px 22px rgba(47, 122, 80, 0.18);
}
.breed-sow-card input[type="radio"] {
    position: absolute;
    opacity: 0;
    pointer-events: none;
}
.breed-sow-media {
    height: 118px;
    background: linear-gradient(135deg, #214e34 0%, #0f2419 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}
.breed-sow-media img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.38s ease;
}
.breed-sow-card:hover .breed-sow-media img { transform: scale(1.05); }
.breed-sow-body {
    padding: 0.78rem 0.88rem;
}
.breed-preview-aside {
    position: sticky;
    top: 1.5rem;
    border-radius: 20px;
    overflow: hidden;
    border: 1px solid var(--line);
    background: var(--paper);
    box-shadow: 0 14px 32px rgba(0, 0, 0, 0.14);
}
html[data-theme="dark"] .breed-preview-aside { background: #14221b; }
.breed-preview-hero {
    position: relative;
    height: 180px;
    background: linear-gradient(135deg, #1d4e34 0%, #0d2318 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}
.breed-preview-hero img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.breed-farrow-highlight {
    padding: 0.85rem 0.95rem;
    border-radius: 13px;
    background: rgba(47, 122, 80, 0.14);
    border: 1px solid rgba(47, 122, 80, 0.32);
    margin: 0.75rem 0;
}
.breed-farrow-highlight small {
    display: block;
    font-size: 0.7rem;
    font-weight: 800;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: var(--muted);
}
.breed-farrow-highlight strong {
    display: block;
    font-size: 1.15rem;
    color: #52b07b;
    margin-top: 0.15rem;
}
</style>

<div class="breed-create-shell">
    <a class="back-link" href="<?= e(url('/breeding/index.php')) ?>">&larr; Back to breeding records</a>

    <div class="page-heading" style="margin-bottom:1.4rem;">
        <div>
            <span class="eyebrow">Breeding &amp; Gestation</span>
            <h1>Add breeding record</h1>
            <p>Expected farrowing is automatically set to breeding date + 114 calendar days.</p>
        </div>
    </div>

    <?php if (!$sows): ?>
        <section class="empty-state card">
            <h2>Add an active sow first</h2>
            <p>A breeding record must be linked to one of your active sows.</p>
            <a class="button" href="<?= e(url('/sows/create.php')) ?>">+ Add sow</a>
        </section>
    <?php else: ?>
        <div class="breed-create-grid">
            <div>
                <?php if (isset($errors['form'])): ?>
                    <div class="form-alert" role="alert"><?= e($errors['form']) ?></div>
                <?php endif; ?>

                <form method="post" class="stack-form" style="gap:0;" novalidate>
                    <?= csrf_field() ?>

                    <div class="breed-step">
                        <div class="breed-step-head">
                            <span class="breed-step-kicker">1. Select Sow</span>
                            <span class="breed-picked-pill" id="breedPickedBadge"><?= e($initName) ?></span>
                        </div>

                        <input type="search" id="breedSowSearch" class="breed-sow-search" placeholder="Search sow name or tag number...">

                        <div class="breed-sow-grid" id="breedSowGrid">
                            <?php foreach ($sows as $sow):
                                $sid = (string) ($sow['id'] ?? '');
                                $sname = (string) ($sow['name'] ?? 'Sow');
                                $stag = (string) ($sow['tag_number'] ?? '');
                                $sphoto = (string) ($sow['photo_url'] ?? '');
                                $picked = $values['sow_id'] === $sid;
                                $hay = strtolower($sname . ' ' . $stag);
                            ?>
                                <label class="breed-sow-card <?= $picked ? 'is-selected' : '' ?>" data-breed-sow data-search="<?= e($hay) ?>">
                                    <input type="radio"
                                           name="sow_id"
                                           value="<?= e($sid) ?>"
                                           data-name="<?= e($sname) ?>"
                                           data-tag="<?= e($stag !== '' ? 'Tag ' . $stag : 'Tag —') ?>"
                                           data-photo="<?= e($sphoto) ?>"
                                           <?= $picked ? 'checked' : '' ?>>
                                    <div class="breed-sow-media">
                                        <?php if ($sphoto !== ''): ?>
                                            <img src="<?= e($sphoto) ?>" alt="<?= e($sname) ?>">
                                        <?php else: ?>
                                            <span class="animal-avatar" style="width:48px;height:48px;font-size:1.2rem;">
                                                <?= e(strtoupper(mb_substr($sname, 0, 1))) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="breed-sow-body">
                                        <strong style="display:block;font-size:0.96rem;"><?= e($sname) ?></strong>
                                        <small style="color:var(--muted);font-size:0.78rem;">Tag <?= e($stag !== '' ? $stag : '—') ?></small>
                                    </div>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <?php if (isset($errors['sow_id'])): ?>
                            <small class="field-error" style="display:block;margin-top:0.35rem;"><?= e($errors['sow_id']) ?></small>
                        <?php endif; ?>
                    </div>

                    <div class="breed-step">
                        <div class="breed-step-head">
                            <span class="breed-step-kicker">2. Breeding Date &amp; Notes</span>
                        </div>

                        <label style="margin-bottom:1rem;">Breeding date <span class="req-badge">*</span>
                            <input id="breedDateInput" type="date" name="breeding_date" value="<?= e($values['breeding_date']) ?>" required data-breeding-date>
                            <?php if (isset($errors['breeding_date'])): ?>
                                <small class="field-error"><?= e($errors['breeding_date']) ?></small>
                            <?php endif; ?>
                        </label>

                        <label>Notes <small style="font-weight:400;color:var(--muted);">(optional)</small>
                            <textarea id="breedNotesInput" name="notes" rows="4" maxlength="2000" placeholder="Breeding method, boar reference, or observations"><?= e($values['notes']) ?></textarea>
                        </label>
                    </div>

                    <div class="form-actions" style="border-top:1px solid var(--line);padding-top:1.2rem;margin-top:1.35rem;">
                        <button class="button" type="submit">Save breeding</button>
                        <a class="button button-ghost" href="<?= e(url('/breeding/index.php')) ?>">Cancel</a>
                    </div>
                </form>
            </div>

            <aside class="breed-preview-aside" aria-label="Live breeding preview">
                <div class="breed-preview-hero">
                    <img id="breedPreviewImg" src="<?= e($initPhoto) ?>" alt="Sow preview" style="display:<?= $initPhoto !== '' ? 'block' : 'none' ?>;">
                    <span id="breedPreviewAvatar" class="animal-avatar large" style="display:<?= $initPhoto !== '' ? 'none' : 'grid' ?>;width:72px;height:72px;font-size:1.85rem;">
                        <?= e(strtoupper(mb_substr($initName, 0, 1))) ?>
                    </span>
                </div>

                <div style="padding:1.2rem 1.3rem;">
                    <small style="display:block;font-size:0.72rem;font-weight:800;letter-spacing:0.08em;text-transform:uppercase;color:var(--muted);">
                        Gestation Preview
                    </small>
                    <h2 id="breedPreviewSow" style="margin:0.2rem 0 0.15rem;font-size:1.3rem;"><?= e($initName) ?></h2>
                    <p id="breedPreviewTag" style="margin:0;font-size:0.86rem;color:var(--muted);"><?= e($initTag) ?></p>

                    <div class="breed-farrow-highlight">
                        <small>Expected Farrowing (+114 Days)</small>
                        <strong id="breedPreviewFarrow" data-farrowing-preview><?= e($initFarrowFmt) ?></strong>
                    </div>

                    <p style="margin:0 0 0.65rem;font-size:0.82rem;color:var(--muted);">
                        Breeding date: <strong id="breedPreviewDate"><?= e($values['breeding_date']) ?></strong>
                    </p>
                    <div style="padding:0.7rem 0.85rem;border-radius:12px;background:var(--cream);border:1px solid var(--line);font-size:0.82rem;color:var(--muted);">
                        <span id="breedPreviewNotes"><?= $values['notes'] !== '' ? e($values['notes']) : 'No breeding notes added yet.' ?></span>
                    </div>
                </div>
            </aside>
        </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const sowCards = Array.from(document.querySelectorAll('[data-breed-sow]'));
    const searchInput = document.getElementById('breedSowSearch');
    const dateInput = document.getElementById('breedDateInput');
    const notesInput = document.getElementById('breedNotesInput');
    const pickedBadge = document.getElementById('breedPickedBadge');
    const previewSow = document.getElementById('breedPreviewSow');
    const previewTag = document.getElementById('breedPreviewTag');
    const previewDate = document.getElementById('breedPreviewDate');
    const previewFarrow = document.getElementById('breedPreviewFarrow');
    const previewNotes = document.getElementById('breedPreviewNotes');
    const previewImg = document.getElementById('breedPreviewImg');
    const previewAvatar = document.getElementById('breedPreviewAvatar');

    function calcFarrowing(isoStr) {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(isoStr)) return 'Choose a date';
        const parts = isoStr.split('-').map(Number);
        const dt = new Date(Date.UTC(parts[0], parts[1] - 1, parts[2]));
        dt.setUTCDate(dt.getUTCDate() + 114);
        return dt.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric', timeZone: 'UTC' });
    }

    function syncBreedUI() {
        const checked = document.querySelector('input[name="sow_id"]:checked');
        const name = checked ? (checked.getAttribute('data-name') || 'Sow') : 'Choose a sow';
        const tag = checked ? (checked.getAttribute('data-tag') || 'Tag —') : 'Tag —';
        const photo = checked ? (checked.getAttribute('data-photo') || '') : '';

        sowCards.forEach(c => {
            const inp = c.querySelector('input[type="radio"]');
            c.classList.toggle('is-selected', Boolean(inp && inp.checked));
        });

        if (pickedBadge) pickedBadge.textContent = name;
        if (previewSow) previewSow.textContent = name;
        if (previewTag) previewTag.textContent = tag;

        const bDate = dateInput?.value || '';
        if (previewDate) previewDate.textContent = bDate || '—';
        if (previewFarrow) previewFarrow.textContent = calcFarrowing(bDate);

        const notes = (notesInput?.value || '').trim();
        if (previewNotes) previewNotes.textContent = notes || 'No breeding notes added yet.';

        if (photo) {
            previewImg.src = photo;
            previewImg.style.display = 'block';
            previewAvatar.style.display = 'none';
        } else {
            previewImg.src = '';
            previewImg.style.display = 'none';
            previewAvatar.style.display = 'grid';
            previewAvatar.textContent = (name ? name.charAt(0) : 'S').toUpperCase();
        }
    }

    sowCards.forEach(c => c.querySelector('input[type="radio"]')?.addEventListener('change', syncBreedUI));
    searchInput?.addEventListener('input', function () {
        const q = (searchInput.value || '').trim().toLowerCase();
        sowCards.forEach(c => {
            const hay = c.getAttribute('data-search') || '';
            c.style.display = (q === '' || hay.includes(q)) ? '' : 'none';
        });
    });
    dateInput?.addEventListener('input', syncBreedUI);
    notesInput?.addEventListener('input', syncBreedUI);
    syncBreedUI();
});
</script>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>