<?php
/**
 * MonoTalk - Конфигурация
 * Для хостинга: измените BASE_URL на путь к проекту (например /MonoTalkV2/)
 */

date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'UTC');
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('BASE_URL', '/');
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
// Ссылка на репозиторий проекта (замените на свой)
define('GITHUB_URL', 'https://github.com');
define('MODERATION_MUTE_HOURS', (int)(getenv('MODERATION_MUTE_HOURS') ?: 24));
define('MODERATION_HIGH_STRIKE_THRESHOLD', 3);
define('MODERATION_BAN_STRIKE_THRESHOLD', 5);

// Фолбэк если расширение mbstring не установлено
if (!function_exists('mb_substr')) {
    function mb_substr($s, $start, $len = null) {
        return $len === null ? substr($s, $start) : substr($s, $start, $len);
    }
}
if (!function_exists('mb_strlen')) {
    function mb_strlen($s) { return strlen($s); }
}
if (!function_exists('mb_strtolower')) {
    function mb_strtolower($s) { return strtolower($s); }
}
if (!function_exists('mb_strpos')) {
    function mb_strpos($haystack, $needle) { return strpos($haystack, $needle); }
}

function getTheme(): string {
    $allowed = ['light', 'dark'];
    if (isset($_COOKIE['theme']) && in_array($_COOKIE['theme'], $allowed)) {
        return $_COOKIE['theme'];
    }
    return 'light';
}

/**
 * Безопасный редирект только на локальный путь (защита от open redirect).
 */
function sanitizeRedirect(?string $url, string $fallback): string {
    $url = trim((string)$url);
    if ($url === '' || preg_match('/[\r\n\\\\]/', $url)) {
        return $fallback;
    }
    // Только абсолютный путь от корня сайта, но не протокол-относительный //host
    if ($url[0] !== '/' || (isset($url[1]) && $url[1] === '/')) {
        return $fallback;
    }
    $parts = parse_url($url);
    if ($parts === false || isset($parts['scheme']) || isset($parts['host'])) {
        return $fallback;
    }
    return $url;
}

/**
 * Входные данные запроса: JSON-тело (если валидно) или $_POST.
 */
function getRequestInput(): array {
    $raw = file_get_contents('php://input');
    if (is_string($raw) && $raw !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return $decoded + $_POST;
        }
    }
    return $_POST;
}

/**
 * Валидное JSON-тело запроса или пустой массив.
 */
function getJsonBody(): array {
    $raw = file_get_contents('php://input');
    if (!is_string($raw) || $raw === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

require_once __DIR__ . '/lang.php';
