<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_auth();

$today = manila_today();
$userId = auth_user_id();
$token = access_token();

// Determine active month (YYYY-MM) and selected date (YYYY-MM-DD)
$rawMonth = (string) ($_GET['month'] ?? substr($today, 0, 7));
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $rawMonth)) {
    $rawMonth = substr($today, 0, 7);
}

$rawSelected = (string) ($_GET['date'] ?? $today);
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawSelected)) {
    $rawSelected = $today;
}

// Handle Add / Delete Date Notes
if (method_is('POST')) {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $targetDate = trim((string) ($_POST['note_date'] ?? $rawSelected));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $targetDate)) {
        $targetDate = $today;
    }
    $redirectMonth = substr($targetDate, 0, 7);

    try {
        if ($action === 'add_note') {
            $title = clean_text($_POST['title'] ?? '', 80);
            $noteText = trim((string) ($_POST['note_text'] ?? ''));
            if ($noteText === '') {
                throw new RuntimeException('Please enter a note before saving.');
            }
            if ($title === '') {
                $title = 'Farm Note';
            }

            $supabase->insert('calendar_notes', [
                'owner_id' => $userId,
                'note_date' => $targetDate,
                'title' => $title,
                'note_text' => $noteText,
            ], $token);

            flash('success', 'Note saved for ' . format_date($targetDate) . '.');
            redirect('/schedule/index.php?month=' . rawurlencode($redirectMonth) . '&date=' . rawurlencode($targetDate));
        }

        if ($action === 'delete_note') {
            $noteId = trim((string) ($_POST['note_id'] ?? ''));
            if ($noteId === '') {
                throw new RuntimeException('Missing note identifier.');
            }

            $supabase->delete('calendar_notes', [
                'id' => 'eq.' . $noteId,
                'owner_id' => 'eq.' . $userId,
            ], $token);

            flash('success', 'Calendar note deleted.');
            redirect('/schedule/index.php?month=' . rawurlencode($redirectMonth) . '&date=' . rawurlencode($targetDate));
        }
    } catch (Throwable $exception) {
        error_log('Calendar note action failed (' . $action . '): ' . $exception->getMessage());
        flash('error', $exception->getMessage());
        redirect('/schedule/index.php?month=' . rawurlencode($redirectMonth) . '&date=' . rawurlencode($targetDate));
    }
}

$loadError = null;
$notesWarning = null;

// 0. Load all registered sows separately (avoids PostgREST embedded join errors)
$allSows = [];
try {
    $sowsRaw = $supabase->select('sows', [
        'select' => 'id,name,tag_number,status,photo_url,archived_at',
        'owner_id' => 'eq.' . $userId,
        'order' => 'name.asc',
    ], $token);
    $allSows = is_array($sowsRaw) ? $sowsRaw : [];
} catch (Throwable $exception) {
    error_log('Schedule sows fetch failed: ' . $exception->getMessage());
    $allSows = [];
}

$sowLookup = [];
$activeSows = [];
foreach ($allSows as $s) {
    $sid = (string) ($s['id'] ?? '');
    if ($sid !== '') {
        $sowLookup[$sid] = $s;
        if (($s['archived_at'] ?? null) === null) {
            $activeSows[$sid] = $s;
        }
    }
}

// 1. Load active breeding / gestation records without nested sows(...) join
try {
    $rows = $supabase->select('breeding_records', [
        'select' => 'id,sow_id,breeding_date,expected_farrowing_date',
        'owner_id' => 'eq.' . $userId,
        'order' => 'breeding_date.desc',
    ], $token);
    $rows = is_array($rows) ? $rows : [];
} catch (Throwable $exception) {
    error_log('Schedule failed: ' . $exception->getMessage());
    $rows = [];
    $loadError = 'We could not load the gestation schedule.';
}

$latest = [];
foreach ($rows as $row) {
    $sid = (string) ($row['sow_id'] ?? '');
    if ($sid === '' || !isset($sowLookup[$sid])) {
        continue;
    }
    $sowInfo = $sowLookup[$sid];
    if (($sowInfo['archived_at'] ?? null) === null && !isset($latest[$sid])) {
        $row['sow_resolved'] = $sowInfo;
        $latest[$sid] = $row;
    }
}
$schedule = array_values($latest);
usort($schedule, static fn (array $a, array $b): int => strcmp((string) $a['expected_farrowing_date'], (string) $b['expected_farrowing_date']));

$sowsInSchedule = [];
foreach ($schedule as $rec) {
    $sowsInSchedule[(string) ($rec['sow_id'] ?? '')] = true;
}
$unbredActiveSows = [];
foreach ($activeSows as $sid => $sowObj) {
    if (!isset($sowsInSchedule[$sid])) {
        $unbredActiveSows[] = $sowObj;
    }
}

// 2. Load scheduled care activities without nested sows(...) join
try {
    $careRows = $supabase->select('care_activities', [
        'select' => 'id,sow_id,activity_type,scheduled_date,completed_at',
        'owner_id' => 'eq.' . $userId,
        'order' => 'scheduled_date.asc',
    ], $token);
    $careRows = is_array($careRows) ? $careRows : [];
} catch (Throwable $exception) {
    error_log('Schedule care failed: ' . $exception->getMessage());
    $careRows = [];
}

// 3. Load custom calendar date notes
try {
    $calendarNotes = $supabase->select('calendar_notes', [
        'select' => 'id,note_date,title,note_text,created_at',
        'owner_id' => 'eq.' . $userId,
        'order' => 'created_at.asc',
    ], $token);
    $calendarNotes = is_array($calendarNotes) ? $calendarNotes : [];
} catch (Throwable $exception) {
    error_log('Calendar notes load failed: ' . $exception->getMessage());
    $calendarNotes = [];
    $notesWarning = 'Calendar notes table is not set up yet in Supabase. Run the calendar_notes SQL snippet to enable saving date notes.';
}

// Group events by YYYY-MM-DD for fast calendar rendering
$eventsByDate = [];
foreach ($schedule as $rec) {
    $d = (string) $rec['expected_farrowing_date'];
    $sowInfo = $rec['sow_resolved'] ?? [];
    $sowName = (string) ($sowInfo['name'] ?? 'Sow');
    $eventsByDate[$d][] = [
        'type' => 'farrowing',
        'label' => 'Farrowing: ' . $sowName,
        'sow_name' => $sowName,
        'photo_url' => (string) ($sowInfo['photo_url'] ?? ''),
        'detail' => 'Tag ' . ($sowInfo['tag_number'] ?? '—') . ' · Bred ' . format_date((string) $rec['breeding_date']),
        'url' => url('/sows/view.php?id=' . rawurlencode((string) $rec['sow_id'])),
    ];
}

foreach ($careRows as $act) {
    $sid = (string) ($act['sow_id'] ?? '');
    $sowInfo = $sowLookup[$sid] ?? [];
    if ($sowInfo === [] || ($sowInfo['archived_at'] ?? null) !== null) {
        continue;
    }
    $d = (string) $act['scheduled_date'];
    $sowName = (string) ($sowInfo['name'] ?? 'Sow');
    $actTitle = ucwords(str_replace('_', ' ', (string) $act['activity_type']));
    $eventsByDate[$d][] = [
        'type' => 'care',
        'label' => $actTitle . ': ' . $sowName,
        'sow_name' => $sowName,
        'photo_url' => (string) ($sowInfo['photo_url'] ?? ''),
        'detail' => ($act['completed_at'] ? 'Completed' : 'Pending') . ' · Tag ' . ($sowInfo['tag_number'] ?? '—'),
        'url' => url('/care/edit.php?id=' . rawurlencode((string) $act['id'])),
    ];
}

foreach ($calendarNotes as $note) {
    $d = (string) $note['note_date'];
    $eventsByDate[$d][] = [
        'type' => 'note',
        'id' => $note['id'],
        'label' => (string) $note['title'],
        'detail' => (string) $note['note_text'],
    ];
}

// Build Month Grid Calculations
$firstOfMonth = new DateTimeImmutable($rawMonth . '-01');
$prevMonth = $firstOfMonth->modify('-1 month')->format('Y-m');
$nextMonth = $firstOfMonth->modify('+1 month')->format('Y-m');
$monthLabel = $firstOfMonth->format('F Y');
$daysInMonth = (int) $firstOfMonth->format('t');
$startWeekday = (int) $firstOfMonth->format('w'); // 0 = Sun, 6 = Sat
$totalCells = (int) (ceil(($startWeekday + $daysInMonth) / 7) * 7);
$gridStart = $firstOfMonth->modify('-' . $startWeekday . ' days');

$selectedEvents = $eventsByDate[$rawSelected] ?? [];

function gestation_state(string $date, string $today): array
{
    $days = (int) (new DateTimeImmutable($today))->diff(new DateTimeImmutable($date))->format('%r%a');
    if ($days < 0) {
        return ['Past expected date', 'status-overdue', $days];
    }
    if ($days <= 7) {
        return ['Due soon', 'status-due', $days];
    }
    return ['On track', 'status-gestating', $days];
}

$pageTitle = 'Gestation & Farm Calendar';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<style>
[data-reveal] {
    opacity: 0;
    transform: translateY(16px) scale(0.988);
    transition: opacity 0.5s cubic-bezier(0.22, 1, 0.36, 1), transform 0.5s cubic-bezier(0.22, 1, 0.36, 1);
    transition-delay: var(--reveal-delay, 0ms);
}
[data-reveal].is-visible,
.table-card.schedule-table.is-visible {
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

.gcal-layout {
    display: grid;
    grid-template-columns: minmax(0, 1.75fr) minmax(305px, 0.85fr);
    gap: 1.25rem;
    align-items: start;
    margin-bottom: 2rem;
}
@media (max-width: 960px) {
    .gcal-layout {
        grid-template-columns: 1fr;
    }
}
.gcal-card {
    border-radius: 18px;
    border: 1px solid var(--line);
    box-shadow: var(--shadow);
}
.gcal-header {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    padding: 1.05rem 1.3rem;
    border-bottom: 1px solid var(--line);
}
.gcal-nav {
    display: flex;
    align-items: center;
    gap: 0.45rem;
    flex-wrap: wrap;
}
.gcal-legend {
    display: flex;
    flex-wrap: wrap;
    gap: 0.85rem;
    font-size: 0.76rem;
    font-weight: 700;
    color: var(--muted);
}
.gcal-legend span {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
}
.gcal-dot {
    width: 9px;
    height: 9px;
    border-radius: 50%;
    display: inline-block;
}
.gcal-dot.farrowing { background: #2f7a50; }
.gcal-dot.care { background: #b56c43; }
.gcal-dot.note { background: #c49b52; }

.gcal-weekdays {
    display: grid;
    grid-template-columns: repeat(7, minmax(0, 1fr));
    border-bottom: 1px solid var(--line);
    background: var(--forest-50);
}
.gcal-weekdays div {
    padding: 0.58rem 0.4rem;
    text-align: center;
    font-size: 0.72rem;
    font-weight: 800;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: var(--muted);
}
.gcal-grid {
    display: grid;
    grid-template-columns: repeat(7, minmax(0, 1fr));
}
.gcal-cell {
    min-height: 108px;
    padding: 0.45rem;
    border-right: 1px solid var(--line);
    border-bottom: 1px solid var(--line);
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
    text-decoration: none;
    color: var(--ink);
    transition: background-color 140ms ease;
    overflow: hidden;
}
.gcal-cell:nth-child(7n) {
    border-right: 0;
}
.gcal-cell:hover {
    background: var(--forest-50);
}
.gcal-cell.outside {
    opacity: 0.46;
}
.gcal-cell.selected {
    background: var(--forest-50);
    box-shadow: inset 0 0 0 2px var(--forest-700);
}
.gcal-day-num {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 26px;
    height: 26px;
    border-radius: 50%;
    font-size: 0.8rem;
    font-weight: 700;
}
.gcal-cell.today .gcal-day-num {
    background: var(--forest-800);
    color: #ffffff;
}
html[data-theme="dark"] .gcal-cell.today .gcal-day-num {
    background: #399160;
    color: #ffffff;
}
.gcal-pill {
    display: block;
    padding: 0.16rem 0.42rem;
    border-radius: 6px;
    font-size: 0.7rem;
    font-weight: 700;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.gcal-pill.farrowing {
    background: #dff0e4;
    color: #1c472d;
}
.gcal-pill.care {
    background: var(--earth-soft);
    color: #7d492b;
}
.gcal-pill.note {
    background: var(--gold-soft);
    color: #6b4e16;
}
html[data-theme="dark"] .gcal-pill.farrowing {
    background: #1f4531;
    color: #c5ebd0;
}
html[data-theme="dark"] .gcal-pill.care {
    background: #4a3022;
    color: #f7d2ba;
}
html[data-theme="dark"] .gcal-pill.note {
    background: #4a3b1d;
    color: #fce7b6;
}
.gcal-more {
    font-size: 0.68rem;
    font-weight: 700;
    color: var(--muted);
    padding-left: 0.25rem;
}
.gcal-drawer {
    padding: 1.35rem;
    border-radius: 18px;
    position: sticky;
    top: 1.5rem;
}
.gcal-event-list {
    display: grid;
    gap: 0.65rem;
    margin: 1rem 0 1.25rem;
}
.gcal-event-card {
    padding: 0.8rem 0.9rem;
    border-radius: 12px;
    border: 1px solid var(--line);
    background: var(--cream);
    transition: transform 0.18s ease, border-color 0.18s ease;
}
.gcal-event-card:hover {
    transform: translateY(-1px);
    border-color: rgba(47, 122, 80, 0.45);
}
.gcal-event-card header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    margin-bottom: 0.45rem;
}
.gcal-event-sow {
    display: flex;
    align-items: center;
    gap: 0.6rem;
}
.gcal-sow-thumb {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    object-fit: cover;
    flex-shrink: 0;
    border: 1.5px solid var(--line);
    background: linear-gradient(135deg, #214e34, #367852);
    color: #ffffff;
    display: inline-grid;
    place-items: center;
    font-weight: 800;
    font-size: 1rem;
}
.gcal-event-card p {
    margin: 0;
    font-size: 0.84rem;
    color: var(--muted);
    line-height: 1.45;
}
.sched-table-sow {
    display: inline-flex;
    align-items: center;
    gap: 0.75rem;
    text-decoration: none;
    color: inherit;
}
.sched-unbred-section {
    margin-top: 1.5rem;
}
.sched-unbred-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
    gap: 1rem;
    margin-top: 0.85rem;
}
.sched-unbred-card {
    border-radius: 18px;
    border: 1px solid var(--line);
    background: var(--paper);
    overflow: hidden;
    display: flex;
    flex-direction: column;
    transition: transform 0.22s ease, border-color 0.22s ease;
}
html[data-theme="dark"] .sched-unbred-card {
    background: #14221b;
}
.sched-unbred-card:hover {
    transform: translateY(-3px);
    border-color: rgba(47, 122, 80, 0.5);
}
.sched-unbred-hero {
    height: 140px;
    background: linear-gradient(135deg, #1d4e34 0%, #0e2418 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}
.sched-unbred-hero img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
@media (max-width: 640px) {
    .gcal-cell {
        min-height: 74px;
        padding: 0.3rem;
    }
    .gcal-pill {
        font-size: 0.62rem;
        padding: 0.1rem 0.25rem;
    }
}
</style>

<div class="page-heading" data-reveal>
    <div>
        <span class="eyebrow">114-day schedule &amp; farm planner</span>
        <h1>Gestation &amp; Farm Calendar</h1>
        <p>Browse expected farrowing dates, scheduled care, and add custom notes to any calendar date.</p>
    </div>
    <div class="button-row">
        <a class="button button-secondary" href="<?= e(url('/care/create.php')) ?>">Schedule care</a>
        <a class="button" href="<?= e(url('/breeding/create.php')) ?>">Add breeding</a>
    </div>
</div>

<?php if ($loadError): ?><div class="form-alert"><?= e($loadError) ?></div><?php endif; ?>
<?php if ($notesWarning): ?><div class="info-banner"><?= e($notesWarning) ?></div><?php endif; ?>

<!-- Interactive Google Calendar-Style Workspace -->
<section class="gcal-layout" aria-label="Farm Calendar">
    <div class="card gcal-card" data-reveal style="padding:0;overflow:hidden;">
        <div class="gcal-header">
            <div class="gcal-nav">
                <a class="button button-secondary button-small" href="<?= e(url('/schedule/index.php?month=' . rawurlencode($prevMonth) . '&date=' . rawurlencode($prevMonth . '-01'))) ?>" aria-label="Previous month">&lsaquo; Prev</a>
                <a class="button button-secondary button-small" href="<?= e(url('/schedule/index.php?month=' . rawurlencode(substr($today, 0, 7)) . '&date=' . rawurlencode($today))) ?>">Today</a>
                <a class="button button-secondary button-small" href="<?= e(url('/schedule/index.php?month=' . rawurlencode($nextMonth) . '&date=' . rawurlencode($nextMonth . '-01'))) ?>" aria-label="Next month">Next &rsaquo;</a>
                <h2 style="margin:0 0 0 0.5rem;font-size:1.25rem;"><?= e($monthLabel) ?></h2>
            </div>
            <div class="gcal-legend">
                <span><i class="gcal-dot farrowing"></i> Farrowing</span>
                <span><i class="gcal-dot care"></i> Care</span>
                <span><i class="gcal-dot note"></i> Date Note</span>
            </div>
        </div>

        <div class="gcal-weekdays">
            <div>Sun</div><div>Mon</div><div>Tue</div><div>Wed</div><div>Thu</div><div>Fri</div><div>Sat</div>
        </div>

        <div class="gcal-grid">
            <?php for ($i = 0; $i < $totalCells; $i++):
                $cellDateObj = $gridStart->modify('+' . $i . ' days');
                $cellDate = $cellDateObj->format('Y-m-d');
                $cellMonth = $cellDateObj->format('Y-m');
                $isOutside = $cellMonth !== $rawMonth;
                $isToday = $cellDate === $today;
                $isSelected = $cellDate === $rawSelected;
                $dayEvents = $eventsByDate[$cellDate] ?? [];
                $classes = 'gcal-cell'
                    . ($isOutside ? ' outside' : '')
                    . ($isToday ? ' today' : '')
                    . ($isSelected ? ' selected' : '');
            ?>
                <a class="<?= e($classes) ?>" href="<?= e(url('/schedule/index.php?month=' . rawurlencode($cellMonth) . '&date=' . rawurlencode($cellDate))) ?>">
                    <span class="gcal-day-num"><?= e($cellDateObj->format('j')) ?></span>
                    <?php foreach (array_slice($dayEvents, 0, 3) as $ev): ?>
                        <span class="gcal-pill <?= e($ev['type']) ?>"><?= e($ev['label']) ?></span>
                    <?php endforeach; ?>
                    <?php if (count($dayEvents) > 3): ?>
                        <span class="gcal-more">+<?= count($dayEvents) - 3 ?> more</span>
                    <?php endif; ?>
                </a>
            <?php endfor; ?>
        </div>
    </div>

    <!-- Selected Date Inspector & Add Note Panel -->
    <aside class="card gcal-drawer" data-reveal style="--reveal-delay:60ms;" aria-label="Selected date details">
        <span class="eyebrow"><?= $rawSelected === $today ? 'Today' : 'Selected Date' ?></span>
        <h2 style="margin-bottom:0.2rem;"><?= e(format_date($rawSelected, 'l, M j, Y')) ?></h2>
        <p style="font-size:0.84rem;color:var(--muted);margin-bottom:0;">
            <?= count($selectedEvents) === 0 ? 'No events or notes on this date.' : count($selectedEvents) . ' item(s) scheduled' ?>
        </p>

        <?php if ($selectedEvents): ?>
            <div class="gcal-event-list">
                <?php foreach ($selectedEvents as $ev): ?>
                    <div class="gcal-event-card">
                        <header>
                            <span class="gcal-pill <?= e($ev['type']) ?>" style="display:inline-block;">
                                <?= $ev['type'] === 'farrowing' ? 'Expected Farrowing' : ($ev['type'] === 'care' ? 'Care Activity' : 'Date Note') ?>
                            </span>
                            <?php if ($ev['type'] === 'note' && !empty($ev['id'])): ?>
                                <form method="post" style="margin:0;" onsubmit="return confirm('Delete this date note?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete_note">
                                    <input type="hidden" name="note_id" value="<?= e((string) $ev['id']) ?>">
                                    <input type="hidden" name="note_date" value="<?= e($rawSelected) ?>">
                                    <button type="submit" class="text-link" style="background:none;border:0;padding:0;cursor:pointer;color:var(--danger);font-size:0.78rem;">Delete</button>
                                </form>
                            <?php elseif (!empty($ev['url'])): ?>
                                <a href="<?= e($ev['url']) ?>" style="font-size:0.78rem;font-weight:700;">Open &rsaquo;</a>
                            <?php endif; ?>
                        </header>

                        <?php if ($ev['type'] !== 'note'): ?>
                            <div class="gcal-event-sow">
                                <?php if (!empty($ev['photo_url'])): ?>
                                    <img src="<?= e($ev['photo_url']) ?>" alt="<?= e($ev['sow_name'] ?? 'Sow') ?>" class="gcal-sow-thumb">
                                <?php else: ?>
                                    <span class="gcal-sow-thumb"><?= e(strtoupper(mb_substr((string) ($ev['sow_name'] ?? 'S'), 0, 1))) ?></span>
                                <?php endif; ?>
                                <div>
                                    <strong style="display:block;font-size:0.96rem;margin-bottom:0.1rem;"><?= e($ev['label']) ?></strong>
                                    <p><?= e($ev['detail']) ?></p>
                                </div>
                            </div>
                        <?php else: ?>
                            <strong style="display:block;font-size:0.96rem;margin-bottom:0.15rem;"><?= e($ev['label']) ?></strong>
                            <p><?= nl2br(e($ev['detail'])) ?></p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" class="stack-form" style="border-top:1px solid var(--line);padding-top:1rem;margin-top:1rem;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_note">
            <input type="hidden" name="note_date" value="<?= e($rawSelected) ?>">
            <h3 style="font-size:1rem;margin:0;">Add note for <?= e(format_date($rawSelected, 'M j')) ?></h3>
            <label>
                <span>Title <small>(optional)</small></span>
                <input type="text" name="title" maxlength="80" placeholder="e.g., Check heat, Feed delivery, Pen prep">
            </label>
            <label>
                <span>Note</span>
                <textarea name="note_text" rows="3" required placeholder="Write farm, breeding, or reminder notes for this date..."></textarea>
            </label>
            <button type="submit" class="button button-wide">Save date note</button>
        </form>
    </aside>
</section>

<!-- 114-Day Gestation Schedule Table -->
<div class="rule-banner card" data-reveal><span class="rule-number">114</span><div><strong>Expected farrowing rule</strong><p>Breeding date + 114 calendar days. Dates are stored as calendar dates to avoid timezone shifts.</p></div></div>
<section class="card table-card schedule-table is-visible" data-reveal>
<?php if (!$schedule && !$loadError): ?>
    <div class="empty-state embedded"><span class="empty-icon"><?= nav_icon('calendar') ?></span><h2>Your gestation schedule is empty</h2><p>Add a breeding record to calculate and display an expected farrowing date.</p><a class="button" href="<?= e(url('/breeding/create.php')) ?>">Add breeding record</a></div>
<?php else: ?>
    <div class="responsive-table"><table>
        <thead><tr><th>Sow</th><th>Breeding date</th><th>Expected farrowing</th><th>Time remaining</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($schedule as $record):
            $sow = $record['sow_resolved'] ?? [];
            [$label, $class, $days] = gestation_state((string) $record['expected_farrowing_date'], $today);
        ?>
            <tr>
                <td>
                    <a class="sched-table-sow" href="<?= e(url('/sows/view.php?id=' . rawurlencode((string) $record['sow_id']))) ?>">
                        <?php if (!empty($sow['photo_url'])): ?>
                            <img src="<?= e($sow['photo_url']) ?>" alt="<?= e($sow['name'] ?? 'Sow') ?>" class="gcal-sow-thumb">
                        <?php else: ?>
                            <span class="gcal-sow-thumb"><?= e(strtoupper(mb_substr((string) ($sow['name'] ?? 'S'), 0, 1))) ?></span>
                        <?php endif; ?>
                        <span>
                            <strong class="table-primary" style="display:block;font-size:1.02rem;"><?= e($sow['name'] ?? 'Sow') ?></strong>
                            <small>Tag <?= e($sow['tag_number'] ?? '—') ?></small>
                        </span>
                    </a>
                </td>
                <td><?= e(format_date((string) $record['breeding_date'])) ?></td>
                <td><strong><?= e(format_date((string) $record['expected_farrowing_date'])) ?></strong></td>
                <td><?= $days < 0 ? e(abs($days) . ' days past') : e($days . ' days') ?></td>
                <td><span class="status <?= e($class) ?>"><?= e($label) ?></span></td>
                <td><a href="<?= e(url('/breeding/edit.php?id=' . rawurlencode((string) $record['id']))) ?>">Edit</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php endif; ?>
</section>
<p class="schedule-note" data-reveal>Status rule: 0–7 days is “Due soon,” more than 7 days is “On track,” and dates before today are “Past expected date.” Confirm actual farrowing events in farm notes.</p>

<?php if (!empty($unbredActiveSows)): ?>
    <section class="sched-unbred-section" data-reveal>
        <h2 style="margin:0 0 0.25rem;font-size:1.15rem;">Registered active sows awaiting a breeding record</h2>
        <p style="margin:0;color:var(--muted);font-size:0.85rem;">Add a breeding record to include these sows in the 114-day gestation table above.</p>
        <div class="sched-unbred-grid">
            <?php foreach ($unbredActiveSows as $uSow):
                $uId = (string) ($uSow['id'] ?? '');
                $uName = (string) ($uSow['name'] ?? 'Sow');
                $uTag = (string) ($uSow['tag_number'] ?? '');
                $uPhoto = (string) ($uSow['photo_url'] ?? '');
            ?>
                <article class="sched-unbred-card">
                    <div class="sched-unbred-hero">
                        <?php if ($uPhoto !== ''): ?>
                            <img src="<?= e($uPhoto) ?>" alt="<?= e($uName) ?>">
                        <?php else: ?>
                            <span class="animal-avatar large" style="width:64px;height:64px;font-size:1.55rem;">
                                <?= e(strtoupper(mb_substr($uName, 0, 1))) ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <div style="padding:0.9rem 1rem;display:flex;align-items:center;justify-content:space-between;gap:0.6rem;">
                        <div>
                            <strong style="display:block;font-size:1rem;"><?= e($uName) ?></strong>
                            <small style="color:var(--muted);">Tag <?= e($uTag !== '' ? $uTag : '—') ?></small>
                        </div>
                        <a class="button" style="padding:0.36rem 0.76rem;font-size:0.8rem;" href="<?= e(url('/breeding/create.php?sow_id=' . rawurlencode($uId))) ?>">
                            + Add breeding
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const revealEls = Array.from(document.querySelectorAll('[data-reveal]'));
    revealEls.forEach(el => {
        const rect = el.getBoundingClientRect();
        if (rect.top < window.innerHeight * 1.15) {
            el.classList.add('is-visible');
        }
    });
    if ('IntersectionObserver' in window) {
        const obs = new IntersectionObserver(entries => {
            entries.forEach(e => {
                if (e.isIntersecting) {
                    e.target.classList.add('is-visible');
                }
            });
        }, { threshold: 0.05 });
        revealEls.forEach(el => obs.observe(el));
    } else {
        revealEls.forEach(el => el.classList.add('is-visible'));
    }
});
</script>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>