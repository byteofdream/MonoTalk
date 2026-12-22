<?php
/**
 * MonoTalk - Вспомогательные функции
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/leveling.php';
require_once __DIR__ . '/trust.php';
require_once __DIR__ . '/lang.php';
require_once __DIR__ . '/maintenance.php';

function getDefaultSubreddits(): array {
    $createdAt = date('Y-m-d H:i:s');

    return [
        [
            'id' => 'games',
            'name' => 'Игры',
            'name_en' => 'Games',
            'name_ro' => 'Jocuri',
            'emoji' => '🎮',
            'description' => 'Обсуждение игр, новинок и любимых тайтлов.',
            'description_ro' => 'Discuții despre jocuri, noutăți și titlurile preferate.',
            'created_by' => 0,
            'created_at' => $createdAt,
        ],
        [
            'id' => 'programming',
            'name' => 'Программирование',
            'name_en' => 'Programming',
            'name_ro' => 'Programare',
            'emoji' => '💻',
            'description' => 'Код, технологии, архитектура и жизнь разработчика.',
            'description_ro' => 'Cod, tehnologii, arhitectură și viața de dezvoltator.',
            'created_by' => 0,
            'created_at' => $createdAt,
        ],
        [
            'id' => 'memes',
            'name' => 'Мемы',
            'name_en' => 'Memes',
            'name_ro' => 'Meme-uri',
            'emoji' => '😂',
            'description' => 'Шутки, мемы и всё, что помогает пережить дедлайны.',
            'description_ro' => 'Glume, meme-uri și tot ce te ajută să treci peste termenele limită.',
            'created_by' => 0,
            'created_at' => $createdAt,
        ],
        [
            'id' => 'discussion',
            'name' => 'Обсуждения',
            'name_en' => 'Discussion',
            'name_ro' => 'Discuții',
            'emoji' => '💬',
            'description' => 'Свободное общение на любые темы.',
            'description_ro' => 'Conversații libere pe orice temă.',
            'created_by' => 0,
            'created_at' => $createdAt,
        ],
        [
            'id' => 'news',
            'name' => 'Новости',
            'name_en' => 'News',
            'name_ro' => 'Știri',
            'emoji' => '📰',
            'description' => 'Важные новости сообщества и мира вокруг.',
            'description_ro' => 'Noutăți importante din comunitate și din lumea din jur.',
            'created_by' => 0,
            'created_at' => $createdAt,
        ],
    ];
}

/**
 * Безопасный вывод текста (защита от XSS)
 */
function e(string $str): string {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Редирект с сообщением
 */
function redirect(string $url, string $message = '', string $type = 'success'): void {
    if ($message) {
        $_SESSION['flash'] = ['message' => $message, 'type' => $type];
    }
    header('Location: ' . $url);
    exit;
}

/**
 * Получить flash сообщение
 */
function getFlash(): ?array {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Получить все сабреддиты
 */
function getSubreddits(): array {
    $subs = readData('subreddits.json');
    if (!empty($subs)) {
        return attachSubredditSubscriberCounts($subs);
    }

    $legacy = readData('categories.json');
    if (empty($legacy)) {
        $defaults = getDefaultSubreddits();
        writeData('subreddits.json', $defaults);
        return attachSubredditSubscriberCounts($defaults);
    }

    $mapped = array_map(function($cat) {
        return [
            'id' => $cat['id'] ?? '',
            'name' => $cat['name'] ?? ($cat['name_en'] ?? ''),
            'name_en' => $cat['name_en'] ?? ($cat['name'] ?? ''),
            'name_ro' => $cat['name_ro'] ?? ($cat['name_en'] ?? ($cat['name'] ?? '')),
            'emoji' => $cat['emoji'] ?? '',
            'description' => $cat['description'] ?? '',
            'description_ro' => $cat['description_ro'] ?? ($cat['description'] ?? ''),
            'created_by' => $cat['created_by'] ?? 0,
            'created_at' => $cat['created_at'] ?? date('Y-m-d H:i:s'),
        ];
    }, $legacy);

    writeData('subreddits.json', $mapped);
    return attachSubredditSubscriberCounts($mapped);
}

function getSubredditSubscriberCount(string $subredditId): int {
    if ($subredditId === '') {
        return 0;
    }

    $users = readData('users.json');
    $count = 0;
    foreach ($users as $user) {
        if (in_array($subredditId, $user['subscriptions'] ?? [], true)) {
            $count++;
        }
    }

    return $count;
}

function attachSubredditSubscriberCounts(array $subreddits): array {
    foreach ($subreddits as &$subreddit) {
        $subreddit['subscribers_count'] = getSubredditSubscriberCount((string)($subreddit['id'] ?? ''));
    }
    unset($subreddit);

    return $subreddits;
}

/**
 * Получить сабреддит по ID
 */
function getSubredditById(string $id): ?array {
    $subs = getSubreddits();
    foreach ($subs as $sub) {
        if (($sub['id'] ?? '') === $id) return $sub;
    }
    return null;
}

/**
 * Получить все категории (legacy)
 */
function getCategories(): array {
    return getSubreddits();
}

/**
 * Получить категорию по ID (legacy)
 */
function getCategoryById(string $id): ?array {
    return getSubredditById($id);
}

/**
 * Получить посты с фильтрацией и сортировкой
 */
function getPosts(string $category = '', string $sort = 'new'): array {
    $posts = readData('posts.json');
    
    if ($category) {
        $posts = array_filter($posts, fn($p) => ($p['category'] ?? '') === $category);
    }
    
    usort($posts, function($a, $b) use ($sort) {
        if ($sort === 'popular') {
            return ($b['likes'] ?? 0) - ($a['likes'] ?? 0);
        }
        if ($sort === 'hot') {
            $scoreA = getPostHotScore($a);
            $scoreB = getPostHotScore($b);
            return $scoreB <=> $scoreA;
        }
        if ($sort === 'discussed') {
            $countA = (int)($a['comments_count'] ?? 0);
            $countB = (int)($b['comments_count'] ?? 0);
            return $countB - $countA;
        }
        return strtotime($b['created_at'] ?? 0) - strtotime($a['created_at'] ?? 0);
    });
    
    return array_values($posts);
}

/**
 * Hot score (Reddit-like): лайки + комментарии, с учётом времени
 */
function getPostHotScore(array $post): float {
    $likes = (int)($post['likes'] ?? 0);
    $comments = (int)($post['comments_count'] ?? 0);
    $points = $likes * 2 + $comments;
    $created = strtotime($post['created_at'] ?? 'now');
    $age = time() - $created;
    $ageHours = max(1, $age / 3600);
    return $points / pow($ageHours + 2, 1.5);
}

/**
 * Поиск постов по запросу (заголовок + содержание)
 */
function searchPosts(string $query): array {
    $query = mb_strtolower(trim($query));
    if ($query === '') return [];
    
    $posts = readData('posts.json');
    $results = [];
    foreach ($posts as $post) {
        $title = mb_strtolower($post['title'] ?? '');
        $content = mb_strtolower($post['content'] ?? '');
        if (mb_strpos($title, $query) !== false || mb_strpos($content, $query) !== false) {
            $results[] = $post;
        }
    }
    usort($results, fn($a, $b) => strtotime($b['created_at'] ?? 0) - strtotime($a['created_at'] ?? 0));
    return $results;
}

/**
 * Получить пост по ID
 */
function getPostById(int $id): ?array {
    $posts = readData('posts.json');
    foreach ($posts as $post) {
        if ((int)$post['id'] === $id) return $post;
    }
    return null;
}

/**
 * Получить комментарии поста
 */
function getCommentsByPostId(int $postId): array {
    $comments = readData('comments.json');
    $result = array_filter($comments, fn($c) => (int)($c['post_id'] ?? 0) === $postId);
    
    usort($result, fn($a, $b) => strtotime($a['created_at'] ?? 0) - strtotime($b['created_at'] ?? 0));
    
    return array_values($result);
}

/**
 * Обновить счётчик лайков у поста
 */
function updatePostLikesCount(int $postId): void {
    $likes = readData('likes.json');
    $count = count(array_filter($likes, fn($l) => 
        ($l['target_type'] ?? '') === 'post' && (int)($l['target_id'] ?? 0) === $postId
    ));
    
    $posts = readData('posts.json');
    foreach ($posts as &$post) {
        if ((int)$post['id'] === $postId) {
            $post['likes'] = $count;
            break;
        }
    }
    writeData('posts.json', $posts);
}

/**
 * Обновить счётчик лайков у комментария
 */
function updateCommentLikesCount(int $commentId): void {
    $likes = readData('likes.json');
    $count = count(array_filter($likes, fn($l) => 
        ($l['target_type'] ?? '') === 'comment' && (int)($l['target_id'] ?? 0) === $commentId
    ));
    
    $comments = readData('comments.json');
    foreach ($comments as &$comment) {
        if ((int)$comment['id'] === $commentId) {
            $comment['likes'] = $count;
            break;
        }
    }
    writeData('comments.json', $comments);
}

/**
 * Проверка - лайкнул ли пользователь
 */
function hasUserLiked(int $userId, string $type, int $targetId): bool {
    $likes = readData('likes.json');
    foreach ($likes as $like) {
        if ((int)($like['user_id'] ?? 0) === $userId && 
            ($like['target_type'] ?? '') === $type && 
            (int)($like['target_id'] ?? 0) === $targetId) {
            return true;
        }
    }
    return false;
}

function pushNotification(int $userId, string $type, string $text, string $link = ''): void {
    if ($userId <= 0) return;
    $list = readData('notifications.json');
    $list[] = [
        'id' => getNextId('notifications.json'),
        'user_id' => $userId,
        'type' => $type,
        'text' => $text,
        'link' => $link,
        'read' => false,
        'created_at' => date('Y-m-d H:i:s'),
    ];
    writeData('notifications.json', array_slice($list, -500));
}

function getUserNotifications(int $userId): array {
    $list = readData('notifications.json');
    return array_values(array_filter($list, fn($n) => (int)($n['user_id'] ?? 0) === $userId));
}

function getUnreadNotificationsCount(int $userId): int {
    return count(array_filter(getUserNotifications($userId), fn($n) => empty($n['read'])));
}

function hasUserFavorited(int $userId, int $postId): bool {
    $favorites = readData('favorites.json');
    foreach ($favorites as $f) {
        if ((int)($f['user_id'] ?? 0) === $userId && (int)($f['post_id'] ?? 0) === $postId) {
            return true;
        }
    }
    return false;
}

function getUserFavoritePosts(int $userId): array {
    $favorites = readData('favorites.json');
    $ids = [];
    foreach ($favorites as $f) {
        if ((int)($f['user_id'] ?? 0) === $userId) {
            $ids[] = (int)$f['post_id'];
        }
    }
    $posts = [];
    foreach (readData('posts.json') as $p) {
        if (in_array((int)($p['id'] ?? 0), $ids, true)) {
            $posts[] = $p;
        }
    }
    return $posts;
}

function getPublicUserInfo(?array $user): ?array {
    if (!$user) {
        return null;
    }

    $user = ensureUserLevelData($user);
    $user = ensureUserTrustData($user);
    $progress = getLevelProgressData($user);
    $trust = getTrustData($user);
    $presence = getUserStatus((int)($user['id'] ?? 0));

    return [
        'id' => (int)($user['id'] ?? 0),
        'username' => $user['username'] ?? '',
        'avatar' => $user['avatar'] ?? null,
        'bio' => (string)($user['bio'] ?? ''),
        'display_name' => (string)($user['display_name'] ?? ''),
        'pronouns' => (string)($user['pronouns'] ?? ''),
        'location' => (string)($user['location'] ?? ''),
        'status_emoji' => (string)($user['status_emoji'] ?? ''),
        'status_text' => (string)($user['status_text'] ?? ''),
        'accent' => (string)($user['accent'] ?? ''),
        'banner' => (string)($user['banner'] ?? ''),
        'website' => (string)($user['website'] ?? ''),
        'github' => (string)($user['github'] ?? ''),
        'telegram' => (string)($user['telegram'] ?? ''),
        'discord' => (string)($user['discord'] ?? ''),
        'other_links' => array_values(array_filter($user['other_links'] ?? [], 'is_string')),
        'profile_links' => buildUserProfileLinks($user),
        'verified' => !empty($user['verified']),
        'created_at' => $user['created_at'] ?? null,
        'subscriptions_count' => count($user['subscriptions'] ?? []),
        'role' => $user['role'] ?? 'user',
        'status' => $user['status'] ?? 'active',
        'xp' => (int)$progress['xp'],
        'level' => (int)$progress['level'],
        'level_name' => (string)$progress['level_name'],
        'next_level_xp' => $progress['next_level_xp'],
        'progress_percent' => (int)$progress['progress_percent'],
        'trust' => (int)$trust['trust'],
        'trust_status' => (string)$trust['status'],
        'trust_color' => (string)$trust['color'],
        'trust_icon' => (string)$trust['icon'],
        'is_trusted' => !empty($trust['is_trusted']),
        'needs_moderation' => !empty($trust['needs_moderation']),
        'last_seen' => $presence['last_seen'] ?? null,
        'presence' => $presence,
    ];
}

function sanitizeProfileText(?string $value, int $maxLength): string {
    $value = trim((string)$value);
    $value = preg_replace('/\s+/u', ' ', $value) ?? $value;
    return mb_substr($value, 0, $maxLength);
}

function sanitizeProfileMultiline(?string $value, int $maxLength): string {
    $value = str_replace(["\r\n", "\r"], "\n", (string)$value);
    $value = trim($value);
    $value = preg_replace("/[ \t]+/u", ' ', $value) ?? $value;
    $value = preg_replace("/\n{3,}/u", "\n\n", $value) ?? $value;
    return mb_substr($value, 0, $maxLength);
}

function normalizeExternalUrl(?string $value, int $maxLength = 255): string {
    $value = sanitizeProfileText($value, $maxLength);
    if ($value === '') {
        return '';
    }

    if (!preg_match('#^https?://#i', $value)) {
        return '';
    }

    return filter_var($value, FILTER_VALIDATE_URL) ? $value : '';
}

function normalizeSocialHandle(?string $value, int $maxLength = 255): string {
    return sanitizeProfileText($value, $maxLength);
}

function normalizeOtherLinks(?string $value, int $maxItems = 8, int $maxLength = 255): array {
    $value = str_replace(["\r\n", "\r"], "\n", (string)$value);
    $lines = explode("\n", $value);
    $result = [];

    foreach ($lines as $line) {
        $normalized = normalizeExternalUrl($line, $maxLength);
        if ($normalized === '') {
            continue;
        }

        $result[] = $normalized;
        if (count($result) >= $maxItems) {
            break;
        }
    }

    return array_values(array_unique($result));
}

function buildUserProfileLinks(array $user): array {
    $links = [];

    $website = normalizeExternalUrl($user['website'] ?? '');
    if ($website !== '') {
        $links[] = ['type' => 'website', 'label' => '🌐 ' . t('profile_link_website'), 'href' => $website];
    }

    $github = normalizeExternalUrl($user['github'] ?? '');
    if ($github !== '') {
        $links[] = ['type' => 'github', 'label' => '💻 GitHub', 'href' => $github];
    }

    $telegramHref = buildTelegramLink($user['telegram'] ?? '');
    if ($telegramHref !== null) {
        $links[] = ['type' => 'telegram', 'label' => '📱 Telegram', 'href' => $telegramHref];
    }

    $discordHref = buildDiscordLink($user['discord'] ?? '');
    if ($discordHref !== null) {
        $links[] = ['type' => 'discord', 'label' => '🎮 Discord', 'href' => $discordHref];
    }

    foreach (array_values(array_filter($user['other_links'] ?? [], 'is_string')) as $index => $otherLink) {
        $href = normalizeExternalUrl($otherLink);
        if ($href === '') {
            continue;
        }

        $links[] = [
            'type' => 'other',
            'label' => t('profile_link_other') . ' ' . ($index + 1),
            'href' => $href,
        ];
    }

    return $links;
}

function buildTelegramLink(?string $value): ?string {
    $value = normalizeSocialHandle($value);
    if ($value === '') {
        return null;
    }

    if (preg_match('#^https?://#i', $value)) {
        return normalizeExternalUrl($value) ?: null;
    }

    $username = ltrim($value, '@');
    if (!preg_match('/^[A-Za-z0-9_]{3,32}$/', $username)) {
        return null;
    }

    return 'https://t.me/' . $username;
}

function buildDiscordLink(?string $value): ?string {
    $value = normalizeSocialHandle($value);
    if ($value === '') {
        return null;
    }

    if (preg_match('#^https?://#i', $value)) {
        return normalizeExternalUrl($value) ?: null;
    }

    return 'https://discord.com/users/' . rawurlencode($value);
}

function formatUserStatusLabel(?array $presence): string {
    if (!$presence || empty($presence['last_seen'])) {
        return t('user_status_recent');
    }

    if (!empty($presence['is_online'])) {
        return t('user_status_online');
    }

    $lastSeenTs = (int)($presence['last_seen_timestamp'] ?? 0);
    $elapsed = $lastSeenTs > 0 ? max(0, time() - $lastSeenTs) : 0;

    if ($elapsed < 60) {
        return t('user_status_recent');
    }

    $periods = [
        ['seconds' => 31536000, 'key' => 'user_status_years_ago'],
        ['seconds' => 2592000, 'key' => 'user_status_months_ago'],
        ['seconds' => 604800, 'key' => 'user_status_weeks_ago'],
        ['seconds' => 86400, 'key' => 'user_status_days_ago'],
        ['seconds' => 3600, 'key' => 'user_status_hours_ago'],
        ['seconds' => 60, 'key' => 'user_status_minutes_ago'],
    ];

    foreach ($periods as $period) {
        if ($elapsed >= $period['seconds']) {
            $value = max(1, (int)floor($elapsed / $period['seconds']));
            return sprintf(t($period['key']), $value);
        }
    }

    return t('user_status_recent');
}

function renderUserStatusBadgeById(int $userId, string $className = 'user-status-badge'): string {
    if ($userId <= 0) {
        return '';
    }

    $presence = getUserStatus($userId);
    if (!$presence) {
        return '';
    }

    $label = formatUserStatusLabel($presence);
    $stateClass = !empty($presence['is_online']) ? 'is-online' : 'is-offline';
    $lastSeen = e((string)($presence['last_seen'] ?? ''));
    $status = e((string)($presence['status'] ?? 'offline'));

    return '<span class="' . e($className) . ' ' . $stateClass . '" data-user-status data-user-id="' . $userId . '" data-last-seen="' . $lastSeen . '" data-status="' . $status . '">' . e($label) . '</span>';
}

function attachPostApiFields(array $post, ?int $currentUserId = null): array {
    $authorId = (int)($post['author_id'] ?? 0);
    $author = $authorId > 0 ? getUserById($authorId) : null;
    $anonymousName = pickLang('Anonymous', 'Anonymous', 'Anonim');

    if ($author) {
        $post['author_name'] = $post['author_name'] ?? ($author['username'] ?? $anonymousName);
        $post['author_avatar'] = $author['avatar'] ?? '';
        $post['author_info'] = getPublicUserInfo($author);
    } else {
        $post['author_avatar'] = '';
        $post['author_info'] = null;
        $post['author_name'] = $post['author_name'] ?? $anonymousName;
    }

    $subreddit = getSubredditById((string)($post['category'] ?? ''));
    if ($subreddit) {
        $post['category_info'] = [
            'id' => $subreddit['id'] ?? '',
            'name' => $subreddit['name'] ?? '',
            'name_en' => $subreddit['name_en'] ?? '',
            'emoji' => $subreddit['emoji'] ?? '',
            'description' => $subreddit['description'] ?? '',
            'subscribers_count' => (int)($subreddit['subscribers_count'] ?? 0),
        ];
    }

    $post['liked_by_me'] = $currentUserId ? hasUserLiked($currentUserId, 'post', (int)($post['id'] ?? 0)) : false;

    return $post;
}

function attachCommentApiFields(array $comment, ?int $currentUserId = null): array {
    $authorId = (int)($comment['author_id'] ?? 0);
    $author = $authorId > 0 ? getUserById($authorId) : null;
    $anonymousName = pickLang('Anonymous', 'Anonymous', 'Anonim');

    if ($author) {
        $comment['author_name'] = $comment['author_name'] ?? ($author['username'] ?? $anonymousName);
        $comment['author_avatar'] = $author['avatar'] ?? '';
        $comment['author_info'] = getPublicUserInfo($author);
    } else {
        $comment['author_avatar'] = '';
        $comment['author_info'] = null;
        $comment['author_name'] = $comment['author_name'] ?? $anonymousName;
    }

    $comment['liked_by_me'] = $currentUserId ? hasUserLiked($currentUserId, 'comment', (int)($comment['id'] ?? 0)) : false;

    return $comment;
}

/**
 * Форматирование даты
 */
function formatDate(string $date): string {
    $ts = strtotime($date);
    $diff = time() - $ts;
    
    if ($diff < 60) return pickLang('только что', 'только что', 'chiar acum');
    if ($diff < 3600) return floor($diff / 60) . ' ' . pickLang('мин. назад', 'мин. назад', 'min. în urmă');
    if ($diff < 86400) return floor($diff / 3600) . ' ' . pickLang('ч. назад', 'ч. назад', 'ore în urmă');
    if ($diff < 604800) return floor($diff / 86400) . ' ' . pickLang('дн. назад', 'дн. назад', 'zile în urmă');
    
    return date('d.m.Y H:i', $ts);
}

/**
 * Safe lightweight formatter for post text.
 * Supports **bold** and *italic* after escaping HTML.
 */
function renderPostFormatting(string $text): string {
    $safe = e($text);

    // Bold first so paired double asterisks are not consumed by italic parsing.
    $safe = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $safe) ?? $safe;
    $safe = preg_replace('/(?<!\*)\*(.+?)\*(?!\*)/s', '<em>$1</em>', $safe) ?? $safe;
    $safe = linkifyMentions($safe);

    return nl2br($safe);
}

/**
 * Превращает @username в ссылку на профиль.
 * На вход ожидается HTML, в котором текст уже экранирован.
 */
function linkifyMentions(string $safeHtml): string {
    $pattern = '/(^|[^a-zA-Z0-9_\/])@([a-zA-Z0-9_]{3,32})/';
    return preg_replace(
        $pattern,
        '$1<a href="' . e(BASE_URL) . 'profile.php?user=$2" class="mention-link">@$2</a>',
        $safeHtml
    ) ?? $safeHtml;
}

/**
 * Извлекает уникальные @упоминания из сырого текста.
 */
function extractMentions(string $text): array {
    if (!preg_match_all('/(^|[^a-zA-Z0-9_\/])@([a-zA-Z0-9_]{3,32})/', $text, $matches)) {
        return [];
    }
    $names = array_map(static fn(string $name): string => strtolower($name), $matches[2]);
    return array_values(array_unique($names));
}

/**
 * Отправляет уведомления всем упомянутым @пользователям.
 */
function notifyMentionedUsers(string $text, array $actor, string $message, string $link): void {
    $actorId = (int)($actor['id'] ?? 0);
    foreach (extractMentions($text) as $username) {
        $target = getUserByUsername($username);
        if (!$target) continue;
        $targetId = (int)($target['id'] ?? 0);
        if ($targetId <= 0 || $targetId === $actorId) continue;
        pushNotification($targetId, 'mention', $message, $link);
    }
}

/**
 * Creates a clean plain-text preview from formatted post text.
 */
function getPostPreviewText(string $text, int $length = 500): array {
    $plain = preg_replace('/\*\*(.+?)\*\*/s', '$1', $text) ?? $text;
    $plain = preg_replace('/(?<!\*)\*(.+?)\*(?!\*)/s', '$1', $plain) ?? $plain;
    $plain = trim(preg_replace('/\s+/u', ' ', $plain) ?? $plain);

    return [
        'excerpt' => mb_substr($plain, 0, $length),
        'has_more' => mb_strlen($plain) > $length,
    ];
}

/**
 * Renders post text and a single image as content blocks.
 * If the text has multiple paragraph groups, the image is inserted
 * between the first block and the rest so posts read more naturally.
 */
function renderPostContentBlocks(string $text, string $imagePath = '', string $baseUrl = ''): string {
    $blocks = preg_split("/\R{2,}/u", trim($text)) ?: [];
    $blocks = array_values(array_filter(array_map('trim', $blocks), static fn(string $block): bool => $block !== ''));

    if ($imagePath === '') {
        return '<div class="post-content formatted-post-content" data-raw-content="' . e($text) . '">' . renderPostFormatting($text) . '</div>';
    }

    if (empty($blocks) && $imagePath !== '') {
        return '<div class="post-full-image-wrap"><img src="' . e($baseUrl . $imagePath) . '" alt="" class="post-full-image"></div>';
    }

    $html = [];

    if (!empty($blocks)) {
        $html[] = '<div class="post-content formatted-post-content" data-raw-content="' . e($text) . '">' . renderPostFormatting($blocks[0]) . '</div>';
    }

    if ($imagePath !== '') {
        $html[] = '<div class="post-full-image-wrap"><img src="' . e($baseUrl . $imagePath) . '" alt="" class="post-full-image"></div>';
    }

    if (count($blocks) > 1) {
        $remaining = implode("\n\n", array_slice($blocks, 1));
        $html[] = '<div class="post-content formatted-post-content post-content-secondary" data-raw-content="' . e($text) . '">' . renderPostFormatting($remaining) . '</div>';
    }

    return implode("\n", $html);
}

/**
 * Базовая защита от спама (rate limiting через сессию)
 */
function checkSpamProtection(string $action, int $cooldown = 5): bool {
    $key = 'spam_' . $action;
    if (isset($_SESSION[$key])) {
        if (time() - $_SESSION[$key] < $cooldown) {
            return false;
        }
    }
    $_SESSION[$key] = time();
    return true;
}

/**
 * Получить подписки пользователя (массив ID сабреддитов)
 */
function getUserSubscriptions(int $userId): array {
    $user = getUserById($userId);
    if (!$user) return [];
    return $user['subscriptions'] ?? [];
}

/**
 * Получить полные данные подписанных сабреддитов пользователя
 */
function getUserSubscriptionsData(int $userId): array {
    $subscriptionIds = getUserSubscriptions($userId);
    if (empty($subscriptionIds)) return [];
    
    $allSubreddits = getSubreddits();
    $result = [];
    
    foreach ($allSubreddits as $sub) {
        if (in_array($sub['id'] ?? '', $subscriptionIds, true)) {
            $result[] = $sub;
        }
    }
    
    return $result;
}

/**
 * Подписать пользователя на сабреддит
 */
function subscribeToSubreddit(int $userId, string $subredditId): bool {
    $users = readData('users.json');
    $subreddit = getSubredditById($subredditId);
    
    if (!$subreddit) return false;
    
    foreach ($users as &$user) {
        if ((int)$user['id'] === $userId) {
            if (!isset($user['subscriptions'])) {
                $user['subscriptions'] = [];
            }
            
            if (!in_array($subredditId, $user['subscriptions'], true)) {
                $user['subscriptions'][] = $subredditId;
            }
            
            writeData('users.json', $users);
            return true;
        }
    }
    
    return false;
}

/**
 * Отписать пользователя от сабреддита
 */
function unsubscribeFromSubreddit(int $userId, string $subredditId): bool {
    $users = readData('users.json');
    
    foreach ($users as &$user) {
        if ((int)$user['id'] === $userId) {
            if (isset($user['subscriptions'])) {
                $user['subscriptions'] = array_filter(
                    $user['subscriptions'],
                    fn($id) => $id !== $subredditId
                );
                $user['subscriptions'] = array_values($user['subscriptions']);
            }
            
            writeData('users.json', $users);
            return true;
        }
    }
    
    return false;
}

/**
 * Поиск сабреддитов по названию
 */
function searchSubreddits(string $query, string $lang = 'ru'): array {
    $query = mb_strtolower(trim($query));
    if (strlen($query) < 2) return [];
    
    $subreddits = getSubreddits();
    $results = [];
    
    foreach ($subreddits as $sub) {
        $nameKey = $lang === 'en' ? 'name_en' : 'name';
        $name = mb_strtolower($sub[$nameKey] ?? '');
        $description = mb_strtolower($sub['description'] ?? '');
        if ($lang === 'ro') {
            $name = mb_strtolower($sub['name_ro'] ?? $sub['name_en'] ?? $sub['name'] ?? '');
            $description = mb_strtolower($sub['description_ro'] ?? $sub['description'] ?? '');
        }
        
        if (mb_strpos($name, $query) !== false || mb_strpos($description, $query) !== false) {
            $results[] = $sub;
        }
    }
    
    return $results;
}

/**
 * Поиск пользователей по никнейму
 */
function searchUsers(string $query): array {
    $query = mb_strtolower(trim($query));
    if (strlen($query) < 2) return [];
    
    $users = readData('users.json');
    $results = [];
    
    foreach ($users as $user) {
        $username = mb_strtolower($user['username'] ?? '');
        
        if (mb_strpos($username, $query) !== false) {
            $results[] = [
                'id' => $user['id'] ?? 0,
                'username' => $user['username'] ?? '',
                'avatar' => $user['avatar'] ?? '',
                'verified' => $user['verified'] ?? false,
                'created_at' => $user['created_at'] ?? '',
                'last_seen' => $user['last_seen'] ?? null,
                'presence' => getUserStatus((int)($user['id'] ?? 0)),
            ];
        }
    }
    
    return $results;
}

/**
 * Единая система иконок MonoTalk (inline SVG, наследует цвет текста).
 */
function monoIcon(string $name, string $class = ''): string {
    static $icons = null;
    if ($icons === null) {
        $icons = [
            'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
            'close' => '<path d="M18 6 6 18M6 6l12 12"/>',
            'book' => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>',
            'grid' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
            'apps' => '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4M8 9.5h.01M11 9.5h.01M14 9.5h.01"/>',
            'send' => '<path d="m22 2-7 20-4-9-9-4 20-7Z"/><path d="M22 2 11 13"/>',
            'chevron' => '<path d="m6 9 6 6 6-6"/>',
            'home' => '<path d="m3 10 9-7 9 7v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V10Z"/><path d="M9 22V12h6v10"/>',
            'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
            'settings' => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M4.93 4.93l2.12 2.12M16.95 16.95l2.12 2.12M2 12h3M19 12h3M4.93 19.07l2.12-2.12M16.95 7.05l2.12-2.12"/>',
            'plus' => '<path d="M12 5v14M5 12h14"/>',
            'search' => '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.35-4.35"/>',
            'download' => '<path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M5 21h14"/>',
            'monitor' => '<rect x="2" y="4" width="20" height="13" rx="2"/><path d="M8 21h8M12 17v4"/>',
            'phone' => '<rect x="6" y="2" width="12" height="20" rx="2.5"/><path d="M10.5 18.5h3"/>',
            'android' => '<path d="M7 9h10v8a2 2 0 0 1-2 2H9a2 2 0 0 1-2-2V9Z"/><path d="M8 6 6.5 3.5M16 6l1.5-2.5"/><path d="M9.5 13h.01M14.5 13h.01"/>',
            'arrow-left' => '<path d="M19 12H5"/><path d="m12 19-7-7 7-7"/>',
            'spark' => '<path d="m12 3 1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8L12 3Z"/>',
            'bell' => '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/>',
            'edit' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
            'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
        ];
    }

    $path = $icons[$name] ?? $icons['spark'];
    $classAttr = trim('mt-icon ' . $class);

    return '<svg class="' . e($classAttr) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $path . '</svg>';
}

/**
 * CSRF-токен текущей сессии.
 */
function csrfToken(): string {
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Проверка CSRF-токена.
 */
function verifyCsrfToken(?string $token): bool {
    $token = is_string($token) ? trim($token) : '';
    if ($token === '') {
        return false;
    }
    return hash_equals(csrfToken(), $token);
}

/**
 * Токен из заголовка X-CSRF-Token или из полей запроса.
 */
function getRequestCsrfToken(?array $input = null): string {
    $header = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (is_string($header) && trim($header) !== '') {
        return trim($header);
    }
    if ($input === null) {
        $input = getRequestInput();
    }
    return trim((string)($input['_csrf'] ?? $input['csrf_token'] ?? $_POST['_csrf'] ?? ''));
}
