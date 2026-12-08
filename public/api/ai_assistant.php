<?php
declare(strict_types=1);

ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');

set_exception_handler(static function (Throwable $e): void {
    http_response_code(500);
    echo json_encode(['error' => 'PHP Error: ' . $e->getMessage() . ' (Line ' . $e->getLine() . ')']);
    exit;
});

$projectRoot = dirname(__DIR__, 2);
$bootstrapFile = $projectRoot . '/includes/bootstrap.php';

if (!is_file($bootstrapFile)) {
    http_response_code(500);
    echo json_encode(['error' => 'Missing bootstrap file at: ' . $bootstrapFile]);
    exit;
}
require $bootstrapFile;

if (!is_authenticated()) {
    http_response_code(401);
    echo json_encode(['error' => 'Please sign in to use SowSure AI.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed.']);
    exit;
}

$rawBody = file_get_contents('php://input');
$payload = is_string($rawBody) && $rawBody !== '' ? json_decode($rawBody, true) : [];
if (!is_array($payload)) {
    $payload = $_POST;
}

$csrfToken = (string) ($payload['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
$sessionToken = (string) (
    $_SESSION['csrf_token']
    ?? $_SESSION['_csrf']
    ?? $_SESSION['_csrf_token']
    ?? $_SESSION['token']
    ?? ''
);

if ($csrfToken === '' || ($sessionToken !== '' && !hash_equals($sessionToken, $csrfToken))) {
    http_response_code(403);
    echo json_encode(['error' => 'Session expired. Refresh the page and try again.']);
    exit;
}

$question = mb_substr(trim((string) ($payload['message'] ?? '')), 0, 1500);
if ($question === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Type a question for SowSure AI first.']);
    exit;
}

$historyRaw = is_array($payload['history'] ?? null) ? $payload['history'] : [];

$geminiKey = trim((string) ($_ENV['GEMINI_API_KEY'] ?? getenv('GEMINI_API_KEY') ?: ''));
if ($geminiKey === '') {
    $envFile = $projectRoot . '/.env';
    if (is_file($envFile) && is_readable($envFile)) {
        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            if (str_starts_with($line, 'GEMINI_API_KEY=')) {
                $geminiKey = trim(substr($line, strlen('GEMINI_API_KEY=')), " \t\n\r\0\x0B\"'");
                break;
            }
        }
    }
}

if ($geminiKey === '') {
    http_response_code(500);
    echo json_encode(['error' => 'GEMINI_API_KEY is missing in .env. Add GEMINI_API_KEY=your_key to ' . $projectRoot . '/.env']);
    exit;
}

$userId = auth_user_id();
$token = access_token();
$today = manila_today();

$profile = ['full_name' => 'Farm Owner', 'farm_name' => 'My Farm'];
try {
    $fetchedProfile = current_profile();
    if (is_array($fetchedProfile)) {
        $profile = array_merge($profile, $fetchedProfile);
    }
} catch (Throwable $e) {
    error_log('AI Assistant profile fetch failed: ' . $e->getMessage());
}

$sows = [];
$archivedSows = [];
$breeding = [];
$care = [];

try {
    $sowsRaw = $supabase->select('sows', [
        'select' => 'id,name,tag_number,status,notes,archived_at',
        'owner_id' => 'eq.' . $userId,
        'archived_at' => 'is.null',
        'order' => 'name.asc',
    ], $token);
    $sows = is_array($sowsRaw) ? $sowsRaw : [];

    $archivedRaw = $supabase->select('sows', [
        'select' => 'id,name,tag_number,status,archived_at',
        'owner_id' => 'eq.' . $userId,
        'archived_at' => 'not.is.null',
        'order' => 'archived_at.desc',
    ], $token);
    $archivedSows = is_array($archivedRaw) ? $archivedRaw : [];

    $breedingRaw = $supabase->select('breeding_records', [
        'select' => 'id,sow_id,breeding_date,expected_farrowing_date,notes',
        'owner_id' => 'eq.' . $userId,
        'order' => 'breeding_date.desc',
        'limit' => '25',
    ], $token);
    $breeding = is_array($breedingRaw) ? $breedingRaw : [];

    $careRaw = $supabase->select('care_activities', [
        'select' => 'id,sow_id,activity_type,scheduled_date,completed_at,notes',
        'owner_id' => 'eq.' . $userId,
        'order' => 'scheduled_date.asc',
        'limit' => '35',
    ], $token);
    $care = is_array($careRaw) ? $careRaw : [];
} catch (Throwable $e) {
    error_log('AI Assistant context fetch failed: ' . $e->getMessage());
}

$sowById = [];
foreach ($sows as $s) {
    $sowById[$s['id']] = $s;
}

$latestBreedingBySow = [];
foreach ($breeding as $b) {
    $sid = $b['sow_id'] ?? '';
    if ($sid !== '' && isset($sowById[$sid]) && !isset($latestBreedingBySow[$sid])) {
        $latestBreedingBySow[$sid] = $b;
    }
}

$overdueCare = array_values(array_filter($care, static fn (array $c): bool =>
    empty($c['completed_at']) && ($c['scheduled_date'] ?? '') < $today && isset($sowById[$c['sow_id'] ?? ''])
));
$upcomingCare = array_values(array_filter($care, static fn (array $c): bool =>
    empty($c['completed_at']) && ($c['scheduled_date'] ?? '') >= $today && isset($sowById[$c['sow_id'] ?? ''])
));

$ownerName = trim((string) ($profile['full_name'] ?? 'Farm Owner'));
$farmName = trim((string) ($profile['farm_name'] ?? 'My Farm'));
$ownerUsername = trim((string) ($profile['username'] ?? ''));

$contextLines = [
    "FARM OWNER & WORKSPACE:",
    "- Owner Name: {$ownerName}" . ($ownerUsername !== '' ? " (@{$ownerUsername})" : ''),
    "- Farm Name: {$farmName}",
    "- Current Date (Asia/Manila): {$today}",
    "- Active Sows: " . count($sows) . " | Archived Sows: " . count($archivedSows),
    "",
    "ACTIVE HERD DETAILS:",
];

if (!$sows) {
    $contextLines[] = "- No active sows registered yet.";
} else {
    foreach ($sows as $s) {
        $line = "- Sow Name: {$s['name']} | Tag #: {$s['tag_number']} | Health Status: {$s['status']}";
        if (!empty($s['notes'])) {
            $line .= " | Notes: {$s['notes']}";
        }
        if (isset($latestBreedingBySow[$s['id']])) {
            $b = $latestBreedingBySow[$s['id']];
            $daysLeft = (int) (new DateTimeImmutable($today))->diff(new DateTimeImmutable($b['expected_farrowing_date']))->format('%r%a');
            $line .= " | Bred Date: {$b['breeding_date']} | Expected Farrowing (+114 days): {$b['expected_farrowing_date']} ({$daysLeft} days from today)";
        }
        $contextLines[] = $line;
    }
}

$contextLines[] = "";
$contextLines[] = "CARE SCHEDULE:";
$contextLines[] = "- Overdue incomplete tasks: " . count($overdueCare);
$contextLines[] = "- Upcoming incomplete tasks: " . count($upcomingCare);
foreach (array_slice($upcomingCare, 0, 10) as $c) {
    $sName = $sowById[$c['sow_id']]['name'] ?? 'Sow';
    $contextLines[] = "  * [{$c['scheduled_date']}] " . ucwords(str_replace('_', ' ', (string) $c['activity_type'])) . " for {$sName}" . (!empty($c['notes']) ? " ({$c['notes']})" : '');
}

$farmContextText = implode("\n", $contextLines);

$systemPrompt = <<<PROMPT
You are SowSure AI, an intelligent, warm, and deeply practical piggery management AI assistant (like Gemini or Claude) built directly into the SowSure web application.

CORE INTELLIGENCE & LANGUAGE RULES:
1. Understand ANY language, regional dialect, slang, or mixed phrasing the user writes in (English, Tagalog/Filipino, Bisaya/Cebuano, Hiligaynon, Taglish, Spanish, etc.) and effortlessly understand messages full of typos, misspellings, shorthand, or broken grammar without ever criticizing or correcting their spelling.
2. Always respond in the SAME language or natural mix (e.g., English, Tagalog, Bisaya, or Taglish) that the user used in their latest message.
3. Be genuinely helpful, conversational, and proactive—whether the user greets you ("hey", "kumusta"), asks about their farm owner/herd/dates, asks for piggery best practices (feeding rations, gestation nutrition, vaccination schedules, heat detection, farrowing prep, biosecurity, piglet care), or asks follow-up questions.
4. Ground answers in the LIVE FARM & HERD DATA below whenever relevant (naming specific sows, tag numbers, exact farrowing countdowns, farm name, or owner name).
5. Format responses cleanly using short paragraphs, **bold key terms**, and bullet points (`- `) so they are effortless to scan.
6. For animal sickness, fever, or drug dosages, provide practical immediate care/isolation steps and remind the farmer to consult a licensed veterinarian.

LIVE FARM & HERD DATA:
{$farmContextText}
PROMPT;

$contents = [];
foreach (array_slice($historyRaw, -12) as $turn) {
    if (!is_array($turn)) {
        continue;
    }
    $role = ($turn['role'] ?? '') === 'model' ? 'model' : 'user';
    $text = mb_substr(trim((string) ($turn['text'] ?? '')), 0, 1500);
    if ($text !== '' && !str_starts_with($text, '⚠️')) {
        $contents[] = [
            'role' => $role,
            'parts' => [['text' => $text]],
        ];
    }
}
$contents[] = [
    'role' => 'user',
    'parts' => [['text' => $question]],
];

// Fixed: use valid Gemini 2.5 Flash model endpoint
$endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent?key=' . rawurlencode($geminiKey);
$requestBody = json_encode([
    'systemInstruction' => [
        'parts' => [['text' => $systemPrompt]],
    ],
    'contents' => $contents,
    'generationConfig' => [
        'maxOutputTokens' => 850,
    ],
]);

if (!function_exists('curl_init') || !is_string($requestBody)) {
    http_response_code(500);
    echo json_encode(['error' => 'PHP cURL extension is not enabled on this server.']);
    exit;
}

$caCandidates = [
    $projectRoot . '/includes/cacert.pem',
    ini_get('curl.cainfo') ?: '',
    ini_get('openssl.cafile') ?: '',
    'D:/php/extras/ssl/cacert.pem',
    dirname(PHP_BINARY) . '/extras/ssl/cacert.pem',
];
$caBundle = '';
foreach ($caCandidates as $candidate) {
    if ($candidate !== '' && is_file($candidate)) {
        $caBundle = $candidate;
        break;
    }
}

$ch = curl_init($endpoint);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_POSTFIELDS, $requestBody);
curl_setopt($ch, CURLOPT_TIMEOUT, 25);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
if ($caBundle !== '') {
    curl_setopt($ch, CURLOPT_CAINFO, $caBundle);
}

$resp = curl_exec($ch);
if ($resp === false) {
    $curlErr = curl_error($ch);
    $ch = null;
    error_log('Gemini curl error: ' . $curlErr);
    http_response_code(502);
    echo json_encode(['error' => 'Could not reach Gemini API: ' . ($curlErr ?: 'Connection failed')]);
    exit;
}

$httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
$ch = null;

$decoded = json_decode($resp, true);
if ($httpCode < 200 || $httpCode >= 300) {
    $apiErr = $decoded['error']['message'] ?? ('Gemini API returned HTTP ' . $httpCode);
    http_response_code(502);
    echo json_encode(['error' => 'Gemini API error: ' . $apiErr]);
    exit;
}

$reply = $decoded['candidates'][0]['content']['parts'][0]['text'] ?? null;
if (!is_string($reply) || trim($reply) === '') {
    http_response_code(502);
    echo json_encode(['error' => 'Gemini returned an empty reply. Please try again.']);
    exit;
}

echo json_encode([
    'reply' => trim($reply),
    'mode' => 'gemini',
]);