<?php
/**
 * MonoTalk - 403 Forbidden
 */

http_response_code(403);

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/lang.php';

$lang = getLang();
$pageTitle = '403';
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<main class="container error-page">
    <div class="error-card">
        <div class="error-code">403</div>
        <h1><?= e(pickLang('Доступ запрещен', 'Access denied', 'Acces interzis')) ?></h1>
        <p>
            <?= e(pickLang(
                'У вас нет прав для доступа к этой странице.',
                'You do not have permission to access this page.',
                'Nu ai permisiunea de a accesa această pagină.'
            )) ?>
        </p>
        <div class="error-actions">
            <a href="<?= e(BASE_URL) ?>index.php" class="btn-primary">
                <?= e(pickLang('На главную', 'Go to home', 'Mergi la pagina principală')) ?>
            </a>
        </div>
    </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
