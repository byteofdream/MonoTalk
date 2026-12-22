<?php
/**
 * MonoTalk - Настройки (с вкладками)
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/lang.php';

$lang = getLang();
$theme = getTheme();
$tab = $_GET['tab'] ?? 'general';
$allowedTabs = ['general', 'appearance', 'about'];
if (!in_array($tab, $allowedTabs, true)) $tab = 'general';

$compactEnabled = ($_COOKIE['opt_compact'] ?? '0') === '1';
$hideImagesEnabled = ($_COOKIE['opt_hide_images'] ?? '0') === '1';
$currentRequestUri = $_SERVER['REQUEST_URI'] ?? (BASE_URL . 'settings.php?tab=' . $tab);
$settingsBase = BASE_URL . 'settings.php';

$titles = [
    'general' => pickLang('Общие', 'General', 'General'),
    'appearance' => pickLang('Внешний вид', 'Appearance', 'Aspect'),
    'about' => pickLang('О форуме', 'About', 'Despre'),
];
$pageTitle = $titles[$tab] ?? pickLang('Настройки', 'Settings', 'Setări');
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<main class="container settings-page">
    <h1><?= e(pickLang('Настройки', 'Settings', 'Setări')) ?></h1>

    <div class="settings-tabs">
        <a href="<?= e($settingsBase) ?>?tab=general" class="settings-tab <?= $tab === 'general' ? 'active' : '' ?>"><?= e($titles['general']) ?></a>
        <a href="<?= e($settingsBase) ?>?tab=appearance" class="settings-tab <?= $tab === 'appearance' ? 'active' : '' ?>"><?= e($titles['appearance']) ?></a>
        <a href="<?= e($settingsBase) ?>?tab=about" class="settings-tab <?= $tab === 'about' ? 'active' : '' ?>"><?= e($titles['about']) ?></a>
    </div>

    <div class="settings-content">
        <?php if ($tab === 'general'): ?>
            <section class="settings-section">
                <h2><?= e(pickLang('Язык', 'Language', 'Limbă')) ?></h2>
                <p><?= e(pickLang('Выберите язык интерфейса:', 'Choose the interface language:', 'Alege limba interfeței:')) ?></p>
                <div class="lang-options">
                    <a href="<?= e(BASE_URL) ?>api/set_language.php?lang=ru&amp;redirect=<?= e(urlencode($currentRequestUri)) ?>" class="lang-option <?= $lang === 'ru' ? 'active' : '' ?>"><?= e(pickLang('Русский', 'Русский', 'Rusă')) ?></a>
                    <a href="<?= e(BASE_URL) ?>api/set_language.php?lang=en&amp;redirect=<?= e(urlencode($currentRequestUri)) ?>" class="lang-option <?= $lang === 'en' ? 'active' : '' ?>"><?= e(pickLang('English', 'English', 'Engleză')) ?></a>
                    <a href="<?= e(BASE_URL) ?>api/set_language.php?lang=ro&amp;redirect=<?= e(urlencode($currentRequestUri)) ?>" class="lang-option <?= $lang === 'ro' ? 'active' : '' ?>"><?= e(t('lang_ro')) ?></a>
                </div>
            </section>

            <section class="settings-section">
                <h2><?= e(pickLang('Лента', 'Feed', 'Flux')) ?></h2>
                <div class="theme-options">
                    <a href="<?= e(BASE_URL) ?>api/set_option.php?key=compact&amp;value=<?= $compactEnabled ? '0' : '1' ?>&amp;redirect=<?= e(urlencode($currentRequestUri)) ?>" class="theme-option <?= $compactEnabled ? 'active' : '' ?>">
                        <span><?= e(pickLang('Компактный режим', 'Compact mode', 'Mod compact')) ?></span>
                    </a>
                    <a href="<?= e(BASE_URL) ?>api/set_option.php?key=hide_images&amp;value=<?= $hideImagesEnabled ? '0' : '1' ?>&amp;redirect=<?= e(urlencode($currentRequestUri)) ?>" class="theme-option <?= $hideImagesEnabled ? 'active' : '' ?>">
                        <span><?= e(pickLang('Скрыть картинки постов', 'Hide post images', 'Ascunde imaginile postărilor')) ?></span>
                    </a>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($tab === 'appearance'): ?>
            <section class="settings-section">
                <h2><?= e(pickLang('Тема', 'Theme', 'Temă')) ?></h2>
                <p><?= e(pickLang('Выберите светлую или тёмную тему:', 'Choose light or dark theme:', 'Alege tema deschisă sau întunecată:')) ?></p>
                <div class="theme-options">
                    <a href="<?= e(BASE_URL) ?>api/set_theme.php?theme=light&amp;redirect=<?= e(urlencode($currentRequestUri)) ?>" class="theme-option <?= $theme === 'light' ? 'active' : '' ?>" title="<?= e(pickLang('Светлая', 'Light', 'Deschisă')) ?>">
                        <span class="theme-preview theme-light"></span>
                        <span><?= e(pickLang('Светлая', 'Light', 'Deschisă')) ?></span>
                    </a>
                    <a href="<?= e(BASE_URL) ?>api/set_theme.php?theme=dark&amp;redirect=<?= e(urlencode($currentRequestUri)) ?>" class="theme-option <?= $theme === 'dark' ? 'active' : '' ?>" title="<?= e(pickLang('Тёмная', 'Dark', 'Întunecată')) ?>">
                        <span class="theme-preview theme-dark"></span>
                        <span><?= e(pickLang('Тёмная', 'Dark', 'Întunecată')) ?></span>
                    </a>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($tab === 'about'): ?>
            <section class="settings-section about-section">
                <h2><?= e(pickLang('О MonoTalk', 'About MonoTalk', 'Despre MonoTalk')) ?></h2>
                <?php if ($lang === 'ro'): ?>
                    <p>MonoTalk este un forum PHP modern, fără framework-uri. Simplu, rapid și ușor de găzduit pe orice serviciu de hosting.</p>
                    <p><strong>Funcționalități:</strong> înregistrare, postări, comentarii, aprecieri, categorii, căutare, profiluri de utilizator.</p>
                    <p><strong>Tehnologii:</strong> PHP, stocare JSON, JavaScript vanilla.</p>
                <?php elseif ($lang === 'en'): ?>
                    <p>MonoTalk is a modern PHP forum without frameworks. Simple, fast, and easy to deploy on any hosting.</p>
                    <p><strong>Features:</strong> registration, posts, comments, likes, categories, search, user profiles.</p>
                    <p><strong>Tech stack:</strong> PHP, JSON storage, vanilla JavaScript.</p>
                <?php else: ?>
                    <p>MonoTalk — современный форум на чистом PHP без фреймворков. Простой, быстрый и удобный для размещения на любом хостинге.</p>
                    <p><strong>Возможности:</strong> регистрация, посты, комментарии, лайки, категории, поиск, профили пользователей.</p>
                    <p><strong>Технологии:</strong> PHP, JSON-хранилище, vanilla JavaScript.</p>
                <?php endif; ?>
                <div class="about-github">
                    <a href="<?= e(GITHUB_URL) ?>" target="_blank" rel="noopener noreferrer" class="btn-primary github-btn">
                        GitHub →
                    </a>
                </div>
            </section>
        <?php endif; ?>
    </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
