<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/social_features.php';

header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['success' => false, 'error' => 'Method not allowed']); exit; }
$admin = getCurrentUser(false);
if (!$admin || empty($admin['verified'])) { http_response_code(403); echo json_encode(['success' => false, 'error' => 'Administrator access required']); exit; }
$input = getRequestInput();
if (!verifyCsrfToken(getRequestCsrfToken($input))) { http_response_code(403); echo json_encode(['success' => false, 'error' => 'Session expired. Refresh and try again.']); exit; }
foreach (['action', 'date', 'type', 'title', 'prompt', 'category'] as $field) {
    if (array_key_exists($field, $input) && !is_string($input[$field])) { http_response_code(400); echo json_encode(['success' => false, 'error' => 'Invalid request data']); exit; }
}
$action = (string)($input['action'] ?? 'save');
$date = trim((string)($input['date'] ?? ''));
$type = trim((string)($input['type'] ?? ''));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !in_array($type, ['discussion', 'question'], true)) {
    http_response_code(400); echo json_encode(['success' => false, 'error' => 'Choose a valid date and content type']); exit;
}
$dateObj = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
if (!$dateObj || $dateObj->format('Y-m-d') !== $date) { http_response_code(400); echo json_encode(['success' => false, 'error' => 'Invalid date']); exit; }
$today = new DateTimeImmutable('today');
if ($dateObj < $today->modify('-5 years') || $dateObj > $today->modify('+365 days')) { http_response_code(400); echo json_encode(['success' => false, 'error' => 'Choose a date within the supported archive and schedule range']); exit; }

if (!is_dir(DATA_DIR)) mkdir(DATA_DIR, 0755, true);
$lock = fopen(DATA_DIR . '.daily-social.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX)) { if (is_resource($lock)) fclose($lock); http_response_code(503); echo json_encode(['success' => false, 'error' => 'Schedule is temporarily unavailable']); exit; }
try {
    $entries = socialReadJson('daily_content.json');
    if ($entries === null) { http_response_code(503); echo json_encode(['success' => false, 'error' => 'Schedule data is unreadable; the file was left unchanged']); exit; }
    $found = null;
    foreach ($entries as $index => $entry) if (($entry['date'] ?? '') === $date && ($entry['type'] ?? '') === $type) { $found = $index; break; }
    if ($action === 'delete') {
        if ($dateObj <= $today) { http_response_code(400); echo json_encode(['success' => false, 'error' => 'Published topics stay in the archive']); exit; }
        if ($found === null) { http_response_code(404); echo json_encode(['success' => false, 'error' => 'Scheduled topic not found']); exit; }
        array_splice($entries, $found, 1);
    } elseif ($action === 'save') {
        $title = trim((string)($input['title'] ?? ''));
        $prompt = trim((string)($input['prompt'] ?? ''));
        $category = trim((string)($input['category'] ?? ''));
        if (mb_strlen($title) < 3 || mb_strlen($title) > 160 || mb_strlen($prompt) < 5 || mb_strlen($prompt) > 2000) {
            http_response_code(400); echo json_encode(['success' => false, 'error' => 'Title or prompt length is invalid']); exit;
        }
        if (!$category || !getSubredditById($category)) { http_response_code(400); echo json_encode(['success' => false, 'error' => 'Choose a valid subreddit']); exit; }
        $row = ['date' => $date, 'type' => $type, 'title' => $title, 'prompt' => $prompt, 'category' => $category, 'updated_at' => date('Y-m-d H:i:s'), 'updated_by' => (int)$admin['id']];
        if ($found === null) $entries[] = $row; else $entries[$found] = $row;
    } else {
        http_response_code(400); echo json_encode(['success' => false, 'error' => 'Unknown action']); exit;
    }
    if (!socialJsonWrite('daily_content.json', array_values($entries))) { http_response_code(500); echo json_encode(['success' => false, 'error' => 'Could not save the schedule']); exit; }
    if ($action === 'save') {
        $posts = socialReadJson('posts.json');
        if ($posts === null) { http_response_code(503); echo json_encode(['success' => false, 'error' => 'Post data is unreadable; the file was left unchanged']); exit; }
        $postsChanged = false;
        foreach ($posts as &$post) {
            if (($post['social_type'] ?? '') === $type && ($post['social_date'] ?? '') === $date) {
                $post['title'] = $title;
                $post['content'] = $prompt;
                $post['category'] = $category;
                $postsChanged = true;
            }
        }
        unset($post);
        if ($postsChanged && !socialJsonWrite('posts.json', $posts)) { http_response_code(500); echo json_encode(['success' => false, 'error' => 'Schedule saved but published topic update failed']); exit; }
    }
    echo json_encode(['success' => true, 'redirect' => BASE_URL . 'admin.php?tab=social']);
} finally {
    flock($lock, LOCK_UN);
    fclose($lock);
}
