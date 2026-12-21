<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/lang.php';
require_once __DIR__ . '/../includes/social_features.php';

header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['success' => false, 'error' => 'Method not allowed']); exit; }
if (!isLoggedIn()) { http_response_code(401); echo json_encode(['success' => false, 'error' => t('social_err_auth')]); exit; }
$input = getRequestInput();
if (!verifyCsrfToken(getRequestCsrfToken($input))) { http_response_code(403); echo json_encode(['success' => false, 'error' => t('social_err_csrf')]); exit; }
$user = getCurrentUser(false);
if (!$user || isUserBanned($user) || isUserMuted($user)) { http_response_code(403); echo json_encode(['success' => false, 'error' => 'Your account cannot vote right now']); exit; }
if (!checkSpamProtection('poll_vote', 1)) { http_response_code(429); echo json_encode(['success' => false, 'error' => t('social_err_rate')]); exit; }
$postIdValue = $input['post_id'] ?? 0;
$rawOptionIds = $input['option_ids'] ?? [];
if (!is_scalar($postIdValue) || !is_array($rawOptionIds)) { http_response_code(400); echo json_encode(['success' => false, 'error' => t('social_err_options')]); exit; }
foreach ($rawOptionIds as $rawOptionId) if (!is_string($rawOptionId)) { http_response_code(400); echo json_encode(['success' => false, 'error' => t('social_err_options')]); exit; }
$postId = max(0, (int)$postIdValue);
$optionIds = array_values(array_unique($rawOptionIds));
$post = $postId > 0 ? getPostById($postId) : null;
if (!$post || empty($post['poll']) || !is_array($post['poll'])) { http_response_code(404); echo json_encode(['success' => false, 'error' => t('social_err_not_found')]); exit; }
$poll = $post['poll'];
$options = is_array($poll['options'] ?? null) ? $poll['options'] : [];
$validIds = array_map(static fn($option) => (string)($option['id'] ?? ''), $options);
if (!$optionIds || count($optionIds) > count($validIds) || array_diff($optionIds, $validIds)
    || (empty($poll['allow_multiple']) && count($optionIds) !== 1)) {
    http_response_code(400); echo json_encode(['success' => false, 'error' => t('social_err_options')]); exit;
}
if (count($optionIds) > 10) { http_response_code(400); echo json_encode(['success' => false, 'error' => 'Too many options']); exit; }

if (!is_dir(DATA_DIR)) mkdir(DATA_DIR, 0755, true);
$lock = fopen(DATA_DIR . '.poll-' . $postId . '.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX)) { if (is_resource($lock)) fclose($lock); http_response_code(503); echo json_encode(['success' => false, 'error' => 'Poll is temporarily unavailable']); exit; }
try {
    $freshPost = getPostById($postId);
    if (!$freshPost || empty($freshPost['poll'])) { http_response_code(404); echo json_encode(['success' => false, 'error' => t('social_err_not_found')]); exit; }
    $deadline = trim((string)($freshPost['poll']['ends_at'] ?? ''));
    if ($deadline !== '' && strtotime($deadline) <= time()) { http_response_code(409); echo json_encode(['success' => false, 'error' => t('social_err_closed')]); exit; }
    $voteError = '';
    $saved = updateDataLocked('poll_votes.json', static function (&$votes) use ($postId, $user, $optionIds, $freshPost, &$voteError) {
        $found = null;
        foreach ($votes as $index => $vote) {
            if ((int)($vote['post_id'] ?? 0) === $postId && (int)($vote['user_id'] ?? 0) === (int)$user['id']) { $found = $index; break; }
        }
        if ($found !== null && empty($freshPost['poll']['allow_change'])) {
            $voteError = 'already_voted';
            return false;
        }
        $voteRow = ['post_id' => $postId, 'user_id' => (int)$user['id'], 'option_ids' => $optionIds, 'updated_at' => date('Y-m-d H:i:s')];
        if ($found === null) $votes[] = $voteRow; else $votes[$found] = $voteRow;
        return true;
    });
    if ($voteError === 'already_voted') { http_response_code(409); echo json_encode(['success' => false, 'error' => t('social_err_voted')]); exit; }
    if (!$saved) { http_response_code(503); echo json_encode(['success' => false, 'error' => t('social_err_save')]); exit; }
    echo json_encode(['success' => true, 'poll' => getPollState($postId, (int)$user['id'])], JSON_UNESCAPED_UNICODE);
} finally {
    flock($lock, LOCK_UN);
    fclose($lock);
}
