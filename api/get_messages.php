<?php
/**
 * MonoTalk - Получение сообщений диалога
 *
 * GET conversation_id=N[&after_id=M]  — сообщения существующего диалога
 * GET user=username[&after_id=M]      — сообщения диалога с пользователем (если он есть)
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

$currentUser = getCurrentUser();
if (!$currentUser) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => t('api_auth_required')]);
    exit;
}

$userId = (int)$currentUser['id'];
$conversationId = (int)($_GET['conversation_id'] ?? 0);
$username = trim((string)($_GET['user'] ?? ''));
$afterId = max(0, (int)($_GET['after_id'] ?? 0));
$conversation = null;
$peerUser = null;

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
    $peerId = getConversationPeerId($conversation, $userId);
    $peerUser = $peerId > 0 ? getUserById($peerId) : null;
} elseif ($username !== '') {
    $target = getUserByUsername($username);
    if (!$target) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => t('messages_error_recipient')]);
        exit;
    }
    if ((int)$target['id'] === $userId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => t('messages_error_self')]);
        exit;
    }
    $peerUser = $target;
    $conversation = findConversationBetween($userId, (int)$target['id']);
    if ($conversation && !isConversationParticipant($conversation, $userId)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => t('messages_error_forbidden')]);
        exit;
    }
} else {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'conversation_id or user is required']);
    exit;
}

$messages = [];
if ($conversation) {
    markConversationRead((int)$conversation['id'], $userId);
    $messages = getConversationMessages((int)$conversation['id'], $userId, $afterId);
}

if (!$peerUser && $conversation) {
    $peerId = getConversationPeerId($conversation, $userId);
    $peerUser = $peerId > 0 ? getUserById($peerId) : null;
}

$peer = $peerUser
    ? buildMessageUserPayload($peerUser)
    : [
        'id' => 0,
        'username' => 'deleted',
        'display_name' => '',
        'avatar' => null,
        'avatar_url' => '',
        'verified' => false,
        'is_online' => false,
        'last_seen' => null,
    ];

echo json_encode([
    'success' => true,
    'conversation_id' => $conversation ? (int)$conversation['id'] : null,
    'peer' => $peer,
    'messages' => $messages,
    'unread_total' => getUnreadMessagesCount($userId),
]);
