<?php
/**
 * MonoTalk - Установка языка
 */

require_once __DIR__ . '/../includes/config.php';

$allowed = ['ru', 'en', 'ro'];
$lang = $_POST['lang'] ?? $_GET['lang'] ?? '';

if (in_array($lang, $allowed, true)) {
    $_SESSION['lang'] = $lang;
    setcookie('lang', $lang, [
        'expires' => time() + 60 * 60 * 24 * 365,
        'path' => '/',
        'samesite' => 'Lax',
    ]);
}

$redirect = sanitizeRedirect($_GET['redirect'] ?? $_POST['redirect'] ?? '', BASE_URL . 'index.php');
header('Location: ' . $redirect);
exit;
