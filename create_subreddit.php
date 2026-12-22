<?php
/**
 * MonoTalk - Создание сабреддита
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/lang.php';

requireAuth();

$lang = getLang();
$pageTitle = t('create_subreddit_title');
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<main class="container create-page">
    <div class="create-card">
        <h1><?= e(t('create_subreddit_title')) ?></h1>
        <p class="create-subtitle">
            <?= e(pickLang(
                'Создайте сообщество с понятной темой и коротким описанием.',
                'Create a community with a clear topic and short description.',
                'Creează o comunitate cu o temă clară și o descriere scurtă.'
            )) ?>
        </p>
        <form id="createSubredditForm" class="create-form">
            <div class="form-group">
                <label for="subreddit_name"><?= e(t('create_subreddit_name_label')) ?> *</label>
                <input type="text" id="subreddit_name" name="name" required placeholder="<?= e(pickLang('Например: Игры, Музыка, Советы', 'Example: Gaming, Music, Tips', 'De exemplu: Jocuri, Muzică, Sfaturi')) ?>">
                <p class="category-help">
                    <?= e(pickLang('3-30 символов. Лучше использовать понятное название.', '3-30 characters. A readable name works best.', '3-30 de caractere. Cel mai bine este un nume ușor de citit.')) ?>
                </p>
            </div>

            <div class="form-group">
                <label for="subreddit_desc"><?= e(t('create_subreddit_desc_label')) ?></label>
                <textarea id="subreddit_desc" name="description" placeholder="<?= e(pickLang('О чем этот сабреддит?', 'What is this subreddit about?', 'Despre ce este acest Subreddit?')) ?>"></textarea>
            </div>

            <div class="form-group">
                <label for="subreddit_emoji"><?= e(t('create_subreddit_emoji_label')) ?></label>
                <input type="text" id="subreddit_emoji" name="emoji" maxlength="4" placeholder="<?= e(pickLang('Необязательно, например: 🧵', 'Optional, for example: 🧵', 'Opțional, de exemplu: 🧵')) ?>">
            </div>

            <button type="submit" class="btn-primary"><?= e(t('create_subreddit_submit')) ?></button>
        </form>
    </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
