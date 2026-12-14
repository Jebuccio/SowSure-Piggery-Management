<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_auth();

$id = clean_text($_GET['id'] ?? '', 64);
try {
    $record = find_owned_record('breeding_records', $id, 'id,sow_id,breeding_date,expected_farrowing_date,notes,sows(name,tag_number,photo_url)');
} catch (Throwable $exception) {
    error_log('Find breeding failed: ' . $exception->getMessage());
    $record = null;
}
if (!$record) {
    flash('error', 'That breeding record was not found.');
    redirect('/breeding/index.php');
}

$errors = [];
$values = [
    'breeding_date' => (string) $record['breeding_date'],
    'notes'         => (string) ($record['notes'] ?? ''),
];

if (method_is('POST')) {
    verify_csrf();
    $values['breeding_date'] = clean_text($_POST['breeding_date'] ?? '', 10);
    $values['notes']         = mb_substr(trim((string) ($_POST['notes'] ?? '')), 0, 2000);

    if (!valid_iso_date($values['breeding_date'])) {
        $errors['breeding_date'] = 'Enter a valid breeding date.';
    }
    if (!$errors) {
        try {
            $supabase->update(
                'breeding_records',
                ['id' => 'eq.' . $id, 'owner_id' => 'eq.' . auth_user_id()],
                [
                    'breeding_date' => $values['breeding_date'],
                    'notes'         => $values['notes'] !== '' ? $values['notes'] : null,
                ],
                access_token()
            );
            flash('success', 'Breeding updated. Expected farrowing date was recalculated.');
            redirect('/sows/view.php?id=' . rawurlencode((string) $record['sow_id']));
        } catch (Throwable $exception) {
            error_log('Edit breeding failed: ' . $exception->getMessage());
            $errors['form'] = friendly_data_error($exception, 'We could not update this breeding record.');
        }
    }
}

$sow = is_array($record['sows'] ?? null) ? $record['sows'] : [];
$sowName = (string) ($sow['name'] ?? 'Sow');
$sowTag = (string) ($sow['tag_number'] ?? '');
$sowPhoto = (string) ($sow['photo_url'] ?? '');
$initFarrowIso = valid_iso_date($values['breeding_date']) ? expected_farrowing_date($values['breeding_date']) : '';
$initFarrowFmt = $initFarrowIso !== '' ? format_date($initFarrowIso, 'M j, Y') : 'Choose a date';

$pageTitle = 'Edit breeding record';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<style>
@keyframes breedEditRise {
    0% { opacity: 0; transform: translateY(16px) scale(0.988); }
    100% { opacity: 1; transform: translateY(0) scale(1); }
}
.breed-edit-shell {
    max-width: 1120px;
    margin: 0 auto;
    animation: breedEditRise 0.48s cubic-bezier(0.22, 1, 0.36, 1) both;
}
.breed-edit-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.5fr) minmax(300px, 0.9fr);
    gap: 1.75rem;
    align-items: start;
}
@media (max-width: 920px) {
    .breed-edit-grid { grid-template-columns: 1fr; }
}
.breed-edit-preview {
    position: sticky;
    top: 1.5rem;
    border-radius: 20px;
    overflow: hidden;
    border: 1px solid var(--line);
    background: var(--paper);
    box-shadow: 0 14px 32px rgba(0, 0, 0, 0.14);
}
html[data-theme="dark"] .breed-edit-preview { background: #14221b; }
.breed-edit-hero {
    height: 175px;
    background: linear-gradient(135deg, #1d4e34 0%, #0d2318 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}
.breed-edit-hero img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.breed-edit-farrow-box {
    padding: 0.85rem 0.95rem;
    border-radius: 13px;
    background: rgba(47, 122, 80, 0.14);
    border: 1px solid rgba(47, 122, 80, 0.32);
    margin: 0.8rem 0;
}
.breed-edit-farrow-box small {
    display: block;
    font-size: 0.7rem;
    font-weight: 800;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: var(--muted);
}
.breed-edit-farrow-box strong {
    display: block;
    font-size: 1.15rem;
    color: #52b07b;
    margin-top: 0.15rem;
}
</style>

<div class="breed-edit-shell">
    <a class="back-link" href="<?= e(url('/sows/view.php?id=' . rawurlencode((string) $record['sow_id']))) ?>">&larr; Back to sow</a>

    <div class="page-heading" style="margin-bottom:1.4rem;">
        <div>
            <span class="eyebrow">Breeding &amp; Gestation</span>
            <h1>Edit breeding record</h1>
            <p><?= e($sowName) ?> · Tag <?= e($sowTag !== '' ? $sowTag : '—') ?></p>
        </div>
    </div>

    <div class="breed-edit-grid">
        <div>
            <?php if (isset($errors['form'])): ?>
                <div class="form-alert" role="alert"><?= e($errors['form']) ?></div>
            <?php endif; ?>

            <form method="post" class="stack-form" novalidate>
                <?= csrf_field() ?>

                <label>Breeding date <span class="req-badge">*</span>
                    <input id="editBreedDate" type="date" name="breeding_date" value="<?= e($values['breeding_date']) ?>" required data-breeding-date>
                    <?php if (isset($errors['breeding_date'])): ?>
                        <small class="field-error"><?= e($errors['breeding_date']) ?></small>
                    <?php endif; ?>
                </label>

                <label>Notes <small style="font-weight:400;color:var(--muted);">(optional)</small>
                    <textarea id="editBreedNotes" name="notes" rows="4" maxlength="2000"><?= e($values['notes']) ?></textarea>
                </label>

                <div class="form-actions" style="border-top:1px solid var(--line);padding-top:1.2rem;">
                    <button class="button" type="submit">Save changes</button>
                    <a class="button button-ghost" href="<?= e(url('/sows/view.php?id=' . rawurlencode((string) $record['sow_id']))) ?>">Cancel</a>
                </div>
            </form>
        </div>

        <aside class="breed-edit-preview" aria-label="Updated breeding preview">
            <div class="breed-edit-hero">
                <?php if ($sowPhoto !== ''): ?>
                    <img src="<?= e($sowPhoto) ?>" alt="<?= e($sowName) ?>">
                <?php else: ?>
                    <span class="animal-avatar large" style="width:72px;height:72px;font-size:1.85rem;">
                        <?= e(strtoupper(mb_substr($sowName, 0, 1))) ?>
                    </span>
                <?php endif; ?>
            </div>

            <div style="padding:1.2rem 1.3rem;">
                <small style="display:block;font-size:0.72rem;font-weight:800;letter-spacing:0.08em;text-transform:uppercase;color:var(--muted);">
                    Sow &amp; Farrowing Preview
                </small>
                <h2 style="margin:0.2rem 0 0.15rem;font-size:1.3rem;"><?= e($sowName) ?></h2>
                <p style="margin:0;font-size:0.86rem;color:var(--muted);">Tag <?= e($sowTag !== '' ? $sowTag : '—') ?></p>

                <div class="breed-edit-farrow-box">
                    <small>Expected Farrowing (+114 Days)</small>
                    <strong id="editPreviewFarrow" data-farrowing-preview><?= e($initFarrowFmt) ?></strong>
                </div>

                <p style="margin:0 0 0.65rem;font-size:0.82rem;color:var(--muted);">
                    Breeding date: <strong id="editPreviewDate"><?= e($values['breeding_date']) ?></strong>
                </p>
                <div style="padding:0.7rem 0.85rem;border-radius:12px;background:var(--cream);border:1px solid var(--line);font-size:0.82rem;color:var(--muted);">
                    <span id="editPreviewNotes"><?= $values['notes'] !== '' ? e($values['notes']) : 'No breeding notes added yet.' ?></span>
                </div>
            </div>
        </aside>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const dateInput = document.getElementById('editBreedDate');
    const notesInput = document.getElementById('editBreedNotes');
    const previewDate = document.getElementById('editPreviewDate');
    const previewFarrow = document.getElementById('editPreviewFarrow');
    const previewNotes = document.getElementById('editPreviewNotes');

    function calcFarrowing(isoStr) {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(isoStr)) return 'Choose a date';
        const parts = isoStr.split('-').map(Number);
        const dt = new Date(Date.UTC(parts[0], parts[1] - 1, parts[2]));
        dt.setUTCDate(dt.getUTCDate() + 114);
        return dt.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric', timeZone: 'UTC' });
    }

    function syncEditBreed() {
        const dVal = dateInput?.value || '';
        if (previewDate) previewDate.textContent = dVal || '—';
        if (previewFarrow) previewFarrow.textContent = calcFarrowing(dVal);
        const nVal = (notesInput?.value || '').trim();
        if (previewNotes) previewNotes.textContent = nVal || 'No breeding notes added yet.';
    }

    dateInput?.addEventListener('input', syncEditBreed);
    notesInput?.addEventListener('input', syncEditBreed);
    syncEditBreed();
});
</script>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>