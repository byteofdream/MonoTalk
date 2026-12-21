<?php
/**
 * MonoTalk - Количество непрочитанных личных сообщений
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/messages.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

if (!isLoggedIn()) {
    echo json_encode(['success' => true, 'authenticated' => false, 'count' => 0]);
    exit;
}

$currentUser = getCurrentUser(false);
if (!$currentUser) {
    echo json_encode(['success' => true, 'authenticated' => false, 'count' => 0]);
    exit;
}

echo json_encode([
    'success' => true,
    'authenticated' => true,
    'count' => getUnreadMessagesCount((int)$currentUser['id']),
]);
