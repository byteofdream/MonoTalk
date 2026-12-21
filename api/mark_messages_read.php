<?php
/**
 * MonoTalk - Отметка сообщений диалога прочитанными
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/messages.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => t('api_auth_required')]);
    exit;
}

$input = getRequestInput();
if (!verifyCsrfToken(getRequestCsrfToken($input))) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => t('messages_error_csrf')]);
    exit;
}

$currentUser = getCurrentUser();
if (!$currentUser) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => t('api_auth_required')]);
    exit;
}

$userId = (int)$currentUser['id'];
$conversationId = (int)($input['conversation_id'] ?? 0);
$conversation = getConversationById($conversationId);

if (!$conversation) {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => t('messages_error_not_found')]);
    exit;
}
if (!isConversationParticipant($conversation, $userId)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => t('messages_error_forbidden')]);
    exit;
}

$marked = markConversationRead($conversationId, $userId);

echo json_encode([
    'success' => true,
    'marked' => $marked,
    'unread_total' => getUnreadMessagesCount($userId),
]);
