<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/bootstrap.php';
require_auth();

$userId = auth_user_id();
$token = access_token();
$profile = current_profile();
$errors = [];

$values = [
    'full_name' => (string) ($profile['full_name'] ?? ''),
    'farm_name' => (string) ($profile['farm_name'] ?? ''),
    'username' => (string) ($profile['username'] ?? ''),
    'phone' => (string) ($profile['phone'] ?? ''),
    'preferred_language' => (string) ($profile['preferred_language'] ?? 'en'),
];
$avatarUrl = (string) ($profile['avatar_url'] ?? '');

if (method_is('POST')) {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? 'update_profile');

    if ($action === 'upload_avatar') {
        try {
            if (!isset($_FILES['avatar_photo']) || ($_FILES['avatar_photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                throw new RuntimeException('Please choose a valid image file to upload.');
            }

            $file = $_FILES['avatar_photo'];
            if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
                throw new RuntimeException('Profile image must be 5 MB or smaller.');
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
            flash('success', 'Profile photo updated successfully.');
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
        if ($values['preferred_language'] !== 'en') {
            $errors['preferred_language'] = 'English is the supported language in Version 1.';
        }

        if (!$errors) {
            try {
                $payload = [
                    'full_name' => $values['full_name'],
                    'farm_name' => $values['farm_name'],
                    'username' => $values['username'],
                    'preferred_language' => 'en',
                ];
                if ($values['phone'] !== '') {
                    $payload['phone'] = $values['phone'];
                }

                $rows = $supabase->update('profiles', ['id' => 'eq.' . $userId], $payload, $token);
                $_SESSION['profile'] = $rows[0] ?? array_merge($profile, $payload);
                flash('success', 'Your profile and farm details were updated.');
                session_write_close();
                redirect('/profile.php');
            } catch (Throwable $exception) {
                error_log('Profile update failed: ' . $exception->getMessage());
                $errors['form'] = friendly_data_error($exception, 'We could not update your profile.');
            }
        }
    }
}

// Quick farm herd count for the identity card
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
    grid-template-columns: minmax(280px, 340px) minmax(0, 1fr);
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
    grid-template-columns: 1fr 1fr;
    gap: 0.6rem;
    margin: 1rem 0;
    padding: 0.75rem;
    border-radius: 12px;
    background: var(--cream);
    border: 1px solid var(--line);
    text-align: center;
}
html[data-theme="dark"] .prof-stats-row {
    background: #121e18;
}
.prof-stats-row strong {
    display: block;
    font-size: 1.1rem;
    color: var(--ink);
}
.prof-stats-row small {
    font-size: 0.74rem;
    color: var(--muted);
}
.prof-form-card {
    padding: 1.45rem 1.55rem;
    border-radius: 18px;
    border: 1px solid var(--line);
}
</style>

<div class="dashboard-heading" data-reveal>
    <div>
        <span class="eyebrow">Account &amp; Farm</span>
        <h1>Profile settings</h1>
        <p>Manage your farm identity, profile photo, and sign-in handle.</p>
    </div>
    <div class="button-row">
        <a class="button button-secondary" href="<?= e(url('/dashboard.php')) ?>">← Back to dashboard</a>
    </div>
</div>

<section class="prof-grid">
    <!-- Left: Identity & Photo Card -->
    <aside class="card prof-identity-card" data-reveal style="--reveal-delay:0ms;">
        <div class="prof-banner"></div>
        <div style="padding:0 1.35rem 1.4rem;text-align:center;">
            <div class="prof-avatar-wrap">
                <?php if ($avatarUrl !== ''): ?>
                    <img src="<?= e($avatarUrl) ?>" alt="<?= e($values['full_name'] ?: 'Farmer') ?>">
                <?php else: ?>
                    <span><?= e(strtoupper(mb_substr($values['full_name'] ?: 'U', 0, 1))) ?></span>
                <?php endif; ?>
            </div>

            <form id="avatarUploadForm" method="post" enctype="multipart/form-data" style="margin-bottom:0.85rem;" data-no-loading="true">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="upload_avatar">
                <input id="avatarFileInput" type="file" name="avatar_photo" accept="image/jpeg,image/png,image/webp" required style="display:none;">
                <label for="avatarFileInput" class="prof-photo-btn">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                    <span id="avatarBtnLabel"><?= $avatarUrl !== '' ? 'Change photo' : 'Upload photo' ?></span>
                </label>
            </form>

            <h2 style="margin:0 0 0.15rem;font-size:1.22rem;"><?= e($values['full_name'] ?: 'SowSure Farmer') ?></h2>
            <p style="margin:0;color:var(--muted);font-size:0.9rem;"><?= e($values['farm_name'] ?: 'My Piggery Farm') ?></p>

            <div class="prof-stats-row">
                <div>
                    <strong><?= $activeSowCount ?></strong>
                    <small>Active Sows</small>
                </div>
                <div>
                    <strong>@<?= e($values['username'] ?: 'farmer') ?></strong>
                    <small>Handle</small>
                </div>
            </div>

            <dl class="detail-list" style="text-align:left;margin-top:0.85rem;">
                <div><dt>Account email</dt><dd><?= e($_SESSION['auth']['email'] ?? '—') ?></dd></div>
                <div><dt>Member since</dt><dd><?= e(format_date($profile['created_at'] ?? null)) ?></dd></div>
                <div><dt>Timezone</dt><dd>Asia/Manila (PHT)</dd></div>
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
                    <option value="en" selected>English</option>
                </select>
                <small>Note: SowSure AI supports English, Tagalog, and Bisaya automatically in chat.</small>
            </label>

            <div class="info-banner">
                Email address and password credentials are secured through Supabase Auth.
            </div>

            <div class="button-row" style="margin-top:0.5rem;">
                <button class="button" type="submit">Save profile changes</button>
            </div>
        </form>
    </section>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Auto-submit profile avatar on file select
    const fileInput = document.getElementById('avatarFileInput');
    const avatarForm = document.getElementById('avatarUploadForm');
    const btnLabel = document.getElementById('avatarBtnLabel');

    if (fileInput && avatarForm) {
        fileInput.addEventListener('change', function () {
            if (!fileInput.files || !fileInput.files[0]) return;
            if (btnLabel) btnLabel.textContent = 'Uploading...';
            avatarForm.submit();
        });
    }

    // 2. Bidirectional Fade-In / Fade-Out Scroll Reveal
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