<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/lang.php';

$lang = getLang();
$pageTitle = t('portal_title');

// Установщик MonoTalk Desktop из assets/download
$installerDir = __DIR__ . '/assets/download';
$desktopInstaller = null;
$desktopInstallerName = '';
$desktopInstallerUrl = '';
$desktopInstallerVersion = '';
$desktopInstallerSize = 0;

$installerFiles = [];
if (is_dir($installerDir)) {
    foreach (scandir($installerDir) ?: [] as $file) {
        $path = $installerDir . DIRECTORY_SEPARATOR . $file;
        if (!is_file($path) || !preg_match('/\.(exe|msi)$/i', $file)) {
            continue;
        }
        $installerFiles[] = $path;
    }
}
if ($installerFiles) {
    usort($installerFiles, static function (string $a, string $b): int {
        $mtimeCmp = filemtime($b) <=> filemtime($a);
        return $mtimeCmp !== 0 ? $mtimeCmp : strcmp(basename($b), basename($a));
    });
    $desktopInstaller = $installerFiles[0];
    $desktopInstallerName = basename($desktopInstaller);
    $desktopInstallerUrl = BASE_URL . 'assets/download/' . rawurlencode($desktopInstallerName);
    $desktopInstallerSize = (int)filesize($desktopInstaller);
    if (preg_match('/MonoTalk[_\-\s]*v?(\d+(?:\.\d+)+)/i', $desktopInstallerName, $matches)) {
        $desktopInstallerVersion = $matches[1];
    }
}
$desktopNoteKey = $desktopInstaller ? 'portal_desktop_note_ready' : 'portal_desktop_note';

include __DIR__ . '/includes/header.php';
?>

<main class="container portal-page">
    <header class="portal-heading">
        <div class="portal-heading-copy">
            <span class="portal-kicker"><?= monoIcon('apps') ?> <?= e(t('portal_kicker')) ?></span>
            <h1><?= e(t('portal_heading')) ?></h1>
            <p><?= e(t('portal_intro')) ?></p>
        </div>
        <div class="portal-hero-visual">
            <img src="<?= e(BASE_URL) ?>assets/images/image.jpeg" alt="<?= e(t('portal_heading')) ?>">
        </div>
    </header>

    <section class="portal-section" aria-labelledby="portal-desktop-title">
        <article class="portal-card portal-card--desktop">
            <div class="portal-card-icon"><?= monoIcon('monitor') ?></div>
            <div class="portal-card-content">
                <div class="portal-card-title-row">
                    <div>
                        <p class="portal-platform"><?= e(t('portal_desktop_platform')) ?></p>
                        <h2 id="portal-desktop-title"><?= e(t('portal_desktop_title')) ?></h2>
                    </div>
                    <span class="portal-status<?= $desktopInstaller ? ' portal-status--available' : '' ?>"><?= e($desktopInstaller ? t('portal_available') : t('portal_desktop_badge_soon')) ?></span>
                </div>
                <p class="portal-description"><?= e(t('portal_desktop_desc')) ?></p>
                <ul class="portal-features">
                    <?php foreach (['portal_feature_1', 'portal_feature_2', 'portal_feature_3'] as $feature): ?>
                        <li><?= e(t($feature)) ?></li>
                    <?php endforeach; ?>
                </ul>
                <div class="portal-card-bottom">
                    <span class="portal-version"><?= e(t('portal_version')) ?> <strong><?= e($desktopInstallerVersion !== '' ? $desktopInstallerVersion : '—') ?></strong></span>
                    <?php if ($desktopInstaller): ?>
                    <a class="portal-download" href="<?= e($desktopInstallerUrl) ?>" download="<?= e($desktopInstallerName) ?>" title="<?= e($desktopInstallerName) ?>">
                        <?= monoIcon('download') ?> <?= e(t('portal_download')) ?>
                    </a>
                    <?php else: ?>
                    <button type="button" class="portal-download" disabled aria-disabled="true" title="<?= e(t('portal_desktop_note')) ?>">
                        <?= monoIcon('download') ?> <?= e(t('portal_download')) ?>
                    </button>
                    <?php endif; ?>
                </div>
                <p class="portal-note">
                    <?= e(t($desktopNoteKey)) ?>
                    <?php if ($desktopInstaller): ?>
                    <span class="portal-file-meta"><?= e($desktopInstallerName) ?><?php if ($desktopInstallerSize > 0): ?> · <?= e(number_format($desktopInstallerSize / 1048576, 1, $lang === 'en' ? '.' : ',', ' ')) ?> MB<?php endif; ?></span>
                    <?php endif; ?>
                </p>
            </div>
        </article>
    </section>

    <section class="portal-section" aria-labelledby="portal-mobile-title">
        <div class="portal-section-heading">
            <div>
                <p class="portal-platform"><?= e(t('portal_mobile_title')) ?></p>
                <h2 id="portal-mobile-title"><?= e(t('portal_mobile_title')) ?></h2>
            </div>
        </div>
        <div class="portal-mobile-grid">
            <?php foreach ([['ios', 'phone'], ['android', 'android']] as [$platform, $icon]): ?>
                <article class="portal-card portal-card--mobile">
                    <div class="portal-card-title-row">
                        <div class="portal-card-icon"><?= monoIcon($icon) ?></div>
                        <span class="portal-status"><?= e(t('portal_coming_soon')) ?></span>
                    </div>
                    <p class="portal-platform"><?= e(t('portal_' . $platform . '_platform')) ?></p>
                    <h3><?= e(t('portal_' . $platform . '_title')) ?></h3>
                    <p class="portal-description"><?= e(t('portal_' . $platform . '_desc')) ?></p>
                    <p class="portal-note"><?= e(t('portal_coming_soon_note')) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
