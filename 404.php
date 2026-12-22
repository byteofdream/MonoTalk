<?php
/**
 * MonoTalk - 404 Not Found
 */

http_response_code(404);

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/lang.php';

$lang = getLang();
$pageTitle = '404';
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<main class="container error-page">
    <div class="error-card">
        <div class="error-code">404</div>
        <h1><?= e(pickLang('Страница не найдена', 'Page not found', 'Pagina nu a fost găsită')) ?></h1>
        <p>
            <?= e(pickLang(
                'Страница, которую вы ищете, не существует или была перемещена.',
                'The page you are looking for does not exist or was moved.',
                'Pagina pe care o cauți nu există sau a fost mutată.'
            )) ?>
        </p>
        <div class="error-actions">
            <a href="<?= e(BASE_URL) ?>index.php" class="btn-primary">
                <?= e(pickLang('На главную', 'Go to home', 'Mergi la pagina principală')) ?>
            </a>
            <a href="<?= e(BASE_URL) ?>news.php" class="btn-secondary">
                <?= e(pickLang('Смотреть новости', 'View news', 'Vezi știrile')) ?>
            </a>
        </div>
    </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
