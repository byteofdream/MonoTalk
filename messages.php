<?php
/**
 * MonoTalk - Личные сообщения
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/messages.php';
require_once __DIR__ . '/includes/lang.php';

requireAuth();

$currentUser = getCurrentUser();
if (!$currentUser) {
    header('Location: ' . BASE_URL . 'login.php?redirect=' . urlencode('messages.php'));
    exit;
}

$lang = getLang();
$me = (int)$currentUser['id'];
$pageTitle = t('messages_title');

$activeConversation = null;
$activePeer = null;
$messages = [];

$conversationId = (int)($_GET['conversation'] ?? 0);
$targetUsername = trim((string)($_GET['user'] ?? ''));

if ($conversationId > 0) {
    $conversation = getConversationById($conversationId);
    if ($conversation && isConversationParticipant($conversation, $me)) {
        $activeConversation = $conversation;
        $peerId = getConversationPeerId($conversation, $me);
        $activePeer = $peerId > 0 ? getUserById($peerId) : null;
        markConversationRead($conversationId, $me);
        $messages = getConversationMessages($conversationId, $me);
    }
} elseif ($targetUsername !== '') {
    $target = getUserByUsername($targetUsername);
    if ($target) {
        if ((int)$target['id'] === $me) {
            header('Location: ' . BASE_URL . 'messages.php');
            exit;
        }
        $activePeer = $target;
        $existing = findConversationBetween($me, (int)$target['id']);
        if ($existing) {
            $activeConversation = $existing;
            markConversationRead((int)$existing['id'], $me);
            $messages = getConversationMessages((int)$existing['id'], $me);
        }
    }
}

$conversations = getConversationsForUser($me);
$unreadTotal = getUnreadMessagesCount($me);
$activeConversationId = $activeConversation ? (int)$activeConversation['id'] : 0;

$activePeerData = null;
if ($activePeer) {
    $activePeerData = buildMessageUserPayload($activePeer);
} elseif ($activeConversation) {
    $fallbackPeerId = getConversationPeerId($activeConversation, $me);
    $activePeerData = [
        'id' => $fallbackPeerId,
        'username' => 'deleted',
        'display_name' => '',
        'avatar' => null,
        'avatar_url' => '',
        'verified' => false,
        'is_online' => false,
        'last_seen' => null,
    ];
}

$peerDisplayName = $activePeerData ? (string)$activePeerData['username'] : '';
$hasActivePeer = $activePeerData !== null;
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<main class="container messages-page">
    <header class="messages-page-head">
        <div>
            <span class="messages-kicker"><?= monoIcon('send') ?> MonoTalk</span>
            <h1><?= e(t('messages_title')) ?></h1>
            <p class="messages-subtitle"><?= e(t('messages_subtitle')) ?></p>
        </div>
        <?php if ($unreadTotal > 0): ?>
            <span class="messages-unread-pill"><?= (int)$unreadTotal ?> <?= e(t('messages_unread')) ?></span>
        <?php endif; ?>
    </header>

    <div class="messages-shell<?= $hasActivePeer ? ' has-active' : '' ?>"
         id="messagesShell"
         data-conversation-id="<?= $activeConversationId ?: '' ?>"
         data-peer-id="<?= (int)($activePeerData['id'] ?? 0) ?: '' ?>"
         data-peer-username="<?= e($peerDisplayName) ?>"
         data-i18n-yesterday="<?= e(t('messages_yesterday')) ?>"
         data-i18n-online="<?= e(t('messages_online')) ?>"
         data-i18n-offline="<?= e(t('messages_offline')) ?>"
         data-i18n-you="<?= e(t('messages_you')) ?>"
         data-i18n-unread-count="<?= e(t('messages_unread_aria')) ?>"
         data-i18n-empty-title="<?= e(t('messages_empty_title')) ?>"
         data-i18n-empty-text="<?= e(t('messages_empty_text')) ?>"
         data-i18n-find-users="<?= e(t('messages_find_users')) ?>"
         data-i18n-empty-conv-title="<?= e(t('messages_empty_conversation')) ?>"
         data-i18n-empty-conv-text="<?= e(t('messages_empty_conversation_text')) ?>"
         data-i18n-new-toast="<?= e(t('messages_new_message_toast')) ?>"
         data-i18n-error-empty="<?= e(t('messages_error_empty')) ?>"
         data-i18n-error-send="<?= e(t('messages_error_send')) ?>"
         data-i18n-error-load="<?= e(t('messages_error_load')) ?>"
         data-i18n-error-network="<?= e(t('messages_error_network')) ?>">

        <section class="messages-list-pane" aria-label="<?= e(t('messages_dialogues')) ?>">
            <div class="messages-list-head">
                <h2><?= e(t('messages_dialogues')) ?></h2>
                <span class="messages-count" id="conversationsCount"><?= count($conversations) ?></span>
            </div>

            <div class="messages-list" id="conversationsList">
                <?php if (empty($conversations)): ?>
                    <div class="messages-list-empty">
                        <span class="messages-list-empty-icon"><?= monoIcon('send') ?></span>
                        <h3><?= e(t('messages_empty_title')) ?></h3>
                        <p><?= e(t('messages_empty_text')) ?></p>
                        <a href="<?= e(BASE_URL) ?>search.php?type=users" class="btn-secondary messages-find-btn"><?= e(t('messages_find_users')) ?></a>
                    </div>
                <?php else: ?>
                    <?php foreach ($conversations as $conversation): ?>
                        <?php
                        $peer = $conversation['peer'] ?? [];
                        $lastMessage = $conversation['last_message'] ?? null;
                        $isActive = (int)$conversation['id'] === $activeConversationId;
                        $unread = (int)($conversation['unread_count'] ?? 0);
                        $peerUsername = (string)($peer['username'] ?? '');
                        ?>
                        <a href="<?= e(BASE_URL) ?>messages.php?conversation=<?= (int)$conversation['id'] ?>"
                           class="conversation-item<?= $isActive ? ' active' : '' ?>"
                           data-conversation-id="<?= (int)$conversation['id'] ?>">
                            <span class="conversation-avatar avatar-circle">
                                <?php if (!empty($peer['avatar_url'])): ?>
                                    <img src="<?= e($peer['avatar_url']) ?>" alt="" loading="lazy">
                                <?php else: ?>
                                    <span class="avatar-letter"><?= e(mb_substr($peerUsername, 0, 1)) ?></span>
                                <?php endif; ?>
                            </span>
                            <span class="conversation-main">
                                <span class="conversation-top">
                                    <span class="conversation-name">
                                        u/<?= e($peerUsername) ?>
                                        <?php if (!empty($peer['verified'])): ?><span class="verified-badge" title="Verified">✔</span><?php endif; ?>
                                    </span>
                                    <span class="conversation-time">
                                        <?= e(formatMessageTimestamp($lastMessage['created_at'] ?? ($conversation['updated_at'] ?? ''), $lang)) ?>
                                    </span>
                                </span>
                                <span class="conversation-bottom">
                                    <span class="conversation-preview">
                                        <?php if ($lastMessage): ?>
                                            <?= !empty($lastMessage['is_mine']) ? e(t('messages_you')) . ': ' : '' ?><?= e(preg_replace('/\s+/u', ' ', (string)($lastMessage['content'] ?? '')) ?? '') ?>
                                        <?php else: ?>
                                            <?= e(t('messages_empty_conversation')) ?>
                                        <?php endif; ?>
                                    </span>
                                    <?php if ($unread > 0): ?>
                                        <span class="conversation-unread" title="<?= e(str_replace('%d', (string)$unread, t('messages_unread_aria'))) ?>"><?= $unread > 99 ? '99+' : (int)$unread ?></span>
                                    <?php endif; ?>
                                </span>
                            </span>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>

        <section class="messages-chat-pane" id="messagesChatPane">
            <div class="messages-chat-header<?= $hasActivePeer ? '' : ' is-hidden' ?>" id="chatHeader">
                <button type="button" class="messages-back-btn" id="messagesBackBtn" aria-label="<?= e(t('messages_back')) ?>" title="<?= e(t('messages_back')) ?>">
                    <?= monoIcon('arrow-left') ?>
                </button>
                <a class="chat-peer" id="chatPeerLink" href="<?= e(BASE_URL) ?>profile.php?user=<?= e(urlencode($peerDisplayName)) ?>">
                    <span class="chat-peer-avatar avatar-circle" id="chatPeerAvatar">
                        <?php if (!empty($activePeerData['avatar_url'])): ?>
                            <img src="<?= e($activePeerData['avatar_url']) ?>" alt="">
                        <?php else: ?>
                            <span class="avatar-letter"><?= e(mb_substr($peerDisplayName, 0, 1)) ?></span>
                        <?php endif; ?>
                    </span>
                    <span class="chat-peer-copy">
                        <span class="chat-peer-name">
                            <span id="chatPeerName">u/<?= e($peerDisplayName) ?></span>
                            <span class="verified-badge" id="chatPeerVerified"<?= !empty($activePeerData['verified']) ? '' : ' hidden' ?>>✔</span>
                        </span>
                        <span class="chat-peer-status<?= !empty($activePeerData['is_online']) ? ' is-online' : '' ?>" id="chatPeerStatus">
                            <?= e(!empty($activePeerData['is_online']) ? t('messages_online') : t('messages_offline')) ?>
                        </span>
                    </span>
                </a>
                <span class="chat-header-spacer"></span>
            </div>

            <div class="messages-chat-scroll" id="chatMessages">
                <?php if ($hasActivePeer): ?>
                    <?php if (empty($messages)): ?>
                        <div class="messages-chat-placeholder">
                            <span class="messages-chat-placeholder-icon"><?= monoIcon('send') ?></span>
                            <h3><?= e(t('messages_empty_conversation')) ?></h3>
                            <p>
                                <?php if ($activeConversationId > 0): ?>
                                    <?= e(t('messages_empty_conversation_text')) ?>
                                <?php else: ?>
                                    <?= e(sprintf(t('messages_new_text'), $peerDisplayName)) ?>
                                <?php endif; ?>
                            </p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($messages as $message): ?>
                            <div class="message-row<?= !empty($message['is_mine']) ? ' is-mine' : '' ?>" data-message-id="<?= (int)$message['id'] ?>">
                                <div class="message-bubble">
                                    <div class="message-text"><?= e($message['content']) ?></div>
                                    <div class="message-time" title="<?= e(formatMessageDateTime($message['created_at'] ?? '', $lang)) ?>">
                                        <?= e(formatMessageDateTime($message['created_at'] ?? '', $lang)) ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <form class="message-composer<?= $hasActivePeer ? '' : ' is-hidden' ?>" id="messageComposer" autocomplete="off">
                <textarea id="messageInput"
                          name="content"
                          rows="1"
                          maxlength="<?= (int)MESSAGE_MAX_LENGTH ?>"
                          placeholder="<?= e(t('messages_placeholder')) ?>"
                          aria-label="<?= e(t('messages_placeholder')) ?>"></textarea>
                <button type="submit" class="message-send-btn" id="messageSendBtn" aria-label="<?= e(t('messages_send_aria')) ?>" title="<?= e(t('messages_send_aria')) ?>">
                    <?= monoIcon('send') ?>
                </button>
            </form>

            <div class="messages-chat-empty<?= $hasActivePeer ? ' is-hidden' : '' ?>" id="chatEmpty">
                <span class="messages-chat-empty-icon"><?= monoIcon('send') ?></span>
                <h2><?= e(t('messages_select_title')) ?></h2>
                <p><?= e(t('messages_select_text')) ?></p>
            </div>
        </section>
    </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
