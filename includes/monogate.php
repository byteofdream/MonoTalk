<?php
/**
 * MonoTalk - MonoGate
 *
 * Лёгкая проверка «я не робот» на основе подписанной cookie:
 *  - виджет запрашивает api/monogate.php и получает HttpOnly-cookie;
 *  - api/login.php и api/register.php проверяют эту cookie;
 *  - после успешного входа/регистрации cookie используется один раз.
 */

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/lang.php';

if (!defined('MONOGATE_COOKIE_NAME')) {
    define('MONOGATE_COOKIE_NAME', 'monogate_pass');
}
if (!defined('MONOGATE_TTL')) {
    define('MONOGATE_TTL', 1800);
}

/**
 * Секрет текущей сессии для подписи cookie.
 */
function monogateSecret(): string {
    if (empty($_SESSION['monogate_secret']) || !is_string($_SESSION['monogate_secret'])) {
        $_SESSION['monogate_secret'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['monogate_secret'];
}

/**
 * Параметры cookie MonoGate.
 */
function monogateCookieOptions(int $expires): array {
    $https = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || ((string)($_SERVER['SERVER_PORT'] ?? '') === '443');
    $path = (defined('BASE_URL') && BASE_URL !== '') ? BASE_URL : '/';

    return [
        'expires' => $expires,
        'path' => $path,
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ];
}

/**
 * Выдаёт подписанный токен MonoGate в cookie.
 */
function monogateIssue(): array {
    $expires = time() + MONOGATE_TTL;
    $nonce = bin2hex(random_bytes(16));
    $payload = $expires . '.' . $nonce;
    $signature = hash_hmac('sha256', $payload, monogateSecret());
    $token = $payload . '.' . $signature;

    setcookie(MONOGATE_COOKIE_NAME, $token, monogateCookieOptions($expires));
    $_COOKIE[MONOGATE_COOKIE_NAME] = $token;

    return [
        'expires' => $expires,
        'expires_in' => MONOGATE_TTL,
    ];
}

/**
 * Проверяет cookie MonoGate: формат, подпись сессии и срок действия.
 */
function monogateVerify(): bool {
    $raw = $_COOKIE[MONOGATE_COOKIE_NAME] ?? '';
    if (!is_string($raw) || $raw === '') {
        return false;
    }
    if (empty($_SESSION['monogate_secret']) || !is_string($_SESSION['monogate_secret'])) {
        return false;
    }

    $parts = explode('.', $raw);
    if (count($parts) !== 3) {
        return false;
    }
    [$expires, $nonce, $signature] = $parts;

    if ($expires === '' || !ctype_digit($expires) || (int)$expires < time()) {
        return false;
    }
    if (!preg_match('/^[a-f0-9]{32}$/', $nonce)) {
        return false;
    }
    if (!preg_match('/^[a-f0-9]{64}$/', $signature)) {
        return false;
    }

    $expected = hash_hmac('sha256', $expires . '.' . $nonce, $_SESSION['monogate_secret']);
    return hash_equals($expected, $signature);
}

/**
 * Сбрасывает cookie MonoGate (используется после успешного входа/регистрации).
 */
function monogateConsume(): void {
    unset($_COOKIE[MONOGATE_COOKIE_NAME]);
    setcookie(MONOGATE_COOKIE_NAME, '', monogateCookieOptions(time() - 3600));
}

/**
 * Разметка виджета MonoGate в стиле «verify you are human».
 */
function monogateWidget(): string {
    $verified = monogateVerify();
    $state = $verified ? 'verified' : 'idle';
    $label = $verified ? t('monogate_verified') : t('monogate_verify');

    ob_start();
    ?>
<div class="monogate<?= $verified ? ' is-verified' : ' is-idle' ?>" data-monogate data-state="<?= e($state) ?>" data-text-idle="<?= e(t('monogate_verify')) ?>" data-text-checking="<?= e(t('monogate_checking')) ?>" data-text-verified="<?= e(t('monogate_verified')) ?>" data-text-error="<?= e(t('monogate_error')) ?>">
    <button type="button" class="monogate-box" data-monogate-button role="checkbox" aria-checked="<?= $verified ? 'true' : 'false' ?>" aria-label="<?= e(t('monogate_verify')) ?>">
        <span class="monogate-control" aria-hidden="true">
            <span class="monogate-checkbox"></span>
            <span class="monogate-spinner"></span>
            <svg class="monogate-tick" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.2 4.2L19 7"/></svg>
            <svg class="monogate-cross" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><path d="M7 7l10 10M17 7L7 17"/></svg>
        </span>
        <span class="monogate-label" data-monogate-label><?= e($label) ?></span>
        <span class="monogate-brand" aria-hidden="true">
            <svg class="monogate-logo" viewBox="0 0 24 24" fill="none">
                <path d="M12 2.5l7.5 3v6.1c0 4.6-3.1 8.5-7.5 9.9-4.4-1.4-7.5-5.3-7.5-9.9V5.5l7.5-3z" fill="currentColor" opacity=".16"/>
                <path d="M12 2.5l7.5 3v6.1c0 4.6-3.1 8.5-7.5 9.9-4.4-1.4-7.5-5.3-7.5-9.9V5.5l7.5-3z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
                <path d="M8.8 12.1l2.2 2.2 4.2-4.4" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <span class="monogate-brand-name">MonoGate</span>
        </span>
        <span class="monogate-progress" aria-hidden="true"></span>
    </button>
</div>
    <?php
    return (string)ob_get_clean();
}
