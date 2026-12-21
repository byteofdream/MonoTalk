<?php
/**
 * MonoTalk - Отправка личного сообщения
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

if (isUserBanned($currentUser)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => t('messages_error_banned')]);
    exit;
}

$userId = (int)$currentUser['id'];
$conversationId = (int)($input['conversation_id'] ?? 0);
$recipientId = (int)($input['recipient_id'] ?? 0);

// При отправке в существующий диалог получатель определяется на сервере.
if ($conversationId > 0) {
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
    $recipientId = getConversationPeerId($conversation, $userId);
    if ($recipientId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => t('messages_error_recipient')]);
        exit;
    }
} else {
    if ($recipientId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => t('messages_error_recipient')]);
        exit;
    }
    if ($recipientId === $userId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => t('messages_error_self')]);
        exit;
    }
}

$content = normalizeMessageContent((string)($input['content'] ?? ''));
if ($content === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => t('messages_error_empty')]);
    exit;
}
if (mb_strlen($content) > MESSAGE_MAX_LENGTH) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => sprintf(t('messages_error_long'), MESSAGE_MAX_LENGTH)]);
    exit;
}

if (!checkSpamProtection('send_message', 1)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'error' => t('messages_error_rate')]);
    exit;
}

$result = sendDirectMessage($userId, $recipientId, $content, $conversationId > 0 ? $conversationId : null);

if (empty($result['success'])) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $result['error'] ?? t('messages_error_send'),
    ]);
    exit;
}

echo json_encode([
    'success' => true,
    'conversation_id' => (int)($result['conversation']['id'] ?? $conversationId),
    'message' => $result['message'],
    'peer' => $result['peer'],
    'unread_total' => getUnreadMessagesCount($userId),
]);
