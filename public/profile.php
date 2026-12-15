<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_auth();

$userId = auth_user_id();
$token = access_token();
$profile = current_profile();
$errors = [];

$supportedLanguages = [
    'en' => 'English',
    'tl' => 'Tagalog (Filipino)',
    'ceb' => 'Bisaya (Cebuano)',
];

$values = [
    'full_name' => (string) ($profile['full_name'] ?? ''),
    'farm_name' => (string) ($profile['farm_name'] ?? ''),
    'username' => (string) ($profile['username'] ?? ''),
    'phone' => (string) ($profile['phone'] ?? ''),
    'preferred_language' => (string) ($profile['preferred_language'] ?? 'en'),
];
if (!isset($supportedLanguages[$values['preferred_language']])) {
    $values['preferred_language'] = 'en';
}
$avatarUrl = (string) ($profile['avatar_url'] ?? '');
$accountEmail = trim((string) ($_SESSION['auth']['email'] ?? $profile['login_email'] ?? ''));

if (method_is('POST')) {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? 'update_profile');

    if ($action === 'upload_avatar') {
        try {
            if (!isset($_FILES['avatar_photo']) || ($_FILES['avatar_photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                throw new RuntimeException('Please choose a valid image file to upload.');
            }

            $file = $_FILES['avatar_photo'];
            if (($file['size'] ?? 0) > 8 * 1024 * 1024) {
                throw new RuntimeException('Profile image must be 8 MB or smaller.');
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
            $objectPath = $userId . '/avatar_' . time() . '.' . $ext;
            $publicUrl = $supabase->uploadStorageFile(
                'sow-photos',
                $objectPath,
                $file['tmp_name'],
                $mimeType,
                $token
            );

            $rows = $supabase->update('profiles', ['id' => 'eq.' . $userId], [
                'avatar_url' => $publicUrl,
            ], $token);

            $_SESSION['profile'] = $rows[0] ?? array_merge($profile, ['avatar_url' => $publicUrl]);
            flash('success', 'Profile photo resized and updated across your workspace.');
            session_write_close();
            redirect('/profile.php');
        } catch (Throwable $exception) {
            error_log('Avatar upload failed: ' . $exception->getMessage());
            $errors['form'] = $exception->getMessage();
        }
    } else {
        $values['full_name'] = clean_text($_POST['full_name'] ?? '', 120);
        $values['farm_name'] = clean_text($_POST['farm_name'] ?? '', 120);
        $values['username'] = strtolower(clean_text($_POST['username'] ?? '', 30));
        $values['phone'] = clean_text($_POST['phone'] ?? '', 20);
        $values['preferred_language'] = clean_text($_POST['preferred_language'] ?? 'en', 5);

        validate_required($errors, 'full_name', $values['full_name'], 'Full name');
        validate_required($errors, 'farm_name', $values['farm_name'], 'Farm name');
        if (!valid_username($values['username'])) {
            $errors['username'] = 'Use 3–30 lowercase letters, numbers, dots, hyphens, or underscores.';
        }
        if ($values['phone'] !== '' && !valid_phone($values['phone'])) {
            $errors['phone'] = 'Enter a valid phone number.';
        }
        if (!isset($supportedLanguages[$values['preferred_language']])) {
            $errors['preferred_language'] = 'Select English, Tagalog, or Bisaya.';
        }

        if (!$errors) {
            try {
                $payload = [
                    'full_name' => $values['full_name'],
                    'farm_name' => $values['farm_name'],
                    'username' => $values['username'],
                    'preferred_language' => $values['preferred_language'],
                ];
                if ($values['phone'] !== '') {
                    $payload['phone'] = $values['phone'];
                }

                $rows = $supabase->update('profiles', ['id' => 'eq.' . $userId], $payload, $token);
                $_SESSION['profile'] = $rows[0] ?? array_merge($profile, $payload);
                flash('success', 'Profile details and language (' . $supportedLanguages[$values['preferred_language']] . ') updated.');
                session_write_close();
                redirect('/profile.php');
            } catch (Throwable $exception) {
                error_log('Profile update failed: ' . $exception->getMessage());
                $errors['form'] = friendly_data_error($exception, 'We could not update your profile.');
            }
        }
    }
}

$activeSowCount = 0;
try {
    $sowsRaw = $supabase->select('sows', [
        'select' => 'id',
        'owner_id' => 'eq.' . $userId,
        'archived_at' => 'is.null',
    ], $token);
    $activeSowCount = is_array($sowsRaw) ? count($sowsRaw) : 0;
} catch (Throwable) {
    $activeSowCount = 0;
}

$pageTitle = 'Profile & settings';
require dirname(__DIR__) . '/includes/header.php';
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

.prof-grid {
    display: grid;
    grid-template-columns: minmax(290px, 345px) minmax(0, 1fr);
    gap: 1.35rem;
    align-items: start;
}
@media (max-width: 860px) {
    .prof-grid {
        grid-template-columns: 1fr;
    }
}
.prof-identity-card {
    padding: 0;
    overflow: hidden;
    border-radius: 18px;
    border: 1px solid var(--line);
}
.prof-banner {
    height: 92px;
    background: linear-gradient(135deg, #214e34 0%, #347550 100%);
}
.prof-avatar-wrap {
    position: relative;
    width: 92px;
    height: 92px;
    margin: -46px auto 0.75rem;
    border-radius: 50%;
    border: 4px solid var(--paper);
    background: linear-gradient(135deg, #214e34, #367852);
    color: #ffffff;
    display: grid;
    place-items: center;
    font-size: 2.1rem;
    font-weight: 800;
    overflow: hidden;
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.16);
}
.prof-avatar-wrap img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.prof-photo-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.38rem;
    padding: 0.38rem 0.85rem;
    border-radius: 999px;
    border: 1px solid var(--line);
    background: var(--cream);
    color: var(--ink);
    font-size: 0.8rem;
    font-weight: 700;
    cursor: pointer;
    transition: transform 0.16s ease, border-color 0.16s ease;
}
.prof-photo-btn:hover {
    transform: translateY(-1px);
    border-color: #2f7a50;
}

.prof-stats-row {
    display: grid;
    grid-template-columns: 84px minmax(0, 1fr);
    gap: 0.75rem;
    align-items: center;
    margin: 1rem 0;
    padding: 0.8rem 0.85rem;
    border-radius: 12px;
    background: var(--cream);
    border: 1px solid var(--line);
    text-align: center;
}
html[data-theme="dark"] .prof-stats-row {
    background: #121e18;
}
.prof-stat-cell {
    min-width: 0;
}
.prof-stat-cell strong {
    display: block;
    font-size: 1.05rem;
    color: var(--ink);
    line-height: 1.25;
}
.prof-stat-handle {
    display: block;
    font-size: 0.84rem !important;
    font-weight: 700 !important;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.prof-stat-cell small {
    display: block;
    margin-top: 0.2rem;
    font-size: 0.74rem;
    color: var(--muted);
}

.prof-detail-list {
    margin: 0.85rem 0 0;
    padding: 0;
    text-align: left;
}
.prof-detail-item {
    padding: 0.65rem 0;
    border-top: 1px solid var(--line);
}
.prof-detail-item dt {
    font-size: 0.75rem;
    color: var(--muted);
    font-weight: 600;
    margin-bottom: 0.15rem;
}
.prof-detail-item dd {
    margin: 0;
    font-size: 0.88rem;
    font-weight: 700;
    color: var(--ink);
    overflow-wrap: anywhere;
}

.prof-form-card {
    padding: 1.45rem 1.55rem;
    border-radius: 18px;
    border: 1px solid var(--line);
}

/* Crop & Resize Modal */
.crop-modal-backdrop {
    position: fixed;
    inset: 0;
    z-index: 9999;
    background: rgba(8, 16, 12, 0.78);
    backdrop-filter: blur(4px);
    display: none;
    align-items: center;
    justify-content: center;
    padding: 1rem;
}
.crop-modal-backdrop.is-open {
    display: flex;
}
.crop-modal-card {
    width: 100%;
    max-width: 410px;
    background: var(--paper);
    border: 1px solid var(--line);
    border-radius: 18px;
    padding: 1.3rem 1.4rem;
    box-shadow: 0 24px 48px rgba(0, 0, 0, 0.35);
    display: flex;
    flex-direction: column;
    gap: 0.95rem;
}
.crop-stage-wrap {
    position: relative;
    width: 280px;
    height: 280px;
    margin: 0 auto;
    border-radius: 16px;
    overflow: hidden;
    background: #0d1611;
    border: 1px solid var(--line);
    cursor: grab;
    touch-action: none;
    user-select: none;
}
.crop-stage-wrap:active {
    cursor: grabbing;
}
.crop-stage-wrap canvas {
    display: block;
    width: 280px;
    height: 280px;
}
.crop-ring-overlay {
    position: absolute;
    inset: 0;
    pointer-events: none;
    box-shadow: inset 0 0 0 999px rgba(0, 0, 0, 0.38);
    border-radius: 50%;
    border: 2px solid rgba(255, 255, 255, 0.85);
}
.crop-controls-row {
    display: flex;
    align-items: center;
    gap: 0.65rem;
}
.crop-controls-row input[type="range"] {
    flex: 1;
    accent-color: #2f7a50;
    cursor: pointer;
}
</style>

<div class="dashboard-heading" data-reveal>
    <div>
        <span class="eyebrow"><?= e(t('profile.eyebrow') !== 'profile.eyebrow' ? t('profile.eyebrow') : 'Account & Farm') ?></span>
        <h1><?= e(t('profile.title') !== 'profile.title' ? t('profile.title') : 'Profile settings') ?></h1>
        <p><?= e(t('profile.subtitle') !== 'profile.subtitle' ? t('profile.subtitle') : 'Manage your farm identity, profile photo, and language preference.') ?></p>
    </div>
    <div class="button-row">
        <a class="button button-secondary" href="<?= e(url('/dashboard.php')) ?>"><?= e(t('profile.back_dashboard') !== 'profile.back_dashboard' ? t('profile.back_dashboard') : '← Back to dashboard') ?></a>
    </div>
</div>

<section class="prof-grid">
    <!-- Left: Identity & Photo Card -->
    <aside class="card prof-identity-card" data-reveal style="--reveal-delay:0ms;">
        <div class="prof-banner"></div>
        <div style="padding:0 1.35rem 1.4rem;text-align:center;">
            <div class="prof-avatar-wrap" id="mainProfileAvatarWrap">
                <?php if ($avatarUrl !== ''): ?>
                    <img id="mainProfileAvatarImg" src="<?= e($avatarUrl) ?>" alt="<?= e($values['full_name'] ?: 'Farmer') ?>">
                <?php else: ?>
                    <span id="mainProfileAvatarInitial"><?= e(strtoupper(mb_substr($values['full_name'] ?: 'U', 0, 1))) ?></span>
                <?php endif; ?>
            </div>

            <form id="avatarUploadForm" method="post" enctype="multipart/form-data" style="margin-bottom:0.85rem;" data-no-loading="true">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="upload_avatar">
                <input id="avatarFileInput" type="file" name="avatar_photo" accept="image/jpeg,image/png,image/webp" style="display:none;">
                <label for="avatarFileInput" class="prof-photo-btn">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                    <span id="avatarBtnLabel"><?= $avatarUrl !== '' ? 'Change & resize photo' : 'Upload & resize photo' ?></span>
                </label>
            </form>

            <h2 style="margin:0 0 0.15rem;font-size:1.22rem;"><?= e($values['full_name'] ?: 'SowSure Farmer') ?></h2>
            <p style="margin:0;color:var(--muted);font-size:0.9rem;"><?= e($values['farm_name'] ?: 'My Piggery Farm') ?></p>

            <div class="prof-stats-row">
                <div class="prof-stat-cell">
                    <strong><?= $activeSowCount ?></strong>
                    <small>Active Sows</small>
                </div>
                <div class="prof-stat-cell" title="<?= e('@' . ($values['username'] ?: 'farmer')) ?>">
                    <strong class="prof-stat-handle">@<?= e($values['username'] ?: 'farmer') ?></strong>
                    <small>Handle</small>
                </div>
            </div>

            <dl class="prof-detail-list">
                <div class="prof-detail-item">
                    <dt>Account email</dt>
                    <dd><?= e($accountEmail !== '' ? $accountEmail : 'Not listed') ?></dd>
                </div>
                <div class="prof-detail-item">
                    <dt>Language</dt>
                    <dd><?= e($supportedLanguages[$values['preferred_language']] ?? 'English') ?></dd>
                </div>
                <div class="prof-detail-item">
                    <dt>Member since</dt>
                    <dd><?= e(format_date($profile['created_at'] ?? null)) ?></dd>
                </div>
                <div class="prof-detail-item">
                    <dt>Timezone</dt>
                    <dd>Asia/Manila (PHT)</dd>
                </div>
            </dl>
        </div>
    </aside>

    <!-- Right: Editable Farm & Account Form -->
    <section class="card prof-form-card" data-reveal style="--reveal-delay:60ms;">
        <div class="section-heading">
            <div>
                <span class="eyebrow">Editable Details</span>
                <h2>Farm &amp; account profile</h2>
            </div>
        </div>

        <?php if (isset($errors['form'])): ?>
            <div class="form-alert" role="alert" style="margin-bottom:1rem;"><?= e($errors['form']) ?></div>
        <?php endif; ?>

        <form method="post" class="stack-form" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_profile">

            <div class="form-grid">
                <label>Full name
                    <input type="text" name="full_name" value="<?= e($values['full_name']) ?>" maxlength="120" required>
                    <?php if (isset($errors['full_name'])): ?><small class="field-error"><?= e($errors['full_name']) ?></small><?php endif; ?>
                </label>
                <label>Farm name
                    <input type="text" name="farm_name" value="<?= e($values['farm_name']) ?>" maxlength="120" required>
                    <?php if (isset($errors['farm_name'])): ?><small class="field-error"><?= e($errors['farm_name']) ?></small><?php endif; ?>
                </label>
            </div>

            <div class="form-grid">
                <label>Username
                    <input type="text" name="username" value="<?= e($values['username']) ?>" maxlength="30" required>
                    <small>You can use this username to sign in.</small>
                    <?php if (isset($errors['username'])): ?><small class="field-error"><?= e($errors['username']) ?></small><?php endif; ?>
                </label>
                <label>Phone number
                    <input type="tel" name="phone" value="<?= e($values['phone']) ?>" maxlength="20" placeholder="09123456789">
                    <small>Optional contact number linked to your account.</small>
                    <?php if (isset($errors['phone'])): ?><small class="field-error"><?= e($errors['phone']) ?></small><?php endif; ?>
                </label>
            </div>

            <label>Language
                <select name="preferred_language">
                    <?php foreach ($supportedLanguages as $code => $label): ?>
                        <option value="<?= e($code) ?>" <?= $values['preferred_language'] === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <small>Choose English, Tagalog, or Bisaya for your workspace interface and SowSure AI.</small>
                <?php if (isset($errors['preferred_language'])): ?><small class="field-error"><?= e($errors['preferred_language']) ?></small><?php endif; ?>
            </label>

            <div class="info-banner">
                Email address and password credentials are secured through Supabase Auth.
            </div>

            <div class="button-row" style="margin-top:0.5rem;">
                <button class="button" type="submit"><?= e(t('profile.save_btn') !== 'profile.save_btn' ? t('profile.save_btn') : 'Save profile changes') ?></button>
            </div>
        </form>
    </section>
</section>

<!-- Interactive Crop & Resize Modal -->
<div id="cropModal" class="crop-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="cropModalTitle">
    <div class="crop-modal-card">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;">
            <div>
                <h3 id="cropModalTitle" style="margin:0;font-size:1.08rem;">Resize &amp; crop profile photo</h3>
                <small style="color:var(--muted);">Drag to reposition and use the slider to zoom.</small>
            </div>
            <button type="button" id="cropCancelTop" style="background:none;border:0;font-size:1.35rem;line-height:1;cursor:pointer;color:var(--muted);" aria-label="Close">&times;</button>
        </div>

        <div id="cropStage" class="crop-stage-wrap">
            <canvas id="cropCanvas" width="280" height="280"></canvas>
            <div class="crop-ring-overlay"></div>
        </div>

        <div class="crop-controls-row">
            <span style="font-size:0.8rem;font-weight:700;color:var(--muted);">Zoom</span>
            <input type="range" id="cropZoomRange" min="1" max="3" step="0.02" value="1">
            <span id="cropZoomValue" style="font-size:0.78rem;font-weight:700;min-width:38px;text-align:right;color:var(--ink);">100%</span>
        </div>

        <div style="display:flex;justify-content:flex-end;gap:0.6rem;margin-top:0.2rem;">
            <button type="button" id="cropCancelBtn" class="button button-secondary">Cancel</button>
            <button type="button" id="cropApplyBtn" class="button">Apply &amp; upload (400×400)</button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const fileInput = document.getElementById('avatarFileInput');
    const avatarForm = document.getElementById('avatarUploadForm');
    const btnLabel = document.getElementById('avatarBtnLabel');

    const cropModal = document.getElementById('cropModal');
    const cropStage = document.getElementById('cropStage');
    const cropCanvas = document.getElementById('cropCanvas');
    const ctx = cropCanvas ? cropCanvas.getContext('2d') : null;
    const zoomRange = document.getElementById('cropZoomRange');
    const zoomValue = document.getElementById('cropZoomValue');
    const applyBtn = document.getElementById('cropApplyBtn');
    const cancelBtn = document.getElementById('cropCancelBtn');
    const cancelTop = document.getElementById('cropCancelTop');

    let loadedImg = null;
    let baseScale = 1;
    let zoom = 1;
    let offsetX = 0;
    let offsetY = 0;
    let isDragging = false;
    let dragStartX = 0;
    let dragStartY = 0;

    function clampOffsets() {
        if (!loadedImg || !cropCanvas) return;
        const scale = baseScale * zoom;
        const drawW = loadedImg.width * scale;
        const drawH = loadedImg.height * scale;
        const maxOffsetX = Math.max(0, (drawW - cropCanvas.width) / 2);
        const maxOffsetY = Math.max(0, (drawH - cropCanvas.height) / 2);
        offsetX = Math.min(maxOffsetX, Math.max(-maxOffsetX, offsetX));
        offsetY = Math.min(maxOffsetY, Math.max(-maxOffsetY, offsetY));
    }

    function renderPreview() {
        if (!loadedImg || !ctx || !cropCanvas) return;
        clampOffsets();
        ctx.clearRect(0, 0, cropCanvas.width, cropCanvas.height);
        const scale = baseScale * zoom;
        const drawW = loadedImg.width * scale;
        const drawH = loadedImg.height * scale;
        const x = (cropCanvas.width - drawW) / 2 + offsetX;
        const y = (cropCanvas.height - drawH) / 2 + offsetY;
        ctx.drawImage(loadedImg, x, y, drawW, drawH);
    }

    function closeCropModal() {
        if (cropModal) cropModal.classList.remove('is-open');
        if (fileInput) fileInput.value = '';
        loadedImg = null;
    }

    if (fileInput) {
        fileInput.addEventListener('change', function () {
            const file = fileInput.files && fileInput.files[0];
            if (!file) return;

            const reader = new FileReader();
            reader.onload = function (ev) {
                const img = new Image();
                img.onload = function () {
                    loadedImg = img;
                    baseScale = Math.max(cropCanvas.width / img.width, cropCanvas.height / img.height);
                    zoom = 1;
                    offsetX = 0;
                    offsetY = 0;
                    if (zoomRange) zoomRange.value = '1';
                    if (zoomValue) zoomValue.textContent = '100%';
                    renderPreview();
                    if (cropModal) cropModal.classList.add('is-open');
                };
                img.src = ev.target.result;
            };
            reader.readAsDataURL(file);
        });
    }

    if (zoomRange) {
        zoomRange.addEventListener('input', function () {
            zoom = parseFloat(zoomRange.value) || 1;
            if (zoomValue) zoomValue.textContent = Math.round(zoom * 100) + '%';
            renderPreview();
        });
    }

    if (cropStage) {
        cropStage.addEventListener('pointerdown', function (e) {
            isDragging = true;
            dragStartX = e.clientX - offsetX;
            dragStartY = e.clientY - offsetY;
            cropStage.setPointerCapture(e.pointerId);
        });
        cropStage.addEventListener('pointermove', function (e) {
            if (!isDragging) return;
            offsetX = e.clientX - dragStartX;
            offsetY = e.clientY - dragStartY;
            renderPreview();
        });
        const stopDrag = function () { isDragging = false; };
        cropStage.addEventListener('pointerup', stopDrag);
        cropStage.addEventListener('pointercancel', stopDrag);
    }

    if (cancelBtn) cancelBtn.addEventListener('click', closeCropModal);
    if (cancelTop) cancelTop.addEventListener('click', closeCropModal);

    if (applyBtn && avatarForm && fileInput) {
        applyBtn.addEventListener('click', function () {
            if (!loadedImg) return;
            applyBtn.disabled = true;
            applyBtn.textContent = 'Resizing & uploading...';

            const outSize = 400;
            const outCanvas = document.createElement('canvas');
            outCanvas.width = outSize;
            outCanvas.height = outSize;
            const outCtx = outCanvas.getContext('2d');

            const ratio = outSize / cropCanvas.width;
            const scale = baseScale * zoom * ratio;
            const drawW = loadedImg.width * scale;
            const drawH = loadedImg.height * scale;
            const x = (outSize - drawW) / 2 + offsetX * ratio;
            const y = (outSize - drawH) / 2 + offsetY * ratio;

            outCtx.drawImage(loadedImg, x, y, drawW, drawH);

            const previewDataUrl = outCanvas.toDataURL('image/jpeg', 0.9);
            const mainWrap = document.getElementById('mainProfileAvatarWrap');
            if (mainWrap) {
                mainWrap.innerHTML = '<img src="' + previewDataUrl + '" alt="Preview">';
            }
            const sideUserLink = document.querySelector('.sidebar-user');
            if (sideUserLink) {
                const existingSideImg = sideUserLink.querySelector('img');
                const existingSideSpan = sideUserLink.querySelector('.avatar');
                if (existingSideImg) {
                    existingSideImg.src = previewDataUrl;
                } else if (existingSideSpan) {
                    const imgEl = document.createElement('img');
                    imgEl.src = previewDataUrl;
                    imgEl.className = 'sidebar-user-avatar';
                    imgEl.style.cssText = 'width:38px;height:38px;border-radius:50%;object-fit:cover;flex-shrink:0;border:1.5px solid rgba(255,255,255,0.28);';
                    existingSideSpan.replaceWith(imgEl);
                }
            }

            outCanvas.toBlob(function (blob) {
                if (!blob) {
                    applyBtn.disabled = false;
                    applyBtn.textContent = 'Apply & upload (400×400)';
                    return;
                }
                const resizedFile = new File([blob], 'avatar.jpg', { type: 'image/jpeg' });
                const dt = new DataTransfer();
                dt.items.add(resizedFile);
                fileInput.files = dt.files;

                if (btnLabel) btnLabel.textContent = 'Uploading...';
                avatarForm.submit();
            }, 'image/jpeg', 0.9);
        });
    }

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

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>