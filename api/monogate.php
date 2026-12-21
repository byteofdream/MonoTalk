<?php
/**
 * MonoTalk - API MonoGate
 *
 * Выдаёт подписанную cookie после нажатия на галочку «я не робот».
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/monogate.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$input = getRequestInput();
if (!verifyCsrfToken(getRequestCsrfToken($input))) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Invalid CSRF token']);
    exit;
}

// Небольшая защита от спама запросами на выдачу cookie.
$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$now = time();
$bucket = $_SESSION['monogate_bucket'] ?? ['start' => $now, 'count' => 0];
if ($now - (int)($bucket['start'] ?? 0) > 60) {
    $bucket = ['start' => $now, 'count' => 0];
}
$bucket['count'] = (int)($bucket['count'] ?? 0) + 1;
$_SESSION['monogate_bucket'] = $bucket;
if ($bucket['count'] > 30) {
    http_response_code(429);
    echo json_encode(['success' => false, 'error' => t('monogate_error')]);
    exit;
}

$issued = monogateIssue();

echo json_encode([
    'success' => true,
    'expires_in' => $issued['expires_in'],
]);
