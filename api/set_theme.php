<?php
/**
 * MonoTalk - Установка темы
 */

require_once __DIR__ . '/../includes/config.php';

$allowed = ['light', 'dark'];
$theme = $_POST['theme'] ?? $_GET['theme'] ?? '';

if (in_array($theme, $allowed, true)) {
    setcookie('theme', $theme, [
        'expires' => time() + 60 * 60 * 24 * 365,
        'path' => '/',
        'samesite' => 'Lax',
    ]);
}

$redirect = sanitizeRedirect($_GET['redirect'] ?? $_POST['redirect'] ?? '', BASE_URL . 'index.php');
header('Location: ' . $redirect);
exit;
