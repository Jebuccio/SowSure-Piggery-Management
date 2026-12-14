<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_auth();

$sowId = clean_text($_GET['id'] ?? '', 64);
if ($sowId === '') {
    flash('error', 'Select a sow record first.');
    redirect('/sows/index.php');
}

$userId = auth_user_id();
$token = access_token();
$today = manila_today();

if (method_is('POST')) {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    try {
        if ($action === 'upload_photo') {
            if (!isset($_FILES['sow_photo']) || ($_FILES['sow_photo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                throw new RuntimeException('Choose an image file to upload.');
            }
            $file = $_FILES['sow_photo'];
            if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
                throw new RuntimeException('Photo upload failed. Please try another file.');
            }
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

            $objectPath = $userId . '/' . $sowId . '_' . time() . '.' . $allowedMimes[$mimeType];
            $photoUrl = $supabase->uploadStorageFile(
                'sow-photos',
                $objectPath,
                $file['tmp_name'],
                $mimeType,
                $token
            );

            // Note: SupabaseClient::update signature is ($table, $filters, $data, $token)
            $supabase->update('sows', [
                'id' => 'eq.' . $sowId,
                'owner_id' => 'eq.' . $userId,
            ], [
                'photo_url' => $photoUrl,
            ], $token);

            flash('success', 'Sow cover & profile photo updated.');
            redirect('/sows/view.php?id=' . rawurlencode($sowId));
        }

        if ($action === 'quick_timeline_post') {
            $postNote = mb_substr(trim((string) ($_POST['timeline_note'] ?? '')), 0, 500);
            $newStatus = clean_text($_POST['quick_status'] ?? '', 20);
            if ($postNote === '' && $newStatus === '') {
                throw new RuntimeException('Write an update or choose a status change first.');
            }

            if ($postNote !== '') {
                // Use 'other' so it satisfies care_activities_activity_type_check
                $supabase->insert('care_activities', [
                    'owner_id' => $userId,
                    'sow_id' => $sowId,
                    'activity_type' => 'other',
                    'scheduled_date' => $today,
                    'completed_at' => gmdate('c'),
                    'notes' => $postNote,
                ], $token);
            }

            $allowedStatuses = ['healthy', 'breeding', 'gestating', 'isolated'];
            if (in_array($newStatus, $allowedStatuses, true)) {
                $supabase->update('sows', [
                    'id' => 'eq.' . $sowId,
                    'owner_id' => 'eq.' . $userId,
                ], [
                    'status' => $newStatus,
                ], $token);
            }

            flash('success', 'Timeline update posted.');
            redirect('/sows/view.php?id=' . rawurlencode($sowId));
        }

        if ($action === 'archive') {
            $supabase->update('sows', [
                'id' => 'eq.' . $sowId,
                'owner_id' => 'eq.' . $userId,
            ], [
                'archived_at' => gmdate('c'),
            ], $token);
            flash('success', 'Sow record archived.');
            redirect('/sows/index.php');
        }

        if ($action === 'restore') {
            $supabase->update('sows', [
                'id' => 'eq.' . $sowId,
                'owner_id' => 'eq.' . $userId,
            ], [
                'archived_at' => null,
            ], $token);
            flash('success', 'Sow restored to your active herd.');
            redirect('/sows/view.php?id=' . rawurlencode($sowId));
        }

        if ($action === 'delete_permanent') {
            $supabase->delete('care_activities', [
                'sow_id' => 'eq.' . $sowId,
                'owner_id' => 'eq.' . $userId,
            ], $token);

            $supabase->delete('breeding_records', [
                'sow_id' => 'eq.' . $sowId,
                'owner_id' => 'eq.' . $userId,
            ], $token);

            $supabase->delete('sows', [
                'id' => 'eq.' . $sowId,
                'owner_id' => 'eq.' . $userId,
            ], $token);

            flash('success', 'Sow record permanently deleted.');
            redirect('/sows/index.php');
        }
    } catch (Throwable $exception) {
        error_log('Sow view action failed (' . $action . '): ' . $exception->getMessage());
        flash('error', friendly_data_error($exception, $exception->getMessage()));
        redirect('/sows/view.php?id=' . rawurlencode($sowId));
    }
}

try {
    $rows = $supabase->select('sows', [
        'select' => 'id,name,tag_number,status,notes,photo_url,archived_at,created_at,updated_at',
        'id' => 'eq.' . $sowId,
        'owner_id' => 'eq.' . $userId,
        'limit' => '1',
    ], $token);
} catch (Throwable $exception) {
    error_log('Sow lookup failed: ' . $exception->getMessage());
    $rows = [];
}

if (!$rows) {
    flash('error', 'That sow record was not found.');
    redirect('/sows/index.php');
}

$sow = $rows[0];
$isArchived = ($sow['archived_at'] ?? null) !== null;

try {
    $breedingRecords = $supabase->select('breeding_records', [
        'select' => 'id,breeding_date,expected_farrowing_date,notes,created_at',
        'sow_id' => 'eq.' . $sowId,
        'owner_id' => 'eq.' . $userId,
        'order' => 'breeding_date.desc',
    ], $token);
    $careActivities = $supabase->select('care_activities', [
        'select' => 'id,activity_type,scheduled_date,completed_at,notes,created_at',
        'sow_id' => 'eq.' . $sowId,
        'owner_id' => 'eq.' . $userId,
        'order' => 'scheduled_date.desc',
    ], $token);
} catch (Throwable $exception) {
    error_log('Sow history failed: ' . $exception->getMessage());
    $breedingRecords = [];
    $careActivities = [];
}

$latestBreeding = $breedingRecords[0] ?? null;

// Build Smart "What to Do Next" Recommendations
$nextSteps = [];
if ($isArchived) {
    $nextSteps[] = [
        'tone' => 'warning',
        'title' => 'Archived profile',
        'desc' => 'This sow is currently hidden from active herd schedules. Restore her to resume breeding and care tracking.',
        'cta_label' => null,
        'cta_url' => null,
    ];
} else {
    if ($sow['status'] === 'isolated') {
        $nextSteps[] = [
            'tone' => 'danger',
            'title' => 'Sow is marked Isolated',
            'desc' => 'Schedule a health check or treatment reminder, and update her status to Healthy once cleared.',
            'cta_label' => 'Schedule health check',
            'cta_url' => url('/care/create.php?sow_id=' . rawurlencode($sowId)),
        ];
    }
    if (!$latestBreeding) {
        $nextSteps[] = [
            'tone' => 'primary',
            'title' => 'Record next breeding date',
            'desc' => 'No breeding record logged yet. Add a mating date to start her 114-day farrowing countdown.',
            'cta_label' => '+ Log breeding',
            'cta_url' => url('/breeding/create.php?sow_id=' . rawurlencode($sowId)),
        ];
    } else {
        $daysLeft = (int) (new DateTimeImmutable($today))->diff(new DateTimeImmutable($latestBreeding['expected_farrowing_date']))->format('%r%a');
        if ($daysLeft < 0) {
            $nextSteps[] = [
                'tone' => 'danger',
                'title' => 'Expected farrowing date passed (' . abs($daysLeft) . 'd ago)',
                'desc' => 'Confirm farrowing outcome in care notes or update her status and next breeding cycle.',
                'cta_label' => 'Update profile',
                'cta_url' => url('/sows/edit.php?id=' . rawurlencode($sowId)),
            ];
        } elseif ($daysLeft <= 14) {
            $nextSteps[] = [
                'tone' => 'warning',
                'title' => 'Prepare farrowing pen (' . $daysLeft . ' days left)',
                'desc' => 'Expected farrowing on ' . format_date($latestBreeding['expected_farrowing_date']) . '. Schedule pre-farrowing care.',
                'cta_label' => '+ Schedule prep',
                'cta_url' => url('/care/create.php?sow_id=' . rawurlencode($sowId)),
            ];
        }
    }
    $overdueCare = array_filter($careActivities, static fn (array $c): bool => ($c['completed_at'] ?? null) === null && ($c['scheduled_date'] ?? '') < $today);
    if ($overdueCare) {
        $nextSteps[] = [
            'tone' => 'danger',
            'title' => count($overdueCare) . ' overdue care task(s)',
            'desc' => 'Review pending vaccinations, feeding, or health tasks that passed their scheduled date.',
            'cta_label' => 'Review care tasks',
            'cta_url' => url('/care/index.php'),
        ];
    }
    if (empty($sow['notes'])) {
        $nextSteps[] = [
            'tone' => 'neutral',
            'title' => 'Add baseline care & parity notes',
            'desc' => 'Document breed line, feed ration, or temperament so farm staff have full context.',
            'cta_label' => 'Edit bio notes',
            'cta_url' => url('/sows/edit.php?id=' . rawurlencode($sowId)),
        ];
    }
}

// Build Unified Chronological Social Timeline
$timeline = [];

foreach ($breedingRecords as $rec) {
    $timeline[] = [
        'category' => 'breeding',
        'sort_date' => $rec['breeding_date'] . ' 12:00:00',
        'display_date' => format_date($rec['breeding_date']),
        'badge' => 'Breeding Logged',
        'badge_class' => 'status-breeding',
        'title' => 'Bred on ' . format_date($rec['breeding_date']),
        'body' => 'Expected farrowing calculated at +114 days: ' . format_date($rec['expected_farrowing_date']) . (!empty($rec['notes']) ? "\n" . $rec['notes'] : ''),
        'action_label' => 'Edit breeding',
        'action_url' => url('/breeding/edit.php?id=' . rawurlencode($rec['id'])),
    ];
}

foreach ($careActivities as $act) {
    $isDone = ($act['completed_at'] ?? null) !== null;
    $isOverdue = !$isDone && ($act['scheduled_date'] ?? '') < $today;
    $typeLabel = ucwords(str_replace('_', ' ', (string) $act['activity_type']));
    $isBarnNote = ($act['activity_type'] ?? '') === 'other' && $isDone && !empty($act['notes']);

    $timeline[] = [
        'category' => 'care',
        'sort_date' => ($act['created_at'] ?? ($act['scheduled_date'] . ' 10:00:00')),
        'display_date' => format_date($act['scheduled_date']),
        'badge' => $isBarnNote ? 'Barn Note' : ($isDone ? 'Care Completed' : ($isOverdue ? 'Overdue Care' : 'Scheduled Care')),
        'badge_class' => $isBarnNote ? 'status-gestating' : ($isDone ? 'status-complete' : ($isOverdue ? 'status-overdue' : 'status-pending')),
        'title' => $isBarnNote ? 'Field observation logged' : ($typeLabel . ' — ' . ($isDone ? 'Completed' : 'Scheduled for ' . format_date($act['scheduled_date']))),
        'body' => !empty($act['notes']) ? $act['notes'] : ($isDone ? 'Task marked complete on ' . format_date($act['completed_at']) . '.' : 'Pending care activity on farm schedule.'),
        'action_label' => 'Edit entry',
        'action_url' => url('/care/edit.php?id=' . rawurlencode($act['id'])),
    ];
}

if (!empty($sow['updated_at']) && substr((string) $sow['updated_at'], 0, 10) !== substr((string) $sow['created_at'], 0, 10)) {
    $timeline[] = [
        'category' => 'profile',
        'sort_date' => substr((string) $sow['updated_at'], 0, 19),
        'display_date' => format_date($sow['updated_at']),
        'badge' => 'Profile Updated',
        'badge_class' => 'status-gestating',
        'title' => 'Record details or photo updated',
        'body' => 'Current status: ' . ucfirst((string) $sow['status']) . (!empty($sow['notes']) ? ' · Notes: ' . $sow['notes'] : ''),
        'action_label' => 'Edit profile',
        'action_url' => url('/sows/edit.php?id=' . rawurlencode($sowId)),
    ];
}

$timeline[] = [
    'category' => 'profile',
    'sort_date' => substr((string) ($sow['created_at'] ?? $today), 0, 19),
    'display_date' => format_date($sow['created_at'] ?? null),
    'badge' => 'Profile Created',
    'badge_class' => 'status-healthy',
    'title' => $sow['name'] . ' joined the herd directory',
    'body' => 'Registered with Ear Tag #' . $sow['tag_number'] . ' under initial status "' . ucfirst((string) $sow['status']) . '".',
    'action_label' => null,
    'action_url' => null,
];

usort($timeline, static fn (array $a, array $b): int => strcmp($b['sort_date'], $a['sort_date']));

$pageTitle = $sow['name'];
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<style>
.fb-profile-shell {
    width: 100%;
    max-width: none;
}
.fb-cover-card {
    padding: 0;
    overflow: hidden;
    margin-bottom: 1.5rem;
}
.fb-cover-banner {
    position: relative;
    width: 100%;
    height: 250px;
    background: linear-gradient(125deg, #123222 0%, #214e34 50%, #3d7554 100%);
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
}
.fb-cover-blur-bg {
    position: absolute;
    inset: -20px;
    width: calc(100% + 40px);
    height: calc(100% + 40px);
    object-fit: cover;
    filter: blur(18px) brightness(0.65);
    transform: scale(1.06);
}
.fb-cover-main-img {
    position: relative;
    z-index: 1;
    max-width: 100%;
    max-height: 100%;
    width: auto;
    height: 100%;
    object-fit: contain;
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.35);
}
.fb-cover-pattern {
    position: absolute;
    inset: 0;
    background-image: radial-gradient(rgba(255, 255, 255, 0.1) 1px, transparent 1px);
    background-size: 22px 22px;
    opacity: 0.45;
}
.fb-cover-upload-btn {
    position: absolute;
    right: 18px;
    bottom: 16px;
    z-index: 3;
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    padding: 0.55rem 0.95rem;
    border-radius: 10px;
    background: rgba(255, 253, 248, 0.95);
    color: #123222;
    font-size: 0.82rem;
    font-weight: 700;
    cursor: pointer;
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.28);
    border: 1px solid rgba(0, 0, 0, 0.08);
    transition: transform 140ms ease, background 140ms ease;
}
.fb-cover-upload-btn:hover {
    background: #ffffff;
    transform: translateY(-1px);
}
.fb-profile-header-bar {
    position: relative;
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    justify-content: space-between;
    gap: 1.25rem;
    padding: 0 2rem 1.5rem 2rem;
}
.fb-identity-group {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    gap: 1.25rem;
    margin-top: -56px;
    position: relative;
    z-index: 2;
}
.fb-avatar-ring {
    width: 120px;
    height: 120px;
    border-radius: 24px;
    border: 4px solid var(--paper);
    background: var(--forest-50);
    box-shadow: 0 10px 26px rgba(0, 0, 0, 0.18);
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    flex: 0 0 120px;
}
.fb-avatar-ring img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.fb-avatar-initial {
    font-family: Georgia, serif;
    font-size: 2.85rem;
    font-weight: 700;
    color: var(--forest-800);
}
html[data-theme="dark"] .fb-avatar-initial {
    color: #c5ebd0;
}
.fb-name-meta {
    padding-bottom: 0.25rem;
}
.fb-name-row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.7rem;
    margin-bottom: 0.3rem;
}
.fb-name-row h1 {
    margin: 0;
    font-size: clamp(1.85rem, 3vw, 2.5rem);
    line-height: 1.1;
}
.fb-sub-stats {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.65rem;
    font-size: 0.88rem;
    color: var(--muted);
    font-weight: 600;
}

/* Facebook Cover Photo Crop / Pan / Zoom Modal */
.fb-crop-modal-backdrop {
    position: fixed;
    inset: 0;
    z-index: 80;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 1rem;
    background: rgba(10, 18, 14, 0.78);
    backdrop-filter: blur(5px);
}
.fb-crop-modal-backdrop.is-open {
    display: flex;
}
.fb-crop-modal {
    width: 100%;
    max-width: 680px;
    padding: 1.35rem;
    background: var(--paper);
    border: 1px solid var(--line);
    border-radius: 18px;
    box-shadow: 0 24px 60px rgba(0, 0, 0, 0.45);
}
.fb-crop-modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding-bottom: 0.85rem;
    margin-bottom: 1rem;
    border-bottom: 1px solid var(--line);
}
.fb-crop-toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.65rem;
    margin-bottom: 0.85rem;
}
.fb-aspect-pills {
    display: inline-flex;
    gap: 0.35rem;
    background: var(--cream);
    padding: 0.25rem;
    border-radius: 9px;
    border: 1px solid var(--line);
}
.fb-aspect-btn {
    border: 0;
    background: transparent;
    color: var(--muted);
    padding: 0.38rem 0.75rem;
    border-radius: 7px;
    font-size: 0.78rem;
    font-weight: 700;
    cursor: pointer;
}
.fb-aspect-btn.active {
    background: var(--forest-800);
    color: #ffffff;
}
html[data-theme="dark"] .fb-aspect-btn.active {
    background: #2f7a50;
}
.fb-crop-stage {
    width: 100%;
    display: flex;
    justify-content: center;
    background: #0d1411;
    border-radius: 12px;
    padding: 0.85rem;
    overflow: hidden;
}
.fb-crop-viewport {
    position: relative;
    width: 100%;
    max-width: 560px;
    aspect-ratio: 16 / 9;
    overflow: hidden;
    border-radius: 8px;
    box-shadow: 0 0 0 2px rgba(255, 255, 255, 0.82), 0 10px 26px rgba(0, 0, 0, 0.5);
    cursor: grab;
    touch-action: none;
    user-select: none;
    background: #18231e;
}
.fb-crop-viewport:active {
    cursor: grabbing;
}
.fb-crop-viewport canvas {
    display: block;
    width: 100%;
    height: 100%;
}
.fb-crop-hint {
    position: absolute;
    bottom: 10px;
    left: 50%;
    transform: translateX(-50%);
    background: rgba(15, 25, 20, 0.82);
    color: #ffffff;
    font-size: 0.74rem;
    font-weight: 700;
    padding: 0.32rem 0.8rem;
    border-radius: 999px;
    pointer-events: none;
    white-space: nowrap;
}
.fb-crop-controls {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    margin-top: 0.9rem;
}
.fb-zoom-wrap {
    display: flex;
    align-items: center;
    gap: 0.65rem;
    flex: 1 1 240px;
    font-size: 0.82rem;
    font-weight: 700;
    color: var(--muted);
}
.fb-zoom-wrap input[type="range"] {
    min-height: auto;
    padding: 0;
    accent-color: var(--forest-800);
    cursor: pointer;
}
.fb-crop-footer {
    display: flex;
    justify-content: flex-end;
    gap: 0.65rem;
    margin-top: 1.15rem;
    padding-top: 0.95rem;
    border-top: 1px solid var(--line);
}

/* Balanced Full-Width 2-Column Social Profile Body */
.fb-body-grid {
    display: grid;
    grid-template-columns: minmax(320px, 0.9fr) minmax(0, 1.55fr);
    gap: 1.5rem;
    align-items: start;
}
@media (max-width: 960px) {
    .fb-body-grid {
        grid-template-columns: 1fr;
    }
    .fb-profile-header-bar {
        padding: 0 1.15rem 1.25rem 1.15rem;
    }
    .fb-avatar-ring {
        width: 92px;
        height: 92px;
        flex-basis: 92px;
    }
}
.fb-left-rail {
    display: grid;
    gap: 1.25rem;
}
.fb-side-card {
    padding: 1.4rem;
}
.fb-side-card h2 {
    font-size: 1.18rem;
    margin: 0 0 0.85rem 0;
}
.next-step-item {
    padding: 0.9rem;
    border-radius: 12px;
    border: 1px solid var(--line);
    background: var(--cream);
    margin-bottom: 0.75rem;
}
.next-step-item:last-child {
    margin-bottom: 0;
}
.next-step-item.tone-danger {
    border-left: 4px solid var(--danger);
}
.next-step-item.tone-warning {
    border-left: 4px solid #c49b52;
}
.next-step-item.tone-primary {
    border-left: 4px solid var(--forest-700);
}
.fb-bio-list {
    display: grid;
    gap: 0.65rem;
    margin: 0;
}
.fb-bio-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 0.75rem;
    padding-bottom: 0.6rem;
    border-bottom: 1px solid var(--line);
    font-size: 0.88rem;
}
.fb-bio-row:last-child {
    border-bottom: 0;
    padding-bottom: 0;
}
.fb-bio-row span {
    color: var(--muted);
}

/* Social Timeline Composer & Feed */
.composer-card {
    padding: 1.35rem;
    margin-bottom: 1.25rem;
}
.composer-row {
    display: flex;
    gap: 0.85rem;
    align-items: flex-start;
}
.composer-footer {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    margin-top: 0.85rem;
    padding-top: 0.85rem;
    border-top: 1px solid var(--line);
}
.timeline-header-card {
    padding: 1.1rem 1.35rem;
    margin-bottom: 1rem;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
}
.timeline-filters {
    display: inline-flex;
    gap: 0.35rem;
    background: var(--cream);
    padding: 0.25rem;
    border-radius: 10px;
    border: 1px solid var(--line);
}
.tl-filter-btn {
    border: 0;
    background: transparent;
    color: var(--muted);
    padding: 0.42rem 0.8rem;
    border-radius: 8px;
    font-size: 0.82rem;
    font-weight: 700;
    cursor: pointer;
}
.tl-filter-btn.active {
    background: var(--forest-800);
    color: #ffffff;
}
html[data-theme="dark"] .tl-filter-btn.active {
    background: #2f7a50;
}
.timeline-stream {
    display: grid;
    gap: 1rem;
}
.timeline-post {
    padding: 1.3rem 1.45rem;
    position: relative;
}
.timeline-post-top {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    margin-bottom: 0.6rem;
}
.timeline-post-meta {
    display: flex;
    align-items: center;
    gap: 0.65rem;
}
.timeline-date {
    font-size: 0.8rem;
    color: var(--muted);
    font-weight: 600;
}
.timeline-post h3 {
    margin: 0 0 0.4rem 0;
    font-size: 1.08rem;
    color: var(--forest-950);
}
html[data-theme="dark"] .timeline-post h3 {
    color: #f6faf7;
}
.timeline-post p {
    margin: 0;
    font-size: 0.9rem;
    color: var(--muted);
    line-height: 1.55;
}
.timeline-post-footer {
    margin-top: 0.9rem;
    padding-top: 0.75rem;
    border-top: 1px solid var(--line);
    display: flex;
    justify-content: flex-end;
}
</style>

<div class="fb-profile-shell">
    <a class="back-link" href="<?= e(url('/sows/index.php')) ?>">&larr; Back to herd records</a>

    <!-- Facebook-Style Cover & Profile Header -->
    <section class="card fb-cover-card">
        <div class="fb-cover-banner">
            <?php if (!empty($sow['photo_url'])): ?>
                <img class="fb-cover-blur-bg" src="<?= e($sow['photo_url']) ?>" alt="" aria-hidden="true">
                <img class="fb-cover-main-img" src="<?= e($sow['photo_url']) ?>" alt="<?= e($sow['name']) ?> photo">
            <?php else: ?>
                <div class="fb-cover-pattern" aria-hidden="true"></div>
            <?php endif; ?>

            <?php if (!$isArchived): ?>
                <button type="button" id="open-cover-picker-btn" class="fb-cover-upload-btn" title="Upload or adjust sow photo">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/>
                        <circle cx="12" cy="13" r="4"/>
                    </svg>
                    <span><?= !empty($sow['photo_url']) ? 'Update & adjust photo' : 'Add cover photo' ?></span>
                </button>
            <?php endif; ?>
        </div>

        <div class="fb-profile-header-bar">
            <div class="fb-identity-group">
                <div class="fb-avatar-ring">
                    <?php if (!empty($sow['photo_url'])): ?>
                        <img src="<?= e($sow['photo_url']) ?>" alt="<?= e($sow['name']) ?>">
                    <?php else: ?>
                        <span class="fb-avatar-initial"><?= e(strtoupper(mb_substr($sow['name'], 0, 1))) ?></span>
                    <?php endif; ?>
                </div>

                <div class="fb-name-meta">
                    <div class="fb-name-row">
                        <h1><?= e($sow['name']) ?></h1>
                        <span class="status status-<?= e($sow['status']) ?>"><?= e(ucfirst($sow['status'])) ?></span>
                        <?php if ($isArchived): ?>
                            <span class="status status-pending">Archived</span>
                        <?php endif; ?>
                    </div>
                    <div class="fb-sub-stats">
                        <span>Ear Tag <strong>#<?= e($sow['tag_number']) ?></strong></span>
                        <span>&bull;</span>
                        <span><?= count($breedingRecords) ?> breeding record(s)</span>
                        <span>&bull;</span>
                        <span><?= count($careActivities) ?> care task(s)</span>
                    </div>
                </div>
            </div>

            <?php if (!$isArchived): ?>
                <div class="button-row">
                    <a class="button button-secondary button-small" href="<?= e(url('/sows/edit.php?id=' . rawurlencode($sowId))) ?>">Edit profile</a>
                    <a class="button button-secondary button-small" href="<?= e(url('/care/create.php?sow_id=' . rawurlencode($sowId))) ?>">+ Schedule care</a>
                    <a class="button button-small" href="<?= e(url('/breeding/create.php?sow_id=' . rawurlencode($sowId))) ?>">+ Add breeding</a>
                </div>
            <?php else: ?>
                <form method="post" style="margin:0;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="restore">
                    <button class="button button-small" type="submit">Restore to active herd</button>
                </form>
            <?php endif; ?>
        </div>
    </section>

    <!-- Facebook-Style Cover Photo Crop / Pan / Zoom / Aspect Ratio Modal -->
    <?php if (!$isArchived): ?>
        <div id="fb-crop-modal-backdrop" class="fb-crop-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="fb-crop-modal-title">
            <div class="fb-crop-modal">
                <div class="fb-crop-modal-header">
                    <div>
                        <span class="eyebrow" style="margin-bottom:0.15rem;">Photo Framing Studio</span>
                        <h2 id="fb-crop-modal-title" style="margin:0;font-size:1.2rem;">Adjust sow photo &amp; aspect ratio</h2>
                    </div>
                    <button type="button" id="close-crop-modal-btn" class="button button-secondary button-small" style="min-height:34px;padding:0.35rem 0.75rem;">&times; Close</button>
                </div>

                <form id="fb-cover-upload-form" method="post" enctype="multipart/form-data" style="margin:0;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="upload_photo">
                    <input id="fb-cover-file-input" type="file" name="sow_photo" accept="image/jpeg,image/png,image/webp" style="display:none;">

                    <div class="fb-crop-toolbar">
                        <div class="fb-aspect-pills" role="group" aria-label="Aspect ratio">
                            <button type="button" class="fb-aspect-btn active" data-aspect="16/9" data-w="1200" data-h="675">16:9 Wide Cover</button>
                            <button type="button" class="fb-aspect-btn" data-aspect="4/3" data-w="1000" data-h="750">4:3 Card</button>
                            <button type="button" class="fb-aspect-btn" data-aspect="1/1" data-w="900" data-h="900">1:1 Square</button>
                        </div>
                        <button type="button" id="choose-another-photo-btn" class="text-link" style="background:none;border:0;padding:0;cursor:pointer;font-size:0.82rem;">Choose another file</button>
                    </div>

                    <div class="fb-crop-stage">
                        <div id="fb-crop-viewport" class="fb-crop-viewport">
                            <canvas id="fb-crop-canvas" width="1200" height="675"></canvas>
                            <span class="fb-crop-hint">Drag photo to reposition</span>
                        </div>
                    </div>

                    <div class="fb-crop-controls">
                        <label class="fb-zoom-wrap" for="fb-crop-zoom">
                            <span>Zoom</span>
                            <input id="fb-crop-zoom" type="range" min="1" max="3" step="0.02" value="1">
                            <span id="fb-zoom-label">1.0x</span>
                        </label>
                        <button type="button" id="fb-reset-crop-btn" class="button button-secondary button-small" style="min-height:34px;padding:0.35rem 0.75rem;font-size:0.78rem;">Center &amp; reset</button>
                    </div>

                    <div class="fb-crop-footer">
                        <button type="button" id="cancel-crop-modal-btn" class="button button-secondary button-small">Cancel</button>
                        <button type="submit" id="save-cover-photo-btn" class="button button-small">Save &amp; upload photo</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <!-- 2-Column Social Layout -->
    <div class="fb-body-grid">
        <!-- Left Rail -->
        <aside class="fb-left-rail">
            <!-- What to Do Next / Action Advisor -->
            <section class="card fb-side-card">
                <span class="eyebrow">Smart Farm Advisor</span>
                <h2>What to do next</h2>
                <?php if (!$nextSteps): ?>
                    <div class="next-step-item tone-primary">
                        <strong style="display:block;font-size:0.92rem;margin-bottom:0.2rem;">Everything is up to date</strong>
                        <p style="margin:0;font-size:0.84rem;color:var(--muted);">No overdue tasks or missing records for <?= e($sow['name']) ?> right now.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($nextSteps as $step): ?>
                        <div class="next-step-item tone-<?= e($step['tone']) ?>">
                            <strong style="display:block;font-size:0.92rem;margin-bottom:0.2rem;"><?= e($step['title']) ?></strong>
                            <p style="margin:0 0 <?= $step['cta_url'] ? '0.6rem' : '0' ?> 0;font-size:0.84rem;color:var(--muted);line-height:1.45;"><?= e($step['desc']) ?></p>
                            <?php if ($step['cta_url']): ?>
                                <a class="text-link" style="font-size:0.82rem;" href="<?= e($step['cta_url']) ?>"><?= e($step['cta_label']) ?> &rarr;</a>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>

            <!-- Intro / Bio Card -->
            <section class="card fb-side-card">
                <span class="eyebrow">Profile Details</span>
                <h2>Intro &amp; Barn Notes</h2>
                <p style="font-size:0.9rem;color:var(--muted);line-height:1.55;margin-bottom:1rem;">
                    <?= !empty($sow['notes']) ? nl2br(e($sow['notes'])) : 'No care or feeding notes added yet. Click "Edit profile" to add breed, parity, or feeding details.' ?>
                </p>
                <div class="fb-bio-list">
                    <div class="fb-bio-row">
                        <span>Ear Tag</span>
                        <strong>#<?= e($sow['tag_number']) ?></strong>
                    </div>
                    <div class="fb-bio-row">
                        <span>Current Status</span>
                        <strong><?= e(ucfirst($sow['status'])) ?></strong>
                    </div>
                    <div class="fb-bio-row">
                        <span>114-Day Farrowing</span>
                        <strong><?= $latestBreeding ? e(format_date($latestBreeding['expected_farrowing_date'])) : 'Not bred yet' ?></strong>
                    </div>
                    <div class="fb-bio-row">
                        <span>Joined Herd</span>
                        <strong><?= e(format_date($sow['created_at'] ?? null)) ?></strong>
                    </div>
                    <div class="fb-bio-row">
                        <span>Last Updated</span>
                        <strong><?= e(format_date($sow['updated_at'] ?? null)) ?></strong>
                    </div>
                </div>
            </section>

            <!-- Lifecycle Controls -->
            <section class="card fb-side-card" style="border-color:#e5c6c1;">
                <span class="eyebrow" style="color:var(--danger);">Record Management</span>
                <h2 style="font-size:1.08rem;">Archive or Delete</h2>
                <p style="font-size:0.84rem;color:var(--muted);margin-bottom:0.9rem;">
                    Archive to hide from active lists while keeping history, or permanently erase all records.
                </p>
                <div style="display:grid;gap:0.6rem;">
                    <?php if (!$isArchived): ?>
                        <form method="post" data-confirm="Archive this sow record?" style="margin:0;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="archive">
                            <button class="button button-secondary button-small button-wide" type="submit">Archive sow</button>
                        </form>
                    <?php endif; ?>
                    <form method="post" data-confirm="Permanently delete this sow and all linked breeding and care records? This cannot be undone." style="margin:0;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete_permanent">
                        <button class="button button-danger button-small button-wide" type="submit">Delete permanently</button>
                    </form>
                </div>
            </section>
        </aside>

        <!-- Right Main Feed: Quick Post Composer + Activity Timeline -->
        <main>
            <?php if (!$isArchived): ?>
                <!-- Facebook-Style Quick Update / Observation Composer -->
                <section class="card composer-card" aria-label="Post a timeline update">
                    <form method="post" style="margin:0;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="quick_timeline_post">
                        <div class="composer-row">
                            <span class="avatar" style="flex:0 0 40px;width:40px;height:40px;"><?= e(strtoupper(mb_substr($sow['name'], 0, 1))) ?></span>
                            <div style="flex:1;min-width:0;">
                                <textarea name="timeline_note" rows="2" maxlength="500" placeholder="Log a quick update on <?= e($sow['name']) ?> (e.g., appetite check, heat signs, medication given)..." style="min-height:68px;"></textarea>
                            </div>
                        </div>
                        <div class="composer-footer">
                            <div style="display:flex;align-items:center;gap:0.5rem;">
                                <label for="quick-status-select" style="font-size:0.8rem;font-weight:700;color:var(--muted);">Update status:</label>
                                <select id="quick-status-select" name="quick_status" style="min-height:36px;padding:0.35rem 0.7rem;width:auto;font-size:0.82rem;">
                                    <option value="">Keep current (<?= e(ucfirst($sow['status'])) ?>)</option>
                                    <option value="healthy">Healthy</option>
                                    <option value="breeding">Breeding</option>
                                    <option value="gestating">Gestating</option>
                                    <option value="isolated">Isolated</option>
                                </select>
                            </div>
                            <button type="submit" class="button button-small">Post update to timeline</button>
                        </div>
                    </form>
                </section>
            <?php endif; ?>

            <div class="card timeline-header-card">
                <div>
                    <span class="eyebrow" style="margin-bottom:0.15rem;">Activity History</span>
                    <h2 style="margin:0;font-size:1.25rem;">Sow Timeline</h2>
                </div>
                <div class="timeline-filters" role="tablist" aria-label="Filter timeline">
                    <button type="button" class="tl-filter-btn active" data-tl-filter="all">All (<?= count($timeline) ?>)</button>
                    <button type="button" class="tl-filter-btn" data-tl-filter="breeding">Breeding (<?= count($breedingRecords) ?>)</button>
                    <button type="button" class="tl-filter-btn" data-tl-filter="care">Care (<?= count($careActivities) ?>)</button>
                </div>
            </div>

            <div class="timeline-stream" id="timeline-stream">
                <?php foreach ($timeline as $item): ?>
                    <article class="card timeline-post" data-tl-category="<?= e($item['category']) ?>">
                        <div class="timeline-post-top">
                            <div class="timeline-post-meta">
                                <span class="status <?= e($item['badge_class']) ?>"><?= e($item['badge']) ?></span>
                                <span class="timeline-date"><?= e($item['display_date']) ?></span>
                            </div>
                        </div>
                        <h3><?= e($item['title']) ?></h3>
                        <p><?= nl2br(e($item['body'])) ?></p>
                        <?php if (!empty($item['action_url'])): ?>
                            <div class="timeline-post-footer">
                                <a class="text-link" style="font-size:0.82rem;" href="<?= e($item['action_url']) ?>"><?= e($item['action_label']) ?> &rarr;</a>
                            </div>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        </main>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Timeline Filter Tabs
    const filterBtns = document.querySelectorAll('[data-tl-filter]');
    const posts = document.querySelectorAll('[data-tl-category]');

    filterBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            filterBtns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            const filter = btn.dataset.tlFilter;

            posts.forEach(function (post) {
                if (filter === 'all' || post.dataset.tlCategory === filter) {
                    post.style.display = '';
                } else {
                    post.style.display = 'none';
                }
            });
        });
    });

    // 2. Facebook-Style Cover Photo Crop / Pan / Zoom / Aspect-Ratio Studio
    const openPickerBtn = document.getElementById('open-cover-picker-btn');
    const chooseAnotherBtn = document.getElementById('choose-another-photo-btn');
    const fileInput = document.getElementById('fb-cover-file-input');
    const modalBackdrop = document.getElementById('fb-crop-modal-backdrop');
    const closeModalBtn = document.getElementById('close-crop-modal-btn');
    const cancelModalBtn = document.getElementById('cancel-crop-modal-btn');
    const uploadForm = document.getElementById('fb-cover-upload-form');

    const viewport = document.getElementById('fb-crop-viewport');
    const canvas = document.getElementById('fb-crop-canvas');
    if (!canvas || !fileInput || !modalBackdrop) return;

    const ctx = canvas.getContext('2d');
    const zoomSlider = document.getElementById('fb-crop-zoom');
    const zoomLabel = document.getElementById('fb-zoom-label');
    const resetCropBtn = document.getElementById('fb-reset-crop-btn');

    let loadedImg = null;
    let zoom = 1;
    let offsetX = 0;
    let offsetY = 0;
    let isDragging = false;
    let dragStartX = 0;
    let dragStartY = 0;

    function getBaseCoverSize() {
        if (!loadedImg) return { w: 0, h: 0 };
        const scale = Math.max(canvas.width / loadedImg.width, canvas.height / loadedImg.height);
        return { w: loadedImg.width * scale, h: loadedImg.height * scale };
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

    function renderCanvas() {
        if (!loadedImg) return;
        clampOffsets();
        const base = getBaseCoverSize();
        const drawW = base.w * zoom;
        const drawH = base.h * zoom;
        const x = (canvas.width - drawW) / 2 + offsetX;
        const y = (canvas.height - drawH) / 2 + offsetY;

        ctx.clearRect(0, 0, canvas.width, canvas.height);
        ctx.drawImage(loadedImg, x, y, drawW, drawH);
    }

    function openCropModalWithFile(file) {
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
                zoomLabel.textContent = '1.0x';
                modalBackdrop.classList.add('is-open');
                renderCanvas();
            };
            img.src = e.target.result;
        };
        reader.readAsDataURL(file);
    }

    function closeModal() {
        modalBackdrop.classList.remove('is-open');
        loadedImg = null;
        fileInput.value = '';
    }

    openPickerBtn?.addEventListener('click', () => fileInput.click());
    chooseAnotherBtn?.addEventListener('click', () => fileInput.click());
    closeModalBtn?.addEventListener('click', closeModal);
    cancelModalBtn?.addEventListener('click', closeModal);

    fileInput.addEventListener('change', () => {
        if (fileInput.files && fileInput.files[0]) {
            openCropModalWithFile(fileInput.files[0]);
        }
    });

    document.querySelectorAll('.fb-aspect-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.fb-aspect-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            canvas.width = parseInt(btn.dataset.w, 10);
            canvas.height = parseInt(btn.dataset.h, 10);
            viewport.style.aspectRatio = btn.dataset.aspect;
            renderCanvas();
        });
    });

    zoomSlider.addEventListener('input', function () {
        zoom = parseFloat(zoomSlider.value);
        zoomLabel.textContent = zoom.toFixed(1) + 'x';
        renderCanvas();
    });

    resetCropBtn.addEventListener('click', () => {
        zoom = 1;
        offsetX = 0;
        offsetY = 0;
        zoomSlider.value = '1';
        zoomLabel.textContent = '1.0x';
        renderCanvas();
    });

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
        const rect = viewport.getBoundingClientRect();
        const scaleX = canvas.width / rect.width;
        const scaleY = canvas.height / rect.height;

        offsetX += (pos.x - dragStartX) * scaleX;
        offsetY += (pos.y - dragStartY) * scaleY;
        dragStartX = pos.x;
        dragStartY = pos.y;
        renderCanvas();
    }

    function endDrag() {
        isDragging = false;
    }

    viewport.addEventListener('mousedown', startDrag);
    window.addEventListener('mousemove', moveDrag);
    window.addEventListener('mouseup', endDrag);

    viewport.addEventListener('touchstart', startDrag, { passive: false });
    window.addEventListener('touchmove', moveDrag, { passive: false });
    window.addEventListener('touchend', endDrag);

    let isExporting = false;
    uploadForm.addEventListener('submit', function (e) {
        if (!loadedImg || isExporting) return;
        e.preventDefault();
        isExporting = true;

        canvas.toBlob(function (blob) {
            if (blob) {
                const croppedFile = new File([blob], 'sow_cover_cropped.jpg', { type: 'image/jpeg' });
                const dt = new DataTransfer();
                dt.items.add(croppedFile);
                fileInput.files = dt.files;
            }
            uploadForm.submit();
        }, 'image/jpeg', 0.9);
    });
});
</script>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>