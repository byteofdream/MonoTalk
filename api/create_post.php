<?php
/**
 * MonoTalk - create post API with word-trigger moderation
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/leveling.php';
require_once __DIR__ . '/../includes/trust.php';
require_once __DIR__ . '/../includes/moderation.php';
require_once __DIR__ . '/../includes/achievements.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Authorization required']);
    exit;
}

$input = getRequestInput();
foreach (['title', 'content', 'category', 'poll_title', 'poll_ends_at'] as $stringField) {
    if (array_key_exists($stringField, $input) && !is_string($input[$stringField])) {
        http_response_code(400); echo json_encode(['success' => false, 'error' => 'Invalid request data']); exit;
    }
}
if (!verifyCsrfToken(getRequestCsrfToken($input))) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Session expired. Refresh the page and try again.']);
    exit;
}

if (!checkSpamProtection('create_post', 10)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'error' => 'Please wait before creating another post']);
    exit;
}

$title = trim($input['title'] ?? '');
$content = trim($input['content'] ?? '');
$category = trim($input['category'] ?? '');
$anonymous = !empty($input['anonymous']);
$imagePath = '';
$poll = null;
$pollEnabled = !empty($input['poll_enabled']);

if ($pollEnabled) {
    $pollTitle = trim($input['poll_title'] ?? '');
    $optionInputs = is_array($input['poll_options'] ?? null) ? $input['poll_options'] : [];
    $cleanOptions = [];
    foreach ($optionInputs as $option) {
        if (!is_string($option)) { http_response_code(400); echo json_encode(['success' => false, 'error' => 'Invalid poll option']); exit; }
        $option = trim($option);
        if ($option !== '') $cleanOptions[] = $option;
    }
    $normalized = array_map(static fn($option) => mb_strtolower($option), $cleanOptions);
    if (mb_strlen($pollTitle) < 3 || mb_strlen($pollTitle) > 180) {
        http_response_code(400); echo json_encode(['success' => false, 'error' => 'Poll question must be 3–180 characters']); exit;
    }
    if (count($cleanOptions) < 2 || count($cleanOptions) > 8 || count($cleanOptions) !== count(array_unique($normalized))) {
        http_response_code(400); echo json_encode(['success' => false, 'error' => 'Poll needs 2–8 unique answer options']); exit;
    }
    foreach ($cleanOptions as $option) {
        if (mb_strlen($option) > 100) { http_response_code(400); echo json_encode(['success' => false, 'error' => 'Each poll option must be 100 characters or fewer']); exit; }
    }
    $endsAt = trim((string)($input['poll_ends_at'] ?? ''));
    if ($endsAt !== '') {
        $endTimestamp = strtotime($endsAt);
        if ($endTimestamp === false || $endTimestamp <= time() + 60 || $endTimestamp > time() + 90 * 86400) {
            http_response_code(400); echo json_encode(['success' => false, 'error' => 'Choose an end time between 1 minute and 90 days from now']); exit;
        }
        $endsAt = date('Y-m-d H:i:s', $endTimestamp);
    }
    $options = [];
    foreach ($cleanOptions as $index => $option) $options[] = ['id' => 'option_' . ($index + 1), 'text' => $option];
    $poll = [
        'title' => $pollTitle,
        'options' => $options,
        'allow_multiple' => !empty($input['poll_allow_multiple']),
        'allow_change' => !empty($input['poll_allow_change']),
        'ends_at' => $endsAt,
        'created_at' => date('Y-m-d H:i:s'),
    ];
}

if ($title === '') {
    echo json_encode(['success' => false, 'error' => 'Title is required']);
    exit;
}

if ($category === '' || !getSubredditById($category)) {
    echo json_encode(['success' => false, 'error' => 'Choose a valid subreddit']);
    exit;
}

$user = getCurrentUser();
if (!$user) {
    echo json_encode(['success' => false, 'error' => 'Authorization required']);
    exit;
}
$user = ensureUserTrustData($user);
$trustData = getTrustData($user);

$subscriptions = $user['subscriptions'] ?? [];
if (!in_array($category, $subscriptions, true)) {
    echo json_encode(['success' => false, 'error' => 'Subscribe to this subreddit before posting']);
    exit;
}

if (isset($_FILES['image']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
    if (($_FILES['image']['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        echo json_encode(['success' => false, 'error' => 'Image upload failed']);
        exit;
    }

    if (($_FILES['image']['size'] ?? 0) > 5 * 1024 * 1024) {
        echo json_encode(['success' => false, 'error' => 'Image must be 5 MB or smaller']);
        exit;
    }

    $allowedExt = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $ext = strtolower(pathinfo($_FILES['image']['name'] ?? '', PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) {
        echo json_encode(['success' => false, 'error' => 'Only JPG, PNG, GIF, WEBP are allowed']);
        exit;
    }

    $uploadDir = __DIR__ . '/../uploads/posts/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $filename = 'post_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $target = $uploadDir . $filename;
    if (!move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
        echo json_encode(['success' => false, 'error' => 'Failed to save image']);
        exit;
    }

    $imagePath = 'uploads/posts/' . $filename;
}

if ($content === '' && $imagePath === '' && $poll === null) {
    echo json_encode(['success' => false, 'error' => 'Add text or image']);
    exit;
}

$moderation = moderateSubmissionOrFail($user, trim($title . "\n\n" . $content . "\n\n" . ($poll['title'] ?? '') . "\n" . implode("\n", array_column($poll['options'] ?? [], 'text'))), [
    'entity' => 'post',
    'action' => 'create',
    'user_id' => (int)$user['id']
]);

if (!$moderation['allowed']) {
    echo json_encode([
        'success' => false,
        'error' => $moderation['reason'],
        'moderation' => $moderation
    ]);
    exit;
}

$posts = readData('posts.json');
$newPost = [
    'id' => getNextId('posts.json'),
    'title' => $title,
    'content' => $content,
    'category' => $category,
    'author_id' => $anonymous ? 0 : (int)$user['id'],
    'author_name' => $anonymous ? 'Anonymous' : $user['username'],
    'anonymous' => $anonymous,
    'image' => $imagePath,
    'created_at' => date('Y-m-d H:i:s'),
    'likes' => 0,
    'comments_count' => 0,
    // Low-trust authors are flagged for moderation without changing the
    // existing publish/XP flow.
    'needs_moderation' => !empty($trustData['needs_moderation']),
    'trusted_author' => !empty($trustData['is_trusted']),
];
if ($poll !== null) $newPost['poll'] = $poll;

$posts[] = $newPost;
writeData('posts.json', $posts);

$leveling = addXPToUser((int)$user['id'], XP_REWARD_POST);

// Проверяем достижения (пост уже сохранён - статистика актуальна)
$newAchievements = syncUserAchievements($leveling['user'] ?? $user);

// Уведомления упомянутым @пользователям
if (!$anonymous) {
    notifyMentionedUsers(
        $title . "\n" . $content,
        $user,
        'u/' . $user['username'] . ' упомянул вас в посте',
        'post.php?id=' . $newPost['id']
    );
}

echo json_encode([
    'success' => true,
    'redirect' => BASE_URL . 'post.php?id=' . $newPost['id'],
    'post_id' => $newPost['id'],
    'leveling' => $leveling,
    'trust' => $trustData,
    'moderation' => $moderation,
    'achievements' => array_map(
        fn($achievement) => [
            'id' => $achievement['id'],
            'icon' => $achievement['icon'] ?? '🏅',
            'title' => getAchievementTitle($achievement),
        ],
        $newAchievements
    )
]);
