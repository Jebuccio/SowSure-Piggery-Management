<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_auth();

$allowedStatuses = ['healthy', 'breeding', 'gestating', 'isolated'];
$errors = [];
$values = [
    'name' => '',
    'tag_number' => '',
    'status' => 'healthy',
    'notes' => '',
];

if (method_is('POST')) {
    verify_csrf();
    $values['name'] = clean_text($_POST['name'] ?? '', 80);
    $values['tag_number'] = clean_text($_POST['tag_number'] ?? '', 40);
    $values['status'] = clean_text($_POST['status'] ?? 'healthy', 20);
    $values['notes'] = mb_substr(trim((string) ($_POST['notes'] ?? '')), 0, 1000);

    if ($values['name'] === '') {
        $errors['name'] = 'Enter the sow name.';
    }
    if ($values['tag_number'] === '') {
        $errors['tag_number'] = 'Enter a tag number.';
    }
    if (!in_array($values['status'], $allowedStatuses, true)) {
        $errors['status'] = 'Select a valid status.';
    }

    $uploadedPhotoFile = null;
    if (isset($_FILES['sow_photo']) && ($_FILES['sow_photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['sow_photo'];
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            $errors['sow_photo'] = 'Photo upload failed. Please try another file.';
        } elseif (($file['size'] ?? 0) > 5 * 1024 * 1024) {
            $errors['sow_photo'] = 'Image must be 5 MB or smaller.';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = (string) $finfo->file($file['tmp_name']);
            $allowedMimes = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
            ];
            if (!isset($allowedMimes[$mimeType])) {
                $errors['sow_photo'] = 'Only JPG, PNG, or WEBP images are supported.';
            } else {
                $uploadedPhotoFile = [
                    'tmp_name' => $file['tmp_name'],
                    'mime' => $mimeType,
                    'ext' => $allowedMimes[$mimeType],
                ];
            }
        }
    }

    if (!$errors) {
        try {
            $userId = auth_user_id();
            $token = access_token();
            $photoUrl = null;

            if ($uploadedPhotoFile !== null) {
                $safeTag = preg_replace('/[^a-zA-Z0-9_-]/', '_', $values['tag_number']) ?: 'sow';
                $objectPath = $userId . '/new_' . $safeTag . '_' . time() . '.' . $uploadedPhotoFile['ext'];
                $photoUrl = $supabase->uploadStorageFile(
                    'sow-photos',
                    $objectPath,
                    $uploadedPhotoFile['tmp_name'],
                    $uploadedPhotoFile['mime'],
                    $token
                );
            }

            $payload = [
                'owner_id' => $userId,
                'name' => $values['name'],
                'tag_number' => $values['tag_number'],
                'status' => $values['status'],
                'notes' => $values['notes'] !== '' ? $values['notes'] : null,
            ];
            if ($photoUrl !== null) {
                $payload['photo_url'] = $photoUrl;
            }

            $created = $supabase->insert('sows', $payload, $token);
            $newId = $created[0]['id'] ?? null;
            flash('success', 'Sow record added to your active herd.');
            redirect($newId ? '/sows/view.php?id=' . rawurlencode($newId) : '/sows/index.php');
        } catch (Throwable $exception) {
            $message = $exception->getMessage();
            $errors['form'] = str_contains(strtolower($message), 'duplicate') || str_contains($message, '23505')
                ? 'That tag number already exists in your active herd.'
                : $message;
        }
    }
}

$statusOptions = [
    'healthy' => ['Healthy', 'Normal condition, ready for routine care', '#2f7a50'],
    'breeding' => ['Breeding', 'In heat or scheduled for mating', '#b56c43'],
    'gestating' => ['Gestating', 'Confirmed bred, tracking 114-day farrowing', '#386b48'],
    'isolated' => ['Isolated', 'Quarantined or under close medical watch', '#9d3d35'],
];

$pageTitle = 'Add a sow';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<style>
.create-sow-shell {
    max-width: 1160px;
    margin: 0 auto;
}
.create-sow-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.45fr) minmax(300px, 0.85fr);
    gap: 1.5rem;
    align-items: start;
}
@media (max-width: 920px) {
    .create-sow-grid {
        grid-template-columns: 1fr;
    }
}
.form-section-title {
    display: flex;
    align-items: center;
    gap: 0.55rem;
    font-size: 0.78rem;
    font-weight: 800;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: var(--earth);
    margin: 0 0 0.85rem 0;
    padding-bottom: 0.5rem;
    border-bottom: 1px solid var(--line);
}
html[data-theme="dark"] .form-section-title {
    color: #f0be8d;
}
.field-label-inline {
    display: flex;
    align-items: center;
    gap: 0.35rem;
    font-size: 0.88rem;
    font-weight: 700;
    color: var(--forest-950);
    margin-bottom: 0.35rem;
}
html[data-theme="dark"] .field-label-inline {
    color: #f6faf7;
}
.req-badge {
    color: var(--danger);
    font-weight: 800;
}
html[data-theme="dark"] .req-badge {
    color: #ff9c94;
}
.status-selector-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.65rem;
}
@media (max-width: 560px) {
    .status-selector-grid {
        grid-template-columns: 1fr;
    }
}
.status-radio-card {
    position: relative;
    display: flex;
    align-items: flex-start;
    gap: 0.65rem;
    padding: 0.8rem 0.9rem;
    border: 1.5px solid var(--line);
    border-radius: 12px;
    background: var(--cream);
    cursor: pointer;
    transition: border-color 140ms ease, background 140ms ease;
}
.status-radio-card:hover {
    border-color: var(--forest-700);
    background: var(--forest-50);
}
.status-radio-card input[type="radio"] {
    position: absolute;
    opacity: 0;
    pointer-events: none;
}
.status-radio-card.is-selected {
    border-color: var(--forest-800);
    background: var(--forest-50);
    box-shadow: 0 4px 12px rgba(23, 61, 41, 0.08);
}
html[data-theme="dark"] .status-radio-card {
    background: #101b16;
    border-color: #2f473b;
}
html[data-theme="dark"] .status-radio-card.is-selected {
    border-color: #52b07b;
    background: #1c3327;
}
.status-dot-swatch {
    width: 11px;
    height: 11px;
    border-radius: 50%;
    margin-top: 0.3rem;
    flex: 0 0 11px;
}

/* Dropzone & Facebook-Style Photo Crop/Pan/Zoom Studio */
.photo-dropzone {
    border: 2px dashed var(--line);
    border-radius: 14px;
    padding: 1.35rem;
    text-align: center;
    background: var(--cream);
    cursor: pointer;
    transition: border-color 150ms ease, background 150ms ease;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 0.45rem;
}
.photo-dropzone:hover,
.photo-dropzone.dragover {
    border-color: var(--forest-700);
    background: var(--forest-50);
}
html[data-theme="dark"] .photo-dropzone {
    background: #101b16;
    border-color: #355244;
}
html[data-theme="dark"] .photo-dropzone:hover,
html[data-theme="dark"] .photo-dropzone.dragover {
    border-color: #52b07b;
    background: #1a2e24;
}

.crop-studio {
    display: none;
    border: 1px solid var(--line);
    border-radius: 14px;
    padding: 1rem;
    background: var(--cream);
}
html[data-theme="dark"] .crop-studio {
    background: #101b16;
    border-color: #355244;
}
.crop-toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.65rem;
    margin-bottom: 0.75rem;
}
.aspect-pills {
    display: inline-flex;
    gap: 0.35rem;
    background: var(--paper);
    padding: 0.25rem;
    border-radius: 9px;
    border: 1px solid var(--line);
}
.aspect-btn {
    border: 0;
    background: transparent;
    color: var(--muted);
    padding: 0.35rem 0.65rem;
    border-radius: 7px;
    font-size: 0.76rem;
    font-weight: 700;
    cursor: pointer;
    transition: background 130ms ease, color 130ms ease;
}
.aspect-btn.active {
    background: var(--forest-800);
    color: #ffffff;
}
html[data-theme="dark"] .aspect-btn.active {
    background: #2f7a50;
    color: #ffffff;
}
.crop-viewport-wrap {
    width: 100%;
    display: flex;
    justify-content: center;
    background: #111815;
    border-radius: 10px;
    padding: 0.75rem;
    overflow: hidden;
}
.crop-viewport {
    position: relative;
    width: 100%;
    max-width: 460px;
    aspect-ratio: 16 / 9;
    overflow: hidden;
    border-radius: 8px;
    box-shadow: 0 0 0 2px rgba(255, 255, 255, 0.75), 0 8px 24px rgba(0, 0, 0, 0.45);
    cursor: grab;
    touch-action: none;
    user-select: none;
    background: #1a241f;
}
.crop-viewport:active {
    cursor: grabbing;
}
.crop-viewport canvas {
    display: block;
    width: 100%;
    height: 100%;
}
.crop-drag-hint {
    position: absolute;
    bottom: 10px;
    left: 50%;
    transform: translateX(-50%);
    background: rgba(15, 25, 20, 0.78);
    color: #ffffff;
    font-size: 0.72rem;
    font-weight: 700;
    padding: 0.3rem 0.75rem;
    border-radius: 999px;
    pointer-events: none;
    backdrop-filter: blur(4px);
    white-space: nowrap;
}
.crop-controls {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.85rem;
    margin-top: 0.85rem;
}
.zoom-control {
    display: flex;
    align-items: center;
    gap: 0.55rem;
    flex: 1 1 220px;
    font-size: 0.78rem;
    font-weight: 700;
    color: var(--muted);
}
.zoom-control input[type="range"] {
    min-height: auto;
    padding: 0;
    accent-color: var(--forest-800);
    cursor: pointer;
}
.preview-sticky {
    position: sticky;
    top: 1.5rem;
}
</style>

<div class="create-sow-shell">
    <a class="back-link" href="<?= e(url('/sows/index.php')) ?>">&larr; Back to herd records</a>

    <div class="page-heading" style="margin-bottom:1.5rem;">
        <div>
            <span class="eyebrow">New herd profile</span>
            <h1>Add a sow</h1>
            <p>Create a complete profile with tag ID, current reproductive status, and framed photo.</p>
        </div>
    </div>

    <div class="create-sow-grid">
        <!-- Main Form Card -->
        <section class="card" style="padding:clamp(1.35rem, 3vw, 2rem);">
            <?php if (!empty($errors['form'])): ?>
                <div class="form-alert" role="alert"><?= e($errors['form']) ?></div>
            <?php endif; ?>

            <form id="create-sow-form" method="post" enctype="multipart/form-data" class="stack-form" style="gap:1.5rem;" novalidate>
                <?= csrf_field() ?>

                <!-- Step 1: Identity -->
                <div>
                    <h2 class="form-section-title">1. Identification</h2>
                    <div class="form-grid">
                        <div>
                            <label class="field-label-inline" for="sow-name">
                                <span>Sow name</span><span class="req-badge" aria-hidden="true">*</span>
                            </label>
                            <input id="sow-name" type="text" name="name" value="<?= e($values['name']) ?>" maxlength="80" placeholder="e.g., Bella, Luna, Dora" required>
                            <?php if (!empty($errors['name'])): ?>
                                <small class="field-error" style="display:block;margin-top:0.3rem;"><?= e($errors['name']) ?></small>
                            <?php else: ?>
                                <small style="display:block;margin-top:0.3rem;color:var(--muted);font-size:0.76rem;">Give her an easy-to-recognize barn name.</small>
                            <?php endif; ?>
                        </div>

                        <div>
                            <label class="field-label-inline" for="sow-tag">
                                <span>Ear tag number</span><span class="req-badge" aria-hidden="true">*</span>
                            </label>
                            <input id="sow-tag" type="text" name="tag_number" value="<?= e($values['tag_number']) ?>" maxlength="40" placeholder="e.g., TAG-014" required>
                            <?php if (!empty($errors['tag_number'])): ?>
                                <small class="field-error" style="display:block;margin-top:0.3rem;"><?= e($errors['tag_number']) ?></small>
                            <?php else: ?>
                                <small style="display:block;margin-top:0.3rem;color:var(--muted);font-size:0.76rem;">Must be unique across your active herd.</small>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Step 2: Visual Status Selector -->
                <div>
                    <h2 class="form-section-title">2. Current Herd Status</h2>
                    <div class="status-selector-grid" id="status-selector-grid">
                        <?php foreach ($statusOptions as $key => [$label, $desc, $dotColor]):
                            $checked = $values['status'] === $key;
                        ?>
                            <label class="status-radio-card <?= $checked ? 'is-selected' : '' ?>" data-status-card="<?= e($key) ?>">
                                <input type="radio" name="status" value="<?= e($key) ?>" <?= $checked ? 'checked' : '' ?>>
                                <span class="status-dot-swatch" style="background:<?= e($dotColor) ?>;"></span>
                                <span style="display:grid;gap:0.15rem;">
                                    <strong style="font-size:0.9rem;"><?= e($label) ?></strong>
                                    <small style="font-size:0.75rem;color:var(--muted);font-weight:400;line-height:1.35;"><?= e($desc) ?></small>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <?php if (!empty($errors['status'])): ?>
                        <small class="field-error" style="display:block;margin-top:0.35rem;"><?= e($errors['status']) ?></small>
                    <?php endif; ?>
                </div>

                <!-- Step 3: Facebook-Style Photo Cropper & Care Notes -->
                <div>
                    <h2 class="form-section-title">3. Photo &amp; Care Notes</h2>

                    <div style="margin-bottom:1.1rem;">
                        <span class="field-label-inline">Sow photo <small style="font-weight:400;color:var(--muted);">(optional — drag &amp; zoom to frame)</small></span>
                        <input id="sow-photo-input" type="file" name="sow_photo" accept="image/jpeg,image/png,image/webp" style="display:none;">

                        <!-- Initial Upload Dropzone -->
                        <div id="photo-dropzone" class="photo-dropzone" tabindex="0" role="button" aria-label="Upload sow photo">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" style="color:var(--forest-700);" aria-hidden="true">
                                <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/>
                                <circle cx="12" cy="13" r="4"/>
                            </svg>
                            <strong style="font-size:0.92rem;">Click to choose a photo or drag &amp; drop</strong>
                            <small style="color:var(--muted);font-size:0.78rem;">JPG, PNG, or WEBP up to 5 MB · Adjust framing after selecting</small>
                        </div>

                        <!-- Interactive Facebook-Style Crop / Pan / Zoom Studio -->
                        <div id="crop-studio" class="crop-studio">
                            <div class="crop-toolbar">
                                <div class="aspect-pills" role="group" aria-label="Aspect ratio">
                                    <button type="button" class="aspect-btn active" data-aspect="16/9" data-w="1200" data-h="675">16:9 Banner</button>
                                    <button type="button" class="aspect-btn" data-aspect="4/3" data-w="1000" data-h="750">4:3 Card</button>
                                    <button type="button" class="aspect-btn" data-aspect="1/1" data-w="900" data-h="900">1:1 Square</button>
                                </div>
                                <div style="display:flex;gap:0.75rem;align-items:center;">
                                    <button type="button" id="change-photo-btn" class="text-link" style="background:none;border:0;padding:0;cursor:pointer;font-size:0.8rem;">Replace photo</button>
                                    <button type="button" id="clear-photo-btn" class="text-link" style="background:none;border:0;padding:0;cursor:pointer;color:var(--danger);font-size:0.8rem;">Remove</button>
                                </div>
                            </div>

                            <div class="crop-viewport-wrap">
                                <div id="crop-viewport" class="crop-viewport">
                                    <canvas id="crop-canvas" width="1200" height="675"></canvas>
                                    <span class="crop-drag-hint">Drag photo to reposition</span>
                                </div>
                            </div>

                            <div class="crop-controls">
                                <label class="zoom-control" for="crop-zoom">
                                    <span>Zoom</span>
                                    <input id="crop-zoom" type="range" min="1" max="3" step="0.02" value="1">
                                    <span id="zoom-val">1.0x</span>
                                </label>
                                <button type="button" id="reset-crop-btn" class="button button-secondary button-small" style="min-height:34px;padding:0.35rem 0.75rem;font-size:0.78rem;">Center &amp; reset</button>
                            </div>
                        </div>

                        <?php if (!empty($errors['sow_photo'])): ?>
                            <small class="field-error" style="display:block;margin-top:0.35rem;"><?= e($errors['sow_photo']) ?></small>
                        <?php endif; ?>
                    </div>

                    <div>
                        <label class="field-label-inline" for="sow-notes">
                            <span>Care &amp; feeding notes</span> <small style="font-weight:400;color:var(--muted);">(optional)</small>
                        </label>
                        <textarea id="sow-notes" name="notes" rows="3" maxlength="1000" placeholder="Breed line, parity count, feed ration, vaccination history, or temperament notes..."><?= e($values['notes']) ?></textarea>
                    </div>
                </div>

                <div class="form-actions" style="border-top:1px solid var(--line);padding-top:1.15rem;margin-top:0.25rem;">
                    <button id="submit-sow-btn" class="button" type="submit">Save sow to herd</button>
                    <a class="button button-secondary" href="<?= e(url('/sows/index.php')) ?>">Cancel</a>
                </div>
            </form>
        </section>

        <!-- Live Herd Card Preview -->
        <aside class="preview-sticky" aria-label="Live card preview">
            <span class="eyebrow" style="margin-bottom:0.5rem;">Live herd card preview</span>
            <article class="record-card" style="padding:0;overflow:hidden;">
                <div id="preview-banner-box" style="position:relative;width:100%;aspect-ratio:16/9;background:linear-gradient(135deg,#e9e4d8 0%,#d8d0bf 100%);display:flex;align-items:center;justify-content:center;overflow:hidden;transition:aspect-ratio 160ms ease;">
                    <img id="preview-photo-img" src="" alt="Sow preview" style="display:none;width:100%;height:100%;object-fit:cover;">
                    <span id="preview-avatar" class="animal-avatar large" style="width:74px;height:74px;font-size:1.9rem;">S</span>
                    <span id="preview-status-pill" class="status status-healthy" style="position:absolute;top:12px;right:12px;box-shadow:0 2px 8px rgba(0,0,0,0.12);">Healthy</span>
                </div>
                <div style="padding:1.25rem;">
                    <h2 id="preview-name" style="margin:0 0 0.2rem 0;font-size:1.35rem;">New Sow</h2>
                    <p id="preview-tag" class="record-meta" style="margin:0 0 0.6rem 0;">Tag —</p>
                    <p id="preview-notes" class="record-note" style="margin:0;">No care notes added yet.</p>
                </div>
            </article>
            <p style="margin-top:0.75rem;font-size:0.78rem;color:var(--muted);line-height:1.45;">
                Tip: Drag the image inside the crop frame or change the aspect ratio (16:9, 4:3, or 1:1) before saving. The exact framed image will be uploaded to your herd profile.
            </p>
        </aside>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('create-sow-form');
    const nameInput = document.getElementById('sow-name');
    const tagInput = document.getElementById('sow-tag');
    const notesInput = document.getElementById('sow-notes');
    const photoInput = document.getElementById('sow-photo-input');

    const dropzone = document.getElementById('photo-dropzone');
    const cropStudio = document.getElementById('crop-studio');
    const cropViewport = document.getElementById('crop-viewport');
    const canvas = document.getElementById('crop-canvas');
    const ctx = canvas.getContext('2d');
    const zoomSlider = document.getElementById('crop-zoom');
    const zoomVal = document.getElementById('zoom-val');
    const resetCropBtn = document.getElementById('reset-crop-btn');
    const changePhotoBtn = document.getElementById('change-photo-btn');
    const clearBtn = document.getElementById('clear-photo-btn');

    const previewBannerBox = document.getElementById('preview-banner-box');
    const previewName = document.getElementById('preview-name');
    const previewTag = document.getElementById('preview-tag');
    const previewNotes = document.getElementById('preview-notes');
    const previewAvatar = document.getElementById('preview-avatar');
    const previewImg = document.getElementById('preview-photo-img');
    const previewPill = document.getElementById('preview-status-pill');

    // Live text preview
    function updateTextPreview() {
        const nameVal = (nameInput.value || '').trim();
        const tagVal = (tagInput.value || '').trim();
        const notesVal = (notesInput.value || '').trim();

        previewName.textContent = nameVal || 'New Sow';
        previewAvatar.textContent = (nameVal ? nameVal.charAt(0) : 'S').toUpperCase();
        previewTag.textContent = tagVal ? 'Tag ' + tagVal : 'Tag —';
        previewNotes.textContent = notesVal || 'No care notes added yet.';
    }

    nameInput.addEventListener('input', updateTextPreview);
    tagInput.addEventListener('input', updateTextPreview);
    notesInput.addEventListener('input', updateTextPreview);

    // Status cards selection
    document.querySelectorAll('[data-status-card]').forEach(function (card) {
        const radio = card.querySelector('input[type="radio"]');
        radio.addEventListener('change', function () {
            document.querySelectorAll('[data-status-card]').forEach(c => c.classList.remove('is-selected'));
            if (radio.checked) {
                card.classList.add('is-selected');
                const val = radio.value;
                previewPill.className = 'status status-' + val;
                previewPill.textContent = val.charAt(0).toUpperCase() + val.slice(1);
            }
        });
    });

    // Facebook-style Photo Pan / Zoom / Aspect Ratio Engine
    let loadedImg = null;
    let zoom = 1;
    let offsetX = 0;
    let offsetY = 0;
    let isDragging = false;
    let dragStartX = 0;
    let dragStartY = 0;
    let previewSyncTimer = null;

    function getBaseCoverSize() {
        if (!loadedImg) return { w: 0, h: 0 };
        const scale = Math.max(canvas.width / loadedImg.width, canvas.height / loadedImg.height);
        return {
            w: loadedImg.width * scale,
            h: loadedImg.height * scale
        };
    }

    function clampOffsets() {
        if (!loadedImg) return;
        const base = getBaseCoverSize();
        const drawW = base.w * zoom;
        const drawH = base.h * zoom;
        const maxOffsetX = Math.max(0, (drawW - canvas.width) / 2);
        const maxOffsetY = Math.max(0, (drawH - canvas.height) / 2);
        offsetX = Math.max(-maxOffsetX, Math.min(maxOffsetX, offsetX));
        offsetY = Math.max(-maxOffsetY, Math.min(maxOffsetY, offsetY));
    }

    function renderCanvas(syncSidePreview = true) {
        if (!loadedImg) return;
        clampOffsets();
        const base = getBaseCoverSize();
        const drawW = base.w * zoom;
        const drawH = base.h * zoom;
        const x = (canvas.width - drawW) / 2 + offsetX;
        const y = (canvas.height - drawH) / 2 + offsetY;

        ctx.clearRect(0, 0, canvas.width, canvas.height);
        ctx.drawImage(loadedImg, x, y, drawW, drawH);

        if (syncSidePreview) {
            clearTimeout(previewSyncTimer);
            previewSyncTimer = setTimeout(() => {
                previewImg.src = canvas.toDataURL('image/jpeg', 0.85);
                previewImg.style.display = 'block';
                previewAvatar.style.display = 'none';
            }, 40);
        }
    }

    function loadFileIntoCropper(file) {
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function (e) {
            const img = new Image();
            img.onload = function () {
                loadedImg = img;
                zoom = 1;
                offsetX = 0;
                offsetY = 0;
                zoomSlider.value = '1';
                zoomVal.textContent = '1.0x';
                dropzone.style.display = 'none';
                cropStudio.style.display = 'block';
                renderCanvas(true);
            };
            img.src = e.target.result;
        };
        reader.readAsDataURL(file);
    }

    // Aspect ratio switcher (16:9, 4:3, 1:1)
    document.querySelectorAll('.aspect-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.aspect-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            const aspect = btn.dataset.aspect;
            canvas.width = parseInt(btn.dataset.w, 10);
            canvas.height = parseInt(btn.dataset.h, 10);
            cropViewport.style.aspectRatio = aspect;
            previewBannerBox.style.aspectRatio = aspect;
            renderCanvas(true);
        });
    });

    // Zoom slider
    zoomSlider.addEventListener('input', function () {
        zoom = parseFloat(zoomSlider.value);
        zoomVal.textContent = zoom.toFixed(1) + 'x';
        renderCanvas(true);
    });

    // Mouse / Touch drag to reposition photo
    function getPointerPos(e) {
        if (e.touches && e.touches[0]) {
            return { x: e.touches[0].clientX, y: e.touches[0].clientY };
        }
        return { x: e.clientX, y: e.clientY };
    }

    function startDrag(e) {
        if (!loadedImg) return;
        isDragging = true;
        const pos = getPointerPos(e);
        dragStartX = pos.x;
        dragStartY = pos.y;
    }

    function moveDrag(e) {
        if (!isDragging || !loadedImg) return;
        e.preventDefault();
        const pos = getPointerPos(e);
        const rect = cropViewport.getBoundingClientRect();
        const scaleX = canvas.width / rect.width;
        const scaleY = canvas.height / rect.height;

        offsetX += (pos.x - dragStartX) * scaleX;
        offsetY += (pos.y - dragStartY) * scaleY;
        dragStartX = pos.x;
        dragStartY = pos.y;
        renderCanvas(false);
    }

    function endDrag() {
        if (!isDragging) return;
        isDragging = false;
        renderCanvas(true);
    }

    cropViewport.addEventListener('mousedown', startDrag);
    window.addEventListener('mousemove', moveDrag);
    window.addEventListener('mouseup', endDrag);

    cropViewport.addEventListener('touchstart', startDrag, { passive: false });
    window.addEventListener('touchmove', moveDrag, { passive: false });
    window.addEventListener('touchend', endDrag);

    resetCropBtn.addEventListener('click', () => {
        zoom = 1;
        offsetX = 0;
        offsetY = 0;
        zoomSlider.value = '1';
        zoomVal.textContent = '1.0x';
        renderCanvas(true);
    });

    dropzone.addEventListener('click', () => photoInput.click());
    changePhotoBtn.addEventListener('click', () => photoInput.click());
    dropzone.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            photoInput.click();
        }
    });

    dropzone.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropzone.classList.add('dragover');
    });
    dropzone.addEventListener('dragleave', () => dropzone.classList.remove('dragover'));
    dropzone.addEventListener('drop', (e) => {
        e.preventDefault();
        dropzone.classList.remove('dragover');
        if (e.dataTransfer.files && e.dataTransfer.files[0]) {
            loadFileIntoCropper(e.dataTransfer.files[0]);
        }
    });

    photoInput.addEventListener('change', () => {
        if (photoInput.files && photoInput.files[0]) {
            loadFileIntoCropper(photoInput.files[0]);
        }
    });

    clearBtn.addEventListener('click', () => {
        loadedImg = null;
        photoInput.value = '';
        previewImg.src = '';
        previewImg.style.display = 'none';
        previewAvatar.style.display = 'grid';
        cropStudio.style.display = 'none';
        dropzone.style.display = 'flex';
    });

    // Export cropped canvas image into the file input before form submission
    let isExporting = false;
    form.addEventListener('submit', function (e) {
        if (!loadedImg || isExporting) return;
        e.preventDefault();
        isExporting = true;

        canvas.toBlob(function (blob) {
            if (blob) {
                const croppedFile = new File([blob], 'sow_cropped.jpg', { type: 'image/jpeg' });
                const dt = new DataTransfer();
                dt.items.add(croppedFile);
                photoInput.files = dt.files;
            }
            form.submit();
        }, 'image/jpeg', 0.9);
    });

    updateTextPreview();
});
</script>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>