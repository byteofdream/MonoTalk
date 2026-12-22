<?php
/**
 * MonoTalk - Система личных сообщений (Direct Messages)
 *
 * Хранение: JSON-файлы в /data (conversations.json, messages.json).
 * Диалог создаётся только в момент отправки первого сообщения.
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

if (!defined('MESSAGE_MAX_LENGTH')) {
    define('MESSAGE_MAX_LENGTH', 2000);
}

/**
 * Нормализация текста сообщения.
 */
function normalizeMessageContent(string $content): string {
    $content = str_replace(["\r\n", "\r"], "\n", $content);
    $content = trim($content);
    // Убираем управляющие символы, кроме перевода строки и табуляции.
    $content = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $content) ?? $content;
    return $content;
}

/**
 * Публичные данные пользователя для интерфейса сообщений.
 */
function buildMessageUserPayload(array $user): array {
    $userId = (int)($user['id'] ?? 0);
    $presence = $userId > 0 ? getUserStatus($userId) : null;

    return [
        'id' => $userId,
        'username' => (string)($user['username'] ?? ''),
        'display_name' => (string)($user['display_name'] ?? ''),
        'avatar' => $user['avatar'] ?? null,
        'avatar_url' => messageAvatarUrl($user['avatar'] ?? null),
        'verified' => !empty($user['verified']),
        'is_online' => !empty($presence['is_online']),
        'last_seen' => $presence['last_seen'] ?? null,
    ];
}

/**
 * URL аватара пользователя.
 */
function messageAvatarUrl(?string $avatar): string {
    $avatar = trim((string)$avatar);
    if ($avatar === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $avatar)) {
        return $avatar;
    }
    return BASE_URL . ltrim($avatar, '/');
}

/**
 * Все диалоги.
 */
function getConversationRecords(): array {
    return readData('conversations.json');
}

/**
 * Все сообщения.
 */
function getMessageRecords(): array {
    return readData('messages.json');
}

/**
 * Найти диалог по ID.
 */
function getConversationById(int $conversationId): ?array {
    if ($conversationId <= 0) {
        return null;
    }
    foreach (getConversationRecords() as $conversation) {
        if ((int)($conversation['id'] ?? 0) === $conversationId) {
            return $conversation;
        }
    }
    return null;
}

/**
 * Является ли пользователь участником диалога.
 */
function isConversationParticipant(?array $conversation, int $userId): bool {
    if (!$conversation || $userId <= 0) {
        return false;
    }
    $participants = array_map('intval', $conversation['participants'] ?? []);
    return in_array($userId, $participants, true);
}

/**
 * ID собеседника в диалоге.
 */
function getConversationPeerId(array $conversation, int $userId): int {
    foreach (array_map('intval', $conversation['participants'] ?? []) as $participantId) {
        if ($participantId !== $userId) {
            return $participantId;
        }
    }
    return 0;
}

/**
 * Найти существующий диалог между двумя пользователями (без дублей).
 */
function findConversationBetween(int $userA, int $userB): ?array {
    if ($userA <= 0 || $userB <= 0 || $userA === $userB) {
        return null;
    }

    $pair = [$userA, $userB];
    sort($pair, SORT_NUMERIC);

    foreach (getConversationRecords() as $conversation) {
        $participants = array_map('intval', $conversation['participants'] ?? []);
        $unique = array_values(array_unique($participants));
        sort($unique, SORT_NUMERIC);
        if (count($unique) === 2 && $unique === $pair) {
            return $conversation;
        }
    }

    return null;
}

/**
 * Данные сообщения для клиента.
 */
function formatMessageForClient(array $message, int $viewerId): array {
    return [
        'id' => (int)($message['id'] ?? 0),
        'conversation_id' => (int)($message['conversation_id'] ?? 0),
        'sender_id' => (int)($message['sender_id'] ?? 0),
        'recipient_id' => (int)($message['recipient_id'] ?? 0),
        'content' => (string)($message['content'] ?? ''),
        'created_at' => (string)($message['created_at'] ?? ''),
        'read_at' => $message['read_at'] ?? null,
        'is_mine' => (int)($message['sender_id'] ?? 0) === $viewerId,
    ];
}

/**
 * Сообщения диалога. Доступно только участникам.
 */
function getConversationMessages(int $conversationId, int $userId, int $afterId = 0, int $limit = 300): array {
    $conversation = getConversationById($conversationId);
    if (!$conversation || !isConversationParticipant($conversation, $userId)) {
        return [];
    }

    $messages = [];
    foreach (getMessageRecords() as $message) {
        if ((int)($message['conversation_id'] ?? 0) !== $conversationId) {
            continue;
        }
        if ($afterId > 0 && (int)($message['id'] ?? 0) <= $afterId) {
            continue;
        }
        $messages[] = $message;
    }

    usort($messages, static fn($a, $b) => (int)($a['id'] ?? 0) <=> (int)($b['id'] ?? 0));

    if ($limit > 0 && count($messages) > $limit) {
        $messages = $afterId > 0
            ? array_slice($messages, 0, $limit)
            : array_slice($messages, -$limit);
    }

    return array_map(
        static fn($message) => formatMessageForClient($message, $userId),
        $messages
    );
}

/**
 * Количество непрочитанных сообщений пользователя.
 */
function getUnreadMessagesCount(int $userId): int {
    if ($userId <= 0) {
        return 0;
    }

    $count = 0;
    foreach (getMessageRecords() as $message) {
        if ((int)($message['recipient_id'] ?? 0) === $userId && empty($message['read_at'])) {
            $count++;
        }
    }
    return $count;
}

/**
 * Список диалогов пользователя с последним сообщением и непрочитанными.
 */
function getConversationsForUser(int $userId): array {
    if ($userId <= 0) {
        return [];
    }

    $conversations = getConversationRecords();
    $messagesByConversation = [];
    foreach (getMessageRecords() as $message) {
        $convId = (int)($message['conversation_id'] ?? 0);
        if ($convId > 0) {
            $messagesByConversation[$convId][] = $message;
        }
    }

    $result = [];
    foreach ($conversations as $conversation) {
        if (!isConversationParticipant($conversation, $userId)) {
            continue;
        }

        $conversationId = (int)($conversation['id'] ?? 0);
        $peerId = getConversationPeerId($conversation, $userId);
        $peerUser = $peerId > 0 ? getUserById($peerId) : null;

        if ($peerUser) {
            $peer = buildMessageUserPayload($peerUser);
        } else {
            $peer = [
                'id' => $peerId,
                'username' => 'deleted',
                'display_name' => '',
                'avatar' => null,
                'avatar_url' => '',
                'verified' => false,
                'is_online' => false,
                'last_seen' => null,
            ];
        }

        $conversationMessages = $messagesByConversation[$conversationId] ?? [];
        usort($conversationMessages, static fn($a, $b) => (int)($a['id'] ?? 0) <=> (int)($b['id'] ?? 0));

        $lastMessage = !empty($conversationMessages) ? end($conversationMessages) : null;
        $unreadCount = 0;
        foreach ($conversationMessages as $message) {
            if ((int)($message['recipient_id'] ?? 0) === $userId && empty($message['read_at'])) {
                $unreadCount++;
            }
        }

        $result[] = [
            'id' => $conversationId,
            'peer' => $peer,
            'last_message' => $lastMessage ? [
                'id' => (int)($lastMessage['id'] ?? 0),
                'content' => (string)($lastMessage['content'] ?? ''),
                'sender_id' => (int)($lastMessage['sender_id'] ?? 0),
                'created_at' => (string)($lastMessage['created_at'] ?? ''),
                'is_mine' => (int)($lastMessage['sender_id'] ?? 0) === $userId,
            ] : null,
            'unread_count' => $unreadCount,
            'created_at' => (string)($conversation['created_at'] ?? ''),
            'updated_at' => (string)($conversation['updated_at'] ?? ($conversation['created_at'] ?? '')),
        ];
    }

    usort($result, static function ($a, $b) {
        $timeA = (string)($a['last_message']['created_at'] ?? $a['updated_at'] ?? '');
        $timeB = (string)($b['last_message']['created_at'] ?? $b['updated_at'] ?? '');
        $cmp = strcmp($timeB, $timeA);
        if ($cmp !== 0) {
            return $cmp;
        }
        return (int)$b['id'] <=> (int)$a['id'];
    });

    return $result;
}

/**
 * Пометить все входящие сообщения диалога прочитанными.
 */
function markConversationRead(int $conversationId, int $userId): int {
    $conversation = getConversationById($conversationId);
    if (!$conversation || !isConversationParticipant($conversation, $userId)) {
        return 0;
    }

    $now = date('Y-m-d H:i:s');
    $messages = getMessageRecords();
    $changed = false;
    $marked = 0;

    foreach ($messages as &$message) {
        if ((int)($message['conversation_id'] ?? 0) === $conversationId
            && (int)($message['recipient_id'] ?? 0) === $userId
            && empty($message['read_at'])) {
            $message['read_at'] = $now;
            $changed = true;
            $marked++;
        }
    }
    unset($message);

    if ($changed) {
        writeData('messages.json', $messages);
    }

    $conversations = getConversationRecords();
    $conversationChanged = false;
    foreach ($conversations as &$item) {
        if ((int)($item['id'] ?? 0) === $conversationId) {
            if (!isset($item['last_read']) || !is_array($item['last_read'])) {
                $item['last_read'] = [];
            }
            $item['last_read'][(string)$userId] = $now;
            $conversationChanged = true;
            break;
        }
    }
    unset($item);

    if ($conversationChanged) {
        writeData('conversations.json', $conversations);
    }

    return $marked;
}

/**
 * Отправить личное сообщение. Создаёт диалог только при необходимости.
 *
 * @return array{success:bool,error?:string,message?:array,conversation?:array,peer?:array}
 */
function sendDirectMessage(int $senderId, int $recipientId, string $content, ?int $conversationId = null): array {
    if (!is_dir(DATA_DIR) && !mkdir(DATA_DIR, 0755, true) && !is_dir(DATA_DIR)) {
        return ['success' => false, 'error' => t('messages_error_send')];
    }

    $lock = fopen(DATA_DIR . '.messages.lock', 'c');
    if ($lock === false || !flock($lock, LOCK_EX)) {
        if (is_resource($lock)) {
            fclose($lock);
        }
        return ['success' => false, 'error' => t('messages_error_send')];
    }

    try {
        return sendDirectMessageLocked($senderId, $recipientId, $content, $conversationId);
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

/** Serialize JSON updates so parallel first messages cannot create duplicate conversations. */
function sendDirectMessageLocked(int $senderId, int $recipientId, string $content, ?int $conversationId = null): array {
    $content = normalizeMessageContent($content);

    if ($senderId <= 0 || $recipientId <= 0) {
        return ['success' => false, 'error' => t('messages_error_recipient')];
    }
    if ($senderId === $recipientId) {
        return ['success' => false, 'error' => t('messages_error_self')];
    }
    if ($content === '') {
        return ['success' => false, 'error' => t('messages_error_empty')];
    }
    if (mb_strlen($content) > MESSAGE_MAX_LENGTH) {
        return ['success' => false, 'error' => sprintf(t('messages_error_long'), MESSAGE_MAX_LENGTH)];
    }

    $recipient = getUserById($recipientId);
    if (!$recipient) {
        return ['success' => false, 'error' => t('messages_error_recipient')];
    }
    if (isUserBanned($recipient)) {
        return ['success' => false, 'error' => t('messages_error_recipient')];
    }

    $conversations = getConversationRecords();
    $conversationIndex = -1;
    $conversation = null;

    if ($conversationId !== null && $conversationId > 0) {
        foreach ($conversations as $index => $item) {
            if ((int)($item['id'] ?? 0) === $conversationId) {
                if (!isConversationParticipant($item, $senderId) || !isConversationParticipant($item, $recipientId)) {
                    return ['success' => false, 'error' => t('messages_error_forbidden')];
                }
                $conversationIndex = $index;
                $conversation = $item;
                break;
            }
        }
        if (!$conversation) {
            return ['success' => false, 'error' => t('messages_error_not_found')];
        }
    }

    if (!$conversation) {
        $existing = findConversationBetween($senderId, $recipientId);
        if ($existing) {
            $conversation = $existing;
            foreach ($conversations as $index => $item) {
                if ((int)($item['id'] ?? 0) === (int)$existing['id']) {
                    $conversationIndex = $index;
                    break;
                }
            }
        }
    }

    $now = date('Y-m-d H:i:s');
    if (!$conversation) {
        $participants = [$senderId, $recipientId];
        sort($participants, SORT_NUMERIC);
        $conversation = [
            'id' => getNextId('conversations.json'),
            'participants' => $participants,
            'created_at' => $now,
            'updated_at' => $now,
            'last_message_id' => null,
            'last_message_at' => null,
            'last_read' => [],
        ];
        $conversations[] = $conversation;
        $conversationIndex = count($conversations) - 1;
    }

    $messages = getMessageRecords();
    $newMessage = [
        'id' => getNextId('messages.json'),
        'conversation_id' => (int)$conversation['id'],
        'sender_id' => $senderId,
        'recipient_id' => $recipientId,
        'content' => $content,
        'created_at' => $now,
        'read_at' => null,
    ];
    $messages[] = $newMessage;

    $conversations[$conversationIndex]['updated_at'] = $now;
    $conversations[$conversationIndex]['last_message_id'] = (int)$newMessage['id'];
    $conversations[$conversationIndex]['last_message_at'] = $now;

    writeData('messages.json', $messages);
    writeData('conversations.json', $conversations);

    $sender = getUserById($senderId);
    if ($sender) {
        pushNotification(
            $recipientId,
            'message',
            sprintf(t('messages_notification_text'), (string)$sender['username']),
            'messages.php?conversation=' . (int)$conversation['id']
        );
    }

    return [
        'success' => true,
        'conversation' => getConversationById((int)$conversation['id']),
        'message' => formatMessageForClient($newMessage, $senderId),
        'peer' => buildMessageUserPayload($recipient),
    ];
}

/**
 * Короткая метка времени для списка диалогов.
 */
function formatMessageTimestamp(?string $timestamp, string $lang = 'ru'): string {
    $timestamp = trim((string)$timestamp);
    if ($timestamp === '') {
        return '';
    }
    $ts = strtotime($timestamp);
    if ($ts === false) {
        return '';
    }

    $now = time();
    if (date('Y-m-d', $ts) === date('Y-m-d', $now)) {
        return date('H:i', $ts);
    }
    if (date('Y-m-d', $ts) === date('Y-m-d', strtotime('-1 day', $now))) {
        return $lang === 'en' ? 'Yesterday' : ($lang === 'ro' ? 'Ieri' : 'Вчера');
    }
    if (date('Y', $ts) === date('Y', $now)) {
        return date('d.m', $ts);
    }
    return date('d.m.Y', $ts);
}

/**
 * Полная метка времени сообщения.
 */
function formatMessageDateTime(?string $timestamp, string $lang = 'ru'): string {
    $timestamp = trim((string)$timestamp);
    if ($timestamp === '') {
        return '';
    }
    $ts = strtotime($timestamp);
    if ($ts === false) {
        return '';
    }

    $now = time();
    if (date('Y-m-d', $ts) === date('Y-m-d', $now)) {
        return date('H:i', $ts);
    }
    if (date('Y-m-d', $ts) === date('Y-m-d', strtotime('-1 day', $now))) {
        return ($lang === 'en' ? 'Yesterday ' : ($lang === 'ro' ? 'Ieri ' : 'Вчера ')) . date('H:i', $ts);
    }
    if (date('Y', $ts) === date('Y', $now)) {
        return date('d.m H:i', $ts);
    }
    return date('d.m.Y H:i', $ts);
}
