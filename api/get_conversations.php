<?php
/**
 * MonoTalk - Список диалогов текущего пользователя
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
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => t('api_auth_required')]);
    exit;
}

$user = getCurrentUser();
if (!$user) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => t('api_auth_required')]);
    exit;
}

$userId = (int)$user['id'];
$conversations = getConversationsForUser($userId);

echo json_encode([
    'success' => true,
    'conversations' => $conversations,
    'unread_total' => getUnreadMessagesCount($userId),
    'user_id' => $userId,
]);
