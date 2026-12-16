<?php
/**
 * MonoTalk - сохранение пользовательских опций
 */

require_once __DIR__ . '/../includes/config.php';

$allowed = ['compact', 'hide_images'];
$key = $_GET['key'] ?? '';
$value = ($_GET['value'] ?? '0') === '1' ? '1' : '0';
$redirect = sanitizeRedirect($_GET['redirect'] ?? '', BASE_URL . 'settings.php');

if (in_array($key, $allowed, true)) {
    setcookie('opt_' . $key, $value, [
        'expires' => time() + 60 * 60 * 24 * 365,
        'path' => '/',
        'samesite' => 'Lax',
    ]);
}

header('Location: ' . $redirect);
exit;
