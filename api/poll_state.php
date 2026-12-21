<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/lang.php';
require_once __DIR__ . '/../includes/social_features.php';

header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'GET') { http_response_code(405); echo json_encode(['success' => false, 'error' => 'Method not allowed']); exit; }
$postId = max(0, (int)($_GET['post_id'] ?? 0));
$state = $postId > 0 ? getPollState($postId, isLoggedIn() ? (int)(getCurrentUser(false)['id'] ?? 0) : 0) : null;
if (!$state) { http_response_code(404); echo json_encode(['success' => false, 'error' => t('social_err_not_found')]); exit; }
echo json_encode(['success' => true, 'poll' => $state], JSON_UNESCAPED_UNICODE);
